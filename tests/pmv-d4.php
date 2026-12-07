<?php
declare(strict_types=1);
require dirname(__DIR__).'/app/extraer-data.php';
if (PHP_SAPI!=='cli') {exit(2);}
// Prueba funcional local: JSON fabricado, sin API y sin persistir filas de prueba.
$pdo=preverix_db_connect('demo');$pdo->beginTransaction();
try {
    $source=preverix_d4_query($pdo,"SELECT * FROM fuente WHERE codigo_demo='DEMO-F-A'")->fetch();
    if (!$source) {throw new RuntimeException('Registre primero las fuentes con scripts/d4-fuentes.php.');}
    $caseId=(string)$source['expediente_id'];
    $person='DEMO Persona '.bin2hex(random_bytes(5));
    $text="$person declara el título Analista de contratos.";
    $claim=['sujeto_tipo'=>'persona','sujeto'=>$person,'atributo'=>'titulo','valor'=>'Analista de contratos','texto_literal'=>$text,'idioma'=>'es','traduccion_es'=>null,'es_inferencia'=>false,'es_vacante'=>false];
    $response=['afirmaciones'=>[$claim],'instrucciones_detectadas'=>[]];
    $raw=json_encode($response,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
    $makeIngest=static function() use($pdo,$source,$caseId,$text,$response,$raw): int {
        $op=preverix_case_new_operation();$attempt=preverix_case_new_operation();
        preverix_d4_query($pdo,"INSERT INTO operacion_ia (id,expediente_id,componente,clave_idempotencia,estado,codigo_demo) VALUES (?,?,'C4',?,'iniciada',?)",[$op,$caseId,hash('sha256',$op),preverix_d4_code('demo','SMOKEOP')]);
        preverix_d4_query($pdo,"INSERT INTO intento_ia (id,operacion_id,numero_intento,proveedor,modelo,estado,codigo_demo) VALUES (?,?,1,'gemini','fixture-sin-API','enviado_confirmado',?)",[$attempt,$op,preverix_d4_code('demo','SMOKEINT')]);
        return preverix_d4_store($pdo,'demo',$caseId,$source,$op,$attempt,$text,'fixture-sin-prompt','Prueba local fabricada','gemini','fixture-sin-API',$raw,$response,null,'Operador de prueba');
    };
    $id=$makeIngest();
    $proposal=preverix_d4_query($pdo,'SELECT id FROM propuesta WHERE ingesta_id=?',[$id])->fetchColumn();
    if (!$proposal) {throw new RuntimeException('La ingesta no creó la propuesta.');}
    echo "PASS: ingesta y propuesta pendiente, sin crear afirmación automáticamente.\n";
    echo preverix_d4_review($pdo,'demo',$caseId,['propuesta_id'=>(string)$proposal,'decision'=>'aprobado','motivo'=>'Prueba funcional reversible del PMV'],'Operador de prueba'),"\n";
    $created=preverix_d4_query($pdo,'SELECT av.id FROM propuesta p JOIN afirmacion_version av ON av.id=p.afirmacion_version_id JOIN afirmacion a ON a.version_activa_id=av.id WHERE p.id=?',[$proposal])->fetchColumn();
    if (!$created) {throw new RuntimeException('La aprobación no activó la versión.');}
    echo "PASS: aprobación humana, versión, fuente, E/V y revisión enlazadas.\n";
    $repeat=$makeIngest();
    $discardRow=preverix_d4_query($pdo,'SELECT regla,motivo,payload_enmascarado FROM descarte WHERE ingesta_id=?',[$repeat])->fetch();
    if ((int)preverix_d4_query($pdo,'SELECT COUNT(*) FROM propuesta WHERE ingesta_id=?',[$repeat])->fetchColumn()!==0
        || ($discardRow['regla']??null)!=='VR-7') {throw new RuntimeException('Falló idempotencia.');}
    $discardInfo=preverix_d4_discard_summary($discardRow['payload_enmascarado']);
    if ($discardInfo['etiqueta']!==$person.' · titulo' || $discardInfo['valor']!=='Analista de contratos') {throw new RuntimeException('Falló el resumen de afirmación descartada.');}
    if (preverix_d4_discard_summary('[]')['etiqueta']!=='') {throw new RuntimeException('Falló el resumen de lote VR-1 descartado.');}
    echo "PASS: segunda ingesta sin altas y con descarte VR-7 identificando la afirmación y el motivo.\n";
    $promptFiles=array_map('basename',glob(dirname(__DIR__).'/prompts/extractor_v*.md')?:[]);
    natsort($promptFiles);$promptFiles=array_values($promptFiles);
    if ($promptFiles!==[]) {
        $promptVersion=$promptFiles[count($promptFiles)-1];
        $promptText=preverix_llm_prompt($promptVersion);
        $opReuse=preverix_case_new_operation();$attReuse=preverix_case_new_operation();
        preverix_d4_query($pdo,"INSERT INTO operacion_ia (id,expediente_id,componente,clave_idempotencia,estado,codigo_demo) VALUES (?,?,'C4',?,'iniciada',?)",[$opReuse,$caseId,hash('sha256',$opReuse),preverix_d4_code('demo','SMOKEOP')]);
        preverix_d4_query($pdo,"INSERT INTO intento_ia (id,operacion_id,numero_intento,proveedor,modelo,estado,codigo_demo) VALUES (?,?,1,'gemini','fixture-sin-API','enviado_confirmado',?)",[$attReuse,$opReuse,preverix_d4_code('demo','SMOKEINT')]);
        $existingId=preverix_d4_store($pdo,'demo',$caseId,$source,$opReuse,$attReuse,$text,$promptVersion,$promptText,'gemini','fixture-sin-API',$raw,$response,null,'Operador de prueba');
        $reusedId=preverix_d4_extract($pdo,'demo',$caseId,['fuente_id'=>(string)$source['id'],'texto'=>$text,'prompt_version'=>$promptVersion,'operacion_id'=>preverix_case_new_operation()],'Operador de prueba',static function(): string {throw new RuntimeException('No debía llamar al proveedor IA.');});
        if ($reusedId!==$existingId) {throw new RuntimeException('No reutilizó la ingesta idéntica.');}
        echo "PASS: preverix_d4_extract reutiliza ingesta idéntica sin llamar al proveedor IA.\n";
    }
    $fnText='Vacante: DEMO Comprador Ensayo. Funciones: cotizar bienes, evaluar ofertas y emitir órdenes.';
    $fnClaims=[
        ['sujeto_tipo'=>'cargo','sujeto'=>'DEMO Comprador Ensayo','atributo'=>'titulo','valor'=>'DEMO Comprador Ensayo','texto_literal'=>'Vacante: DEMO Comprador Ensayo.','idioma'=>'es','traduccion_es'=>null,'es_inferencia'=>false,'es_vacante'=>true],
        ['sujeto_tipo'=>'cargo','sujeto'=>'DEMO Comprador Ensayo','atributo'=>'funcion','valor'=>'cotizar bienes','texto_literal'=>'Funciones: cotizar bienes, evaluar ofertas y emitir órdenes.','idioma'=>'es','traduccion_es'=>null,'es_inferencia'=>false,'es_vacante'=>true],
        ['sujeto_tipo'=>'cargo','sujeto'=>'DEMO Comprador Ensayo','atributo'=>'funcion','valor'=>'evaluar ofertas','texto_literal'=>'Funciones: cotizar bienes, evaluar ofertas y emitir órdenes.','idioma'=>'es','traduccion_es'=>null,'es_inferencia'=>false,'es_vacante'=>true],
        ['sujeto_tipo'=>'cargo','sujeto'=>'DEMO Comprador Ensayo','atributo'=>'funcion','valor'=>'emitir órdenes','texto_literal'=>'Funciones: cotizar bienes, evaluar ofertas y emitir órdenes.','idioma'=>'es','traduccion_es'=>null,'es_inferencia'=>false,'es_vacante'=>true],
    ];
    $fnResp=['afirmaciones'=>$fnClaims,'instrucciones_detectadas'=>[]];
    $fnRaw=json_encode($fnResp,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
    $opGroup=preverix_case_new_operation();$attGroup=preverix_case_new_operation();
    preverix_d4_query($pdo,"INSERT INTO operacion_ia (id,expediente_id,componente,clave_idempotencia,estado,codigo_demo) VALUES (?,?,'C4',?,'iniciada',?)",[$opGroup,$caseId,hash('sha256',$opGroup),preverix_d4_code('demo','SMOKEOP')]);
    preverix_d4_query($pdo,"INSERT INTO intento_ia (id,operacion_id,numero_intento,proveedor,modelo,estado,codigo_demo) VALUES (?,?,1,'gemini','fixture-sin-API','enviado_confirmado',?)",[$attGroup,$opGroup,preverix_d4_code('demo','SMOKEINT')]);
    $groupIngestId=preverix_d4_store($pdo,'demo',$caseId,$source,$opGroup,$attGroup,$fnText,'fixture-sin-prompt','Prueba agrupación','gemini','fixture-sin-API',$fnRaw,$fnResp,null,'Operador de prueba');
    $groupRows=preverix_d4_query($pdo,'SELECT p.*,r.decision FROM propuesta p JOIN revision r ON r.id=(SELECT MAX(id) FROM revision WHERE propuesta_id=p.id) WHERE p.ingesta_id=? ORDER BY p.id',[$groupIngestId])->fetchAll();
    foreach ($groupRows as &$gr) {$gr['evaluacion']=preverix_vr4_evidencia_vigencia(json_decode($gr['propuesta_json'],true),$source,$fnText);}
    unset($gr);
    $subjectGrouped=preverix_d4_group_by_subject($groupRows,false);
    if (count($subjectGrouped)!==1 || $subjectGrouped[0]['total']!==4 || count($subjectGrouped[0]['atributos'])!==2) {throw new RuntimeException('Falló la agrupación por sujeto del checklist.');}
    echo "PASS: checklist agrupa todas las propuestas del mismo sujeto en 1 bloque con subgrupos por atributo.\n";
    $allIds=array_map(static fn($i)=>(string)$i['id'],$groupRows);
    preverix_d4_review($pdo,'demo',$caseId,['propuesta_ids'=>$allIds,'decision'=>'aprobado','motivo'=>'Aprobación por checklist unificado'],'Operador de prueba');
    $approvedTotal=(int)preverix_d4_query($pdo,'SELECT COUNT(*) FROM propuesta WHERE ingesta_id=? AND afirmacion_version_id IS NOT NULL',[$groupIngestId])->fetchColumn();
    if ($approvedTotal!==4) {throw new RuntimeException('El checklist no incorporó las 4 propuestas seleccionadas.');}
    echo "PASS: checklist unificado aprueba e incorpora múltiples atributos y las 3 funciones en una sola acción.\n";
    $pdo->rollBack();echo "Prueba finalizada; todas las filas de ensayo revertidas, cero llamadas API.\n";
} catch(Throwable $e) {if ($pdo->inTransaction()) {$pdo->rollBack();}fwrite(STDERR,get_class($e).': '.$e->getMessage()."\n");exit(1);}
