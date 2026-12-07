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
    if ((int)preverix_d4_query($pdo,'SELECT COUNT(*) FROM propuesta WHERE ingesta_id=?',[$repeat])->fetchColumn()!==0
        || preverix_d4_query($pdo,'SELECT regla FROM descarte WHERE ingesta_id=?',[$repeat])->fetchColumn()!=='VR-7') {throw new RuntimeException('Falló idempotencia.');}
    echo "PASS: segunda ingesta sin altas y con descarte VR-7.\n";
    $pdo->rollBack();echo "Prueba finalizada; todas las filas de ensayo revertidas, cero llamadas API.\n";
} catch(Throwable $e) {if ($pdo->inTransaction()) {$pdo->rollBack();}fwrite(STDERR,get_class($e).': '.$e->getMessage()."\n");exit(1);}
