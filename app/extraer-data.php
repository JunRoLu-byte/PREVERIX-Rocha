<?php
declare(strict_types=1);
require_once __DIR__ . '/afirmacion-data.php';
require_once __DIR__ . '/verificador.php';
require_once __DIR__ . '/llm.php';

function preverix_d4_code(string $environment, string $prefix): ?string
{
    return $environment === 'demo' ? 'DEMO-D4-' . $prefix . '-' . bin2hex(random_bytes(12)) : null;
}

function preverix_d4_query(PDO $pdo, string $sql, array $values = []): PDOStatement
{
    $q = $pdo->prepare($sql); $q->execute($values); return $q;
}

function preverix_d4_source(PDO $pdo, string $caseId, string $sourceId): array
{
    $source = preverix_d4_query($pdo, 'SELECT * FROM fuente WHERE id=? AND expediente_id=?', [$sourceId, $caseId])->fetch();
    if (!$source) { throw new InvalidArgumentException('La fuente no pertenece al expediente.'); }
    if ($source['clase_evidencia'] === null) { throw new InvalidArgumentException('Seleccione una fuente con clasificación de evidencia registrada.'); }
    return $source;
}

function preverix_d4_source_save(PDO $pdo,string $environment,string $caseId,array $input): void
{
    $document=preverix_claim_text($input,'documento',2048,true);
    $class=preverix_claim_text($input,'clase_evidencia',40,true);
    if (!in_array($class,['oficial_cliente','declaracion_profesional','tercero'],true)) {throw new InvalidArgumentException('Clase de evidencia inválida.');}
    $date=preverix_claim_date(preverix_input($input,'fecha_dato'),'fecha del dato');
    $today=(new DateTimeImmutable('today',new DateTimeZone('America/Lima')))->format('Y-m-d');
    if ($date!==null && $date>$today) {throw new InvalidArgumentException('La fecha del dato no puede ser futura.');}
    $code=$environment==='demo'?preverix_claim_text($input,'codigo_demo',80,true):null;
    if ($code!==null && !preg_match('/\ADEMO-[A-Za-z0-9_-]+\z/',$code)) {throw new InvalidArgumentException('El código de demostración debe empezar por DEMO-.');}
    if ($environment==='real' && $class!=='oficial_cliente') {throw new InvalidArgumentException('El registro real requiere una fuente oficial del cliente.');}
    preverix_d4_query($pdo,'INSERT INTO fuente (expediente_id,tipo,url_o_documento,fecha_consulta,fecha_dato,clase_evidencia,es_demo,codigo_demo) VALUES (?,?,?,?,?,?,?,?)',
        [$caseId,$environment==='demo'?'prueba_demo':'oficial_cliente',$document,$today,$date,$class,$environment==='demo'?1:0,$code]);
}

function preverix_d4_prompt_save(string $body, string $operator): string
{
    if (trim($body) === '' || mb_strlen($body, 'UTF-8') > 6000) { throw new InvalidArgumentException('Escriba un prompt de entre 1 y 6000 caracteres.'); }
    $directory = dirname(__DIR__) . '/prompts';
    if (!is_dir($directory)) { mkdir($directory, 0770, true); }
    for ($n = 1; $n <= 10000; $n++) {
        $name = 'extractor_v' . $n . '.md';
        $file = @fopen($directory . '/' . $name, 'x');
        if ($file === false) { if (file_exists($directory . '/' . $name)) { continue; } throw new RuntimeException('No se pudo crear el prompt en prompts/.'); }
        $header = "---\nproposito: Extraer afirmaciones para revision en PREVERIX\nversion: v$n\nentradas: Texto fuente registrado\nsalida: afirmaciones e instrucciones_detectadas segun extractor-schema.json\nreglas: Definidas por el equipo en el cuerpo de esta version\ncambios_respecto_de_la_version_anterior: " . ($n === 1 ? 'Version inicial' : 'Nueva redaccion guardada por el operador') . "\n---\n\n";
        try { if (fwrite($file, $header . trim($body) . "\n") === false) { throw new RuntimeException('No se pudo escribir el prompt.'); } }
        finally { fclose($file); }
        return $name;
    }
    throw new RuntimeException('Límite de versiones del prompt alcanzado.');
}

/** Reserva y consume antes del envío; un timeout también consume. No mantiene bloqueo durante HTTPS. */
function preverix_d4_attempt(PDO $pdo, string $environment, string $caseId, string $operation, int $number, string $provider, string $model): string
{
    $pdo->beginTransaction();
    try {
        // Una sola fila por expediente, protegida por PK y bloqueo.
        preverix_d4_query($pdo, 'SELECT id FROM expediente WHERE id=? FOR UPDATE', [$caseId]);
        if (!preverix_d4_query($pdo, 'SELECT expediente_id FROM presupuesto_ia WHERE expediente_id=?', [$caseId])->fetchColumn()) {
            preverix_d4_query($pdo, 'INSERT INTO presupuesto_ia (expediente_id,codigo_demo) VALUES (?,?)', [$caseId, preverix_d4_code($environment, 'PRES')]);
        }
        $budget = preverix_d4_query($pdo, 'SELECT * FROM presupuesto_ia WHERE expediente_id=? FOR UPDATE', [$caseId])->fetch();
        if ((int)$budget['intentos_consumidos'] + (int)$budget['intentos_reservados'] >= 20) { throw new InvalidArgumentException('Se alcanzó el límite de 20 envíos IA del expediente. Use el registro manual.'); }
        preverix_d4_query($pdo, 'UPDATE presupuesto_ia SET intentos_consumidos=intentos_consumidos+1 WHERE expediente_id=?', [$caseId]);
        $attempt = preverix_case_new_operation();
        preverix_d4_query($pdo, "INSERT INTO intento_ia (id,operacion_id,numero_intento,proveedor,modelo,estado,codigo_demo) VALUES (?,?,?,?,?,'en_vuelo',?)",
            [$attempt,$operation,$number,$provider,$model,preverix_d4_code($environment,'INT')]);
        $pdo->commit(); return $attempt;
    } catch (Throwable $e) { if ($pdo->inTransaction()) { $pdo->rollBack(); } throw $e; }
}

function preverix_d4_extract(PDO $pdo, string $environment, string $caseId, array $input, string $operator, ?callable $transport = null): int
{
    $sourceId = preverix_detail_id($input['fuente_id'] ?? null, 'fuente');
    $source = preverix_d4_source($pdo,$caseId,$sourceId);
    $text = preverix_claim_text($input,'texto',8000,true);
    $version = $input['prompt_version'] ?? '';
    if (!is_string($version)) { throw new InvalidArgumentException('Versión inválida.'); }
    $prompt = preverix_llm_prompt($version);
    if (mb_strlen($prompt . $text, 'UTF-8') > 8000) { throw new InvalidArgumentException('El prompt y el texto juntos superan 8000 caracteres. Reduzca el contexto sin cortar hechos.'); }
    $settings = preverix_llm_settings();
    $providerOrder = preverix_llm_provider_order($settings);
    if ($providerOrder === []) {
        throw new InvalidArgumentException('Configure GROQ_API_KEY y GROQ_MODEL, o GEMINI_API_KEY y GEMINI_MODEL como alternativa, en el .env local.');
    }
    $operation = preverix_detail_uuid($input['operacion_id'] ?? null,'operación');
    $fingerprint = hash('sha256',json_encode([$caseId,$sourceId,$text,$version,hash('sha256',$prompt),$operator],JSON_THROW_ON_ERROR));
    $existing = preverix_d4_query($pdo,'SELECT * FROM operacion_ia WHERE id=?',[$operation])->fetch();
    if ($existing) {
        if ($existing['expediente_id'] != $caseId || !hash_equals($existing['clave_idempotencia'],hash('sha256',$fingerprint . $operation))) { throw new InvalidArgumentException('La operación ya corresponde a otro contenido.'); }
        $ingestId = preverix_d4_query($pdo,'SELECT id FROM ingesta WHERE operacion_id=?',[$operation])->fetchColumn();
        if ($ingestId !== false) { return (int)$ingestId; }
        throw new InvalidArgumentException('Esta operación ya fue enviada y no tiene resultado confirmado. No se reenviará al refrescar.');
    }
    // Dos ingestas explícitas del mismo texto son legítimas (E4); un POST reenviado conserva UUID.
    if (($input['forzar_reextraccion'] ?? '') !== '1') {
        $duplicateIngestId = preverix_d4_query(
            $pdo,
            "SELECT id FROM ingesta WHERE expediente_id=? AND fuente_id=? AND texto_sha256=? AND prompt_sha256=? AND resultado='aceptada' ORDER BY id DESC LIMIT 1",
            [$caseId, $sourceId, hash('sha256', $text), hash('sha256', $prompt)]
        )->fetchColumn();
        if ($duplicateIngestId !== false) {
            return (int) $duplicateIngestId;
        }
    }
    preverix_d4_query($pdo,"INSERT INTO operacion_ia (id,expediente_id,componente,clave_idempotencia,estado,codigo_demo) VALUES (?,?,'C4',?,'iniciada',?)",
        [$operation,$caseId,hash('sha256',$fingerprint . $operation),preverix_d4_code($environment,'OP')]);
    // La clave almacenada incluye UUID para permitir E4; el contenido se valida antes de recuperar.
    $provider=$providerOrder[0]; $raw=null; $failure=null; $attempt=null; $response=null;
    try {
        for ($number=1;$number<=2;$number++) {
            $model=$settings[strtoupper($provider).'_MODEL'] ?? '';
            if ($model === '') { throw new InvalidArgumentException('Falta el modelo configurado del proveedor.'); }
            $attempt=preverix_d4_attempt($pdo,$environment,$caseId,$operation,$number,$provider,$model);
            try {
                $raw=($transport ?? 'preverix_llm_call')($settings,$provider,$prompt,$text);
                preverix_d4_query($pdo,"UPDATE intento_ia SET estado='enviado_confirmado' WHERE id=?",[$attempt]);
                try { $response=preverix_vr1_esquema($raw); break; }
                catch (InvalidArgumentException $e) {
                    $failure=$e->getMessage();
                    preverix_d4_query($pdo,"UPDATE intento_ia SET estado='descartado',motivo=? WHERE id=?",[$failure,$attempt]);
                    if ($number===2) { break; }
                }
            } catch (PreverixLlmException $e) {
                preverix_d4_query($pdo,"UPDATE intento_ia SET estado='fallado',motivo=? WHERE id=?",[$e->getMessage(),$attempt]);
                if ($number===1 && $provider==='groq' && $e->fallbackEligible && ($providerOrder[1]??null)==='gemini') {
                    $provider='gemini'; continue;
                }
                throw $e;
            }
        }
        return preverix_d4_store($pdo,$environment,$caseId,$source,$operation,$attempt,$text,$version,$prompt,$provider,$model,$raw,$response,$failure,$operator);
    } catch (Throwable $e) {
        preverix_d4_query($pdo,"UPDATE operacion_ia SET estado='fallada' WHERE id=?",[$operation]);
        throw $e;
    }
}

function preverix_d4_known_hashes(PDO $pdo, string $sourceId): array
{
    $hashes = preverix_d4_query($pdo, 'SELECT LOWER(HEX(huella_identidad)) FROM extraccion_identidad WHERE fuente_id=?', [$sourceId])->fetchAll(PDO::FETCH_COLUMN);
    $rows = preverix_d4_query($pdo, 'SELECT sujeto_tipo, sujeto, atributo, valor FROM propuesta WHERE fuente_id=?', [$sourceId])->fetchAll();
    foreach ($rows as $row) {
        $hashes[] = preverix_vr7_idempotencia($row, $sourceId);
    }
    return array_values(array_unique($hashes));
}

function preverix_d4_store(PDO $pdo,string $environment,string $caseId,array $source,string $operation,string $attempt,string $text,string $version,string $prompt,string $provider,string $model,?string $raw,?array $response,?string $failure,string $operator): int
{
    $ownsTransaction=!$pdo->inTransaction();
    if ($ownsTransaction) {$pdo->beginTransaction();}
    try {
        preverix_d4_query($pdo,'SELECT id FROM expediente WHERE id=? FOR UPDATE',[$caseId]);
        $known=preverix_d4_known_hashes($pdo,(string)$source['id']);
        $verification=$response===null ? ['aceptadas'=>[],'descartadas'=>[],'instrucciones_detectadas'=>[]] : preverix_verificar($raw,$text,$source,$known);
        $verification['texto_fuente']=$text;
        preverix_d4_query($pdo,'INSERT INTO ingesta (expediente_id,fuente_id,operacion_id,intento_id,texto_sha256,prompt_version,prompt_sha256,proveedor,modelo,resultado,cantidad_afirmaciones,cantidad_instrucciones,respuesta_json,codigo_demo) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
            [$caseId,$source['id'],$operation,$attempt,hash('sha256',$text),$version,hash('sha256',$prompt),$provider,$model,$response===null?'rechazada':'aceptada',count($response['afirmaciones']??[]),count($response['instrucciones_detectadas']??[]),$response===null?null:json_encode($response,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),preverix_d4_code($environment,'ING')]);
        $id=(int)$pdo->lastInsertId();
        if ($response===null) { $verification['descartadas'][]=preverix_vr8_descarte([], 'VR-1',$failure??'Respuesta inválida tras el reintento permitido.'); }
        foreach ($verification['descartadas'] as $discard) {
            preverix_d4_query($pdo,'INSERT INTO descarte (expediente_id,ingesta_id,fuente_id,regla,motivo,payload_enmascarado,codigo_demo) VALUES (?,?,?,?,?,?,?)',
                [$caseId,$id,$source['id'],$discard['regla'],$discard['motivo'],json_encode($discard['afirmacion'],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),preverix_d4_code($environment,'DES')]);
        }
        foreach ($verification['aceptadas'] as $accepted) {
            $c=$accepted['afirmacion'];
            preverix_d4_query($pdo,'INSERT INTO propuesta (expediente_id,ingesta_id,fuente_id,sujeto_tipo,sujeto,atributo,valor,texto_literal,idioma,traduccion_es,es_inferencia,es_vacante,propuesta_json,huella_identidad,codigo_demo) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,UNHEX(?),?)',
                [$caseId,$id,$source['id'],$c['sujeto_tipo'],$c['sujeto'],$c['atributo'],$c['valor'],$c['texto_literal'],$c['idioma'],$c['traduccion_es'],(int)$c['es_inferencia'],(int)$c['es_vacante'],json_encode($c,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),$accepted['huella'],preverix_d4_code($environment,'PRO')]);
            $proposal=(int)$pdo->lastInsertId();
            preverix_d4_query($pdo,'INSERT INTO extraccion_identidad (expediente_id,fuente_id,propuesta_id,huella_identidad,codigo_demo) VALUES (?,?,?,UNHEX(?),?)',[$caseId,$source['id'],$proposal,$accepted['huella'],preverix_d4_code($environment,'IDE')]);
            preverix_d4_query($pdo,"INSERT INTO revision (propuesta_id,decision,operador,motivo,codigo_demo) VALUES (?,'propuesto',?,'Verificador completado; pendiente de aprobación humana',?)",[$proposal,$operator,preverix_d4_code($environment,'REV')]);
        }
        preverix_d4_query($pdo,'UPDATE operacion_ia SET estado=?,resultado_json=? WHERE id=?',[$response===null?'descartada':'completada',$response===null?null:json_encode($verification,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),$operation]);
        if ($ownsTransaction) {$pdo->commit();}return $id;
    } catch (Throwable $e) { if ($ownsTransaction && $pdo->inTransaction()) {$pdo->rollBack();}throw $e; }
}

/** Resolver entidades solo al aprobar. Todo ocurre dentro de la transacción del revisor. */
function preverix_d4_entity(PDO $pdo,string $environment,string $caseId,string $type,string $name,array $source,array $claim): int
{
    $tables=['persona'=>['persona','nombre'],'cargo'=>['cargo','titulo_original'],'unidad'=>['unidad_organizativa','nombre']];
    [$table,$field]=$tables[$type];
    $id=preverix_d4_query($pdo,"SELECT id FROM $table WHERE expediente_id=? AND BINARY $field=BINARY ?",[$caseId,$name])->fetchColumn();
    if ($id!==false) {return (int)$id;}
    $code=preverix_d4_code($environment,strtoupper($type));
    if ($type==='persona') {
        if ($environment==='demo' && !str_starts_with($name,'DEMO ')) {throw new InvalidArgumentException('Las personas de demostración deben identificarse con DEMO en el nombre.');}
        if ($environment==='real') {throw new InvalidArgumentException('El PMV requiere registrar y revisar manualmente las personas reales antes de vincularlas.');}
        preverix_d4_query($pdo,"INSERT INTO persona (expediente_id,identificador,nombre,es_demo,tipo_publicacion,codigo_demo) VALUES (?,?,?,1,'no_publicada_demo',?)",[$caseId,$code,$name,$code]);
    } elseif ($type==='cargo') {
        if ($environment==='real') {throw new InvalidArgumentException('La creación de cargos reales no está habilitada por el esquema de este PMV.');}
        preverix_d4_query($pdo,'INSERT INTO cargo (expediente_id,titulo_original,idioma,traduccion,familia,nivel,es_demo,codigo_demo) VALUES (?,?,?,?,NULL,NULL,1,?)',[$caseId,$name,$claim['idioma'],$claim['atributo']==='titulo'?$claim['traduccion_es']:null,$code]);
    } else {
        $org=preverix_d4_query($pdo,'SELECT id FROM organizacion WHERE expediente_id=? ORDER BY id LIMIT 1',[$caseId])->fetchColumn();
        if (!$org) {throw new InvalidArgumentException('Falta la organización del expediente.');}
        preverix_d4_query($pdo,'INSERT INTO unidad_organizativa (expediente_id,organizacion_id,nombre,fuente_id,codigo_demo) VALUES (?,?,?,?,?)',[$caseId,$org,$name,$source['id'],$code]);
    }
    return (int)$pdo->lastInsertId();
}

function preverix_d4_resolve(PDO $pdo,string $environment,string $caseId,array $c,array $source,array $input): array
{
    if ($c['atributo']==='vinculo') {
        // El operador identifica los extremos; el modelo solo ofrece texto, nunca IDs.
        $person=trim((string)($input['persona_nombre']??''));
        $target=trim((string)($input['destino_nombre']??''));
        $type=$input['destino_tipo']??'cargo';
        if ($person==='' || $target==='' || !in_array($type,['cargo','unidad'],true)) {throw new InvalidArgumentException('Indique persona y cargo/unidad literal para aprobar el vínculo.');}
        if (!str_contains(preverix_vr_normalizar($c['texto_literal']),preverix_vr_normalizar($person))
            || !str_contains(preverix_vr_normalizar($c['texto_literal']),preverix_vr_normalizar($target))) {throw new InvalidArgumentException('Los extremos del vínculo deben estar en el fragmento literal.');}
        $personId=preverix_d4_entity($pdo,$environment,$caseId,'persona',$person,$source,$c);
        $targetId=preverix_d4_entity($pdo,$environment,$caseId,$type,$target,$source,$c);
        $org=preverix_d4_query($pdo,'SELECT id FROM organizacion WHERE expediente_id=? ORDER BY id LIMIT 1',[$caseId])->fetchColumn();
        $cargo=$type==='cargo'?$targetId:null; $unit=$type==='unidad'?$targetId:null;
        $id=preverix_d4_query($pdo,'SELECT id FROM vinculo WHERE persona_id=? AND organizacion_id=? AND cargo_id <=> ? AND unidad_organizativa_id <=> ? AND fecha_fin IS NULL',[$personId,$org,$cargo,$unit])->fetchColumn();
        if ($id===false) {
            preverix_d4_query($pdo,'INSERT INTO vinculo (persona_id,organizacion_id,cargo_id,unidad_organizativa_id,es_demo,codigo_demo) VALUES (?,?,?,?,?,?)',[$personId,$org,$cargo,$unit,$environment==='demo'?1:0,preverix_d4_code($environment,'VIN')]);$id=$pdo->lastInsertId();
        }
        return ['vinculo_id'=>(int)$id];
    }
    if ($c['sujeto_tipo']==='organizacion') {
        $org=preverix_d4_query($pdo,'SELECT id FROM organizacion WHERE expediente_id=? AND (BINARY razon_social=BINARY ? OR BINARY nombre_comercial=BINARY ?) LIMIT 1',[$caseId,$c['sujeto'],$c['sujeto']])->fetchColumn();
        if ($org!==false) {return ['organizacion_id'=>(int)$org];}
        if ($c['atributo']==='canal') {
            $org=preverix_d4_query($pdo,'SELECT id FROM organizacion WHERE expediente_id=? ORDER BY id LIMIT 1',[$caseId])->fetchColumn();
            if (!$org) {throw new InvalidArgumentException('Falta la organización.');}return ['organizacion_id'=>(int)$org];
        }
        return ['unidad_organizativa_id'=>preverix_d4_entity($pdo,$environment,$caseId,'unidad',$c['sujeto'],$source,$c)];
    }
    $name=$c['sujeto_tipo']==='cargo' && $c['atributo']==='titulo' ? $c['valor'] : $c['sujeto'];
    return [$c['sujeto_tipo'].'_id'=>preverix_d4_entity($pdo,$environment,$caseId,$c['sujeto_tipo'],$name,$source,$c)];
}

function preverix_d4_discard_summary(mixed $payload): array
{
    $claim = is_string($payload) ? json_decode($payload, true) : $payload;
    if (!is_array($claim)) {
        return ['etiqueta' => '', 'valor' => null, 'fragmento' => null];
    }
    $clean = static fn(string $key): ?string => isset($claim[$key]) && is_string($claim[$key]) && trim($claim[$key]) !== ''
        ? trim($claim[$key])
        : null;
    $subject = $clean('sujeto');
    $attribute = $clean('atributo');
    $label = implode(' · ', array_filter([$subject, $attribute], static fn($v) => $v !== null));
    return [
        'etiqueta' => $label,
        'valor' => $clean('valor'),
        'fragmento' => $clean('texto_literal'),
    ];
}

function preverix_d4_group_proposals(array $items, bool $isPreview = false): array
{
    $groups = [];
    foreach ($items as $index => $item) {
        $claim = $isPreview ? $item['afirmacion'] : $item;
        $eval = $item['evaluacion'];
        $ungroupable = $claim['atributo'] === 'vinculo'
            || ($eval['e'] === 'E5' && $claim['atributo'] === 'titulo' && $claim['sujeto_tipo'] === 'cargo');
        $key = $ungroupable
            ? 'single:' . ($isPreview ? $index : $item['id'])
            : $claim['sujeto_tipo'] . '|' . preverix_vr_normalizar_identidad((string) $claim['sujeto']) . '|' . $claim['atributo'] . '|' . $eval['e'];
        if (!isset($groups[$key])) {
            $groups[$key] = [
                'sujeto_tipo' => $claim['sujeto_tipo'],
                'sujeto' => $claim['sujeto'],
                'atributo' => $claim['atributo'],
                'evaluacion' => $eval,
                'items' => [],
            ];
        }
        $groups[$key]['items'][] = $item;
    }
    return array_values($groups);
}

function preverix_d4_group_by_subject(array $items, bool $isPreview = false): array
{
    $subjects = [];
    foreach ($items as $item) {
        $claim = $isPreview ? $item['afirmacion'] : $item;
        $subjectKey = $claim['sujeto_tipo'] . '|' . preverix_vr_normalizar_identidad((string) $claim['sujeto']);
        if (!isset($subjects[$subjectKey])) {
            $subjects[$subjectKey] = [
                'sujeto_tipo' => $claim['sujeto_tipo'],
                'sujeto' => $claim['sujeto'],
                'atributos' => [],
                'total' => 0,
                'pendientes' => 0,
            ];
        }
        $attr = (string) $claim['atributo'];
        if (!isset($subjects[$subjectKey]['atributos'][$attr])) {
            $subjects[$subjectKey]['atributos'][$attr] = [
                'atributo' => $attr,
                'items' => [],
            ];
        }
        $subjects[$subjectKey]['atributos'][$attr]['items'][] = $item;
        $subjects[$subjectKey]['total']++;
        if (!$isPreview && ($item['decision'] ?? '') === 'propuesto') {
            $subjects[$subjectKey]['pendientes']++;
        }
    }
    foreach ($subjects as &$subjectGroup) {
        $subjectGroup['atributos'] = array_values($subjectGroup['atributos']);
    }
    unset($subjectGroup);
    return array_values($subjects);
}

function preverix_d4_single_review_input(array $input, string $id): array
{
    $single = $input;
    unset($single['propuesta_ids']);
    $single['propuesta_id'] = $id;
    foreach (['persona_nombre', 'destino_nombre', 'destino_tipo', 'sujeto_documentado', 'bases', 'razonamiento'] as $field) {
        if (isset($input[$field]) && is_array($input[$field])) {
            $single[$field] = $input[$field][$id] ?? '';
        }
    }
    return $single;
}

function preverix_d4_review(PDO $pdo,string $environment,string $caseId,array $input,string $operator): string
{
    if (!isset($input['propuesta_id']) && array_key_exists('propuesta_ids', $input)) {
        $rawIds = is_array($input['propuesta_ids']) ? $input['propuesta_ids'] : [];
        $ids = [];
        foreach ($rawIds as $candidate) {
            $ids[] = preverix_detail_id($candidate, 'propuesta');
        }
        $ids = array_values(array_unique($ids));
        if ($ids === []) {
            throw new InvalidArgumentException('Seleccione al menos una propuesta del checklist para revisar.');
        }
        if (count($ids) === 1) {
            return preverix_d4_review($pdo, $environment, $caseId, preverix_d4_single_review_input($input, $ids[0]), $operator);
        }
        $ownsTransaction = !$pdo->inTransaction();
        if ($ownsTransaction) { $pdo->beginTransaction(); }
        try {
            $lastMessage = '';
            foreach ($ids as $singleId) {
                $lastMessage = preverix_d4_review($pdo, $environment, $caseId, preverix_d4_single_review_input($input, $singleId), $operator);
            }
            if ($ownsTransaction) { $pdo->commit(); }
            $count = count($ids);
            return ($input['decision'] ?? '') === 'rechazado'
                ? "$count propuestas rechazadas; se conserva su historial."
                : "$count afirmaciones incorporadas al directorio. ($lastMessage)";
        } catch (Throwable $e) {
            if ($ownsTransaction && $pdo->inTransaction()) { $pdo->rollBack(); }
            throw $e;
        }
    }
    $id=preverix_detail_id($input['propuesta_id']??null,'propuesta');
    $decision=$input['decision']??'';
    if (!in_array($decision,['aprobado','rechazado'],true)) {throw new InvalidArgumentException('Decisión inválida.');}
    $reason=preverix_claim_text($input,'motivo',500,true);
    $ownsTransaction=!$pdo->inTransaction();
    if ($ownsTransaction) {$pdo->beginTransaction();}
    try {
        preverix_d4_query($pdo,'SELECT id FROM expediente WHERE id=? FOR UPDATE',[$caseId]);
        // El expediente ya está bloqueado: no pedir bloqueo UPDATE sobre revisiones inmutables.
        $p=preverix_d4_query($pdo,'SELECT p.*,r.decision FROM propuesta p JOIN revision r ON r.id=(SELECT MAX(id) FROM revision WHERE propuesta_id=p.id) WHERE p.id=? AND p.expediente_id=?',[$id,$caseId])->fetch();
        if (!$p || $p['decision']!=='propuesto') {throw new InvalidArgumentException('La propuesta ya fue revisada o no pertenece al expediente.');}
        if ($decision==='rechazado') {
            preverix_d4_query($pdo,'INSERT INTO revision (propuesta_id,decision,operador,motivo,codigo_demo) VALUES (?,?,?,?,?)',[$id,$decision,$operator,$reason,preverix_d4_code($environment,'REV')]);
            if ($ownsTransaction) {$pdo->commit();}return 'Propuesta rechazada; se conserva su historial.';
        }
        $c=json_decode($p['propuesta_json'],true,64,JSON_THROW_ON_ERROR);
        $source=preverix_d4_source($pdo,$caseId,(string)$p['fuente_id']);
        $resultJson=preverix_d4_query($pdo,'SELECT o.resultado_json FROM ingesta i JOIN operacion_ia o ON o.id=i.operacion_id WHERE i.id=?',[$p['ingesta_id']])->fetchColumn();
        $originalText=json_decode((string)$resultJson,true)['texto_fuente']??$c['texto_literal'];
        $evaluation=preverix_vr4_evidencia_vigencia($c,$source,$originalText);
        if ($evaluation['e']==='E5') {
            $bases=trim((string)($input['bases']??''));$reasoning=preverix_claim_text($input,'razonamiento',2000,true);
            if ($bases==='') {throw new InvalidArgumentException('Una inferencia necesita UUID de versiones de base y razonamiento revisado.');}
            foreach (preg_split('/[\s,]+/',$bases,-1,PREG_SPLIT_NO_EMPTY) as $base) {
                preverix_detail_uuid($base,'base');
                if (!preverix_d4_query($pdo,'SELECT v.id FROM afirmacion_version v JOIN afirmacion a ON a.id=v.afirmacion_id WHERE v.id=? AND a.expediente_id=?',[$base,$caseId])->fetchColumn()) {throw new InvalidArgumentException('Una base no pertenece al expediente.');}
            }
            $evaluation['e']='E5';
        }
        if ($evaluation['e']==='E5' && $c['atributo']==='titulo' && $c['sujeto_tipo']==='cargo') {
            // Guardar la sugerencia sobre un sujeto documentado, nunca crear el título inferido como cargo.
            $documented=trim((string)($input['sujeto_documentado']??''))?:$c['sujeto'];
            if (!str_contains(preverix_vr_normalizar($originalText),preverix_vr_normalizar($documented))) {throw new InvalidArgumentException('Indique el nombre literal del cargo o unidad sobre el que se propone el título inferido.');}
            $cargo=preverix_d4_query($pdo,'SELECT id FROM cargo WHERE expediente_id=? AND BINARY titulo_original=BINARY ?',[$caseId,$documented])->fetchColumn();
            $subject=$cargo!==false?['cargo_id'=>(int)$cargo]:['unidad_organizativa_id'=>preverix_d4_entity($pdo,$environment,$caseId,'unidad',$documented,$source,$c)];
        } else {$subject=preverix_d4_resolve($pdo,$environment,$caseId,$c,$source,$input);}
        if (($input['actualidad']??'')==='1' && $source['fecha_dato']!==null && $evaluation['v']!=='V3') {
            $age=(new DateTimeImmutable($source['fecha_dato']))->diff(new DateTimeImmutable('today',new DateTimeZone('America/Lima')));
            if ($age->y*12+$age->m<=12) {
                $evaluation['v']='V1';$evaluation['causa']=$evaluation['e'].': clase e inferencia verificadas. V1: actualidad revisada por el operador. '.$reason;
            }
        }
        $column=array_key_first($subject); // Columna producida por el resolver, nunca por texto externo.
        preverix_d4_query($pdo,"INSERT INTO afirmacion (expediente_id,$column,atributo,naturaleza,codigo_demo) VALUES (?,?,?,?,?)",[$caseId,$subject[$column],$c['atributo'],$evaluation['e']==='E5'?'hipotesis':'afirmacion',preverix_d4_code($environment,'AFI')]);
        $claimId=(int)$pdo->lastInsertId();$version=preverix_case_new_operation();
        preverix_d4_query($pdo,'INSERT INTO afirmacion_version (id,afirmacion_id,numero_version,valor,idioma,traduccion_es,fuente_principal_id,fragmento,autor,motivo,propuesta_origen_id,codigo_demo) VALUES (?,?,1,?,?,?,?,?,?,?,?,?)',
            [$version,$claimId,$c['valor'],$c['idioma'],$c['traduccion_es'],$source['id'],$c['texto_literal'],$operator,$reason,$id,preverix_d4_code($environment,'AFV')]);
        preverix_d4_query($pdo,"INSERT INTO afirmacion_fuente (afirmacion_version_id,fuente_id,rol,codigo_demo) VALUES (?,?,'principal',?)",[$version,$source['id'],preverix_d4_code($environment,'FUE')]);
        $today=(new DateTimeImmutable('today',new DateTimeZone('America/Lima')))->format('Y-m-d');
        preverix_d4_query($pdo,"INSERT INTO evaluacion (afirmacion_version_id,fecha_evaluacion,estado_e,vigencia_v,causa,conflictos,evaluacion_tipo,codigo_demo) VALUES (?,?,?,?,?,?,'inicial',?)",
            [$version,$today,$evaluation['e'],$evaluation['v'],$evaluation['causa'],json_encode(['d4'=>1,'es_vacante'=>$c['es_vacante'],'bases'=>$input['bases']??'','razonamiento'=>$input['razonamiento']??''],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),preverix_d4_code($environment,'EVA')]);
        preverix_d4_query($pdo,"INSERT INTO revision (afirmacion_version_id,decision,operador,motivo,codigo_demo) VALUES (?,'aprobado',?,?,?)",[$version,$operator,$reason,preverix_d4_code($environment,'REV')]);
        preverix_d4_query($pdo,"INSERT INTO revision (propuesta_id,decision,operador,motivo,codigo_demo) VALUES (?,'aprobado',?,?,?)",[$id,$operator,$reason,preverix_d4_code($environment,'REV')]);
        preverix_d4_query($pdo,'UPDATE propuesta SET afirmacion_version_id=? WHERE id=?',[$version,$id]);
        preverix_d4_query($pdo,'UPDATE afirmacion SET version_activa_id=? WHERE id=?',[$version,$claimId]);
        if ($ownsTransaction) {$pdo->commit();}return 'Afirmación incorporada con estado '.$evaluation['e'].' y vigencia '.$evaluation['v'].'.';
    } catch (Throwable $e) {if ($ownsTransaction && $pdo->inTransaction()) {$pdo->rollBack();}throw $e;}
}
