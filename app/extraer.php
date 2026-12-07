<?php
declare(strict_types=1);
require_once __DIR__ . '/extraer-data.php';
$environment=null;$operator=null;$case=null;$pdo=null;$error='';$notice='';$preview=null;
$sources=[];$ingests=[];$proposals=[];$discards=[];$selectedIngest=null;$selectedProviders=[];$result=[];$budget=0;
$text=preverix_input($_POST,'texto');$json=preverix_input($_POST,'respuesta_json');
$sourceId=preverix_input($_POST,'fuente_id');$selectedPrompt=preverix_input($_POST,'prompt_version');
$operation=preverix_input($_POST,'operacion_id')?:preverix_case_new_operation();
try {
    $environment=preverix_environment($_GET['entorno']??'demo');
    if (!preverix_start_session()) {throw new DomainException('Abra PREVERIX por HTTPS o desde el servidor local.');}
    $config=preverix_operator_config();$operator=$_SESSION['operador']??null;
    if ($config===[] || $operator!==$config['user']) {$operator=null;throw new DomainException('Inicie sesión desde Expediente para extraer afirmaciones.');}
    $pdo=preverix_db_connect($environment);
    $case=preverix_directory_context($pdo,$environment,$_GET['expediente']??null);
    if (!$case) {throw new InvalidArgumentException('Cree primero la ficha del expediente.');}
    $sources=preverix_d4_query($pdo,'SELECT * FROM fuente WHERE expediente_id=? AND clase_evidencia IS NOT NULL ORDER BY id',[$case['id']])->fetchAll();
    if ($_SERVER['REQUEST_METHOD']==='POST') {
        if (!hash_equals(preverix_csrf($environment.':extraer'),preverix_input($_POST,'csrf'))) {throw new DomainException('La solicitud expiró. Recargue la página y vuelva a intentarlo.');}
        $action=preverix_input($_POST,'accion');
        if ($action==='registrar_fuente') {
            preverix_d4_source_save($pdo,$environment,(string)$case['id'],$_POST);
            $notice='Fuente registrada. Ya puede seleccionarla para extraer.';
            $sources=preverix_d4_query($pdo,'SELECT * FROM fuente WHERE expediente_id=? AND clase_evidencia IS NOT NULL ORDER BY id',[$case['id']])->fetchAll();
        } elseif ($action==='guardar_prompt') {
            $selectedPrompt=preverix_d4_prompt_save(preverix_input($_POST,'prompt_equipo'),$operator);
            $notice='Prompt del equipo guardado como '.$selectedPrompt.'.';
        } elseif ($action==='extraer') {
            $id=preverix_d4_extract($pdo,$environment,(string)$case['id'],$_POST,$operator);
            header('Location: extraer.php?'.http_build_query(['entorno'=>$environment,'expediente'=>$case['id'],'ingesta'=>$id]),true,303);exit;
        } elseif ($action==='revisar') {
            $notice=preverix_d4_review($pdo,$environment,(string)$case['id'],$_POST,$operator);
        } elseif ($action==='previsualizar') {
            $source=preverix_d4_source($pdo,(string)$case['id'],preverix_detail_id($sourceId,'fuente'));
            $validText=preverix_claim_text($_POST,'texto',8000,true);
            $known=preverix_d4_query($pdo,'SELECT LOWER(HEX(huella_identidad)) FROM extraccion_identidad WHERE fuente_id=?',[$sourceId])->fetchAll(PDO::FETCH_COLUMN);
            $preview=preverix_verificar($json,$validText,$source,$known);
            $notice='Vista previa sin llamadas IA ni escrituras de afirmaciones.';
        } else {throw new InvalidArgumentException('Acción desconocida.');}
    } elseif ($environment==='demo' && isset($_GET['ejemplo']) && is_string($_GET['ejemplo']) && in_array($_GET['ejemplo'],['A','B','C'],true)) {
        $key=$_GET['ejemplo'];$text=trim(file_get_contents(dirname(__DIR__).'/tests/fuentes/texto_'.$key.'.txt'));
        foreach ($sources as $source) {if ($source['codigo_demo']==='DEMO-F-'.$key) {$sourceId=(string)$source['id'];}}
    }
    $ingests=preverix_d4_query($pdo,'SELECT id,prompt_version,proveedor,modelo,resultado,cantidad_afirmaciones,fecha_ingesta FROM ingesta WHERE expediente_id=? ORDER BY id DESC LIMIT 20',[$case['id']])->fetchAll();
    $ingestId=preverix_input($_GET,'ingesta')?:preverix_input($_POST,'ingesta_id');
    if ($ingestId!=='' && ctype_digit($ingestId)) {
        $selectedIngest=preverix_d4_query($pdo,'SELECT i.*,f.codigo_demo AS fuente_codigo,o.resultado_json FROM ingesta i JOIN fuente f ON f.id=i.fuente_id JOIN operacion_ia o ON o.id=i.operacion_id WHERE i.id=? AND i.expediente_id=?',[$ingestId,$case['id']])->fetch();
        if (!$selectedIngest) {throw new InvalidArgumentException('Ingesta no encontrada en el expediente.');}
        $selectedProviders=preverix_d4_query($pdo,'SELECT proveedor FROM intento_ia WHERE operacion_id=? ORDER BY numero_intento',[$selectedIngest['operacion_id']])->fetchAll(PDO::FETCH_COLUMN);
        $result=json_decode((string)$selectedIngest['resultado_json'],true)??[];
        $proposals=preverix_d4_query($pdo,'SELECT p.*,r.decision FROM propuesta p JOIN revision r ON r.id=(SELECT MAX(id) FROM revision WHERE propuesta_id=p.id) WHERE p.ingesta_id=? AND p.expediente_id=? ORDER BY p.id',[$ingestId,$case['id']])->fetchAll();
        $discards=preverix_d4_query($pdo,'SELECT regla,motivo FROM descarte WHERE ingesta_id=? AND expediente_id=? ORDER BY id',[$ingestId,$case['id']])->fetchAll();
    }
    $budget=(int)preverix_d4_query($pdo,'SELECT intentos_consumidos FROM presupuesto_ia WHERE expediente_id=?',[$case['id']])->fetchColumn();
} catch (DomainException $e) {http_response_code(403);$error=$e->getMessage();}
catch (InvalidArgumentException $e) {http_response_code(422);$error=$e->getMessage();}
catch (PreverixLlmException $e) {http_response_code(502);$error=$e->getMessage();}
catch (Throwable $e) {http_response_code(503);$error='No fue posible completar la operación. Compruebe MySQL, la migración D4 y los permisos configurados.';error_log('PREVERIX D4: '.get_class($e));}
$prompts=array_map('basename',glob(dirname(__DIR__).'/prompts/extractor_v*.md')?:[]);natsort($prompts);$prompts=array_values($prompts);
if ($selectedPrompt==='' && $prompts!==[]) {$selectedPrompt=$prompts[count($prompts)-1];}
$settings=preverix_llm_settings();
$providerOrder=preverix_llm_provider_order($settings);
$groqConfigured=($providerOrder[0]??null)==='groq';
$geminiConfigured=in_array('gemini',$providerOrder,true);
$configured=$providerOrder!==[]&&$prompts!==[];
$base='extraer.php?'.http_build_query(['entorno'=>$environment??'demo','expediente'=>$case['id']??null]);
preverix_page_start($environment,$operator,'extraer',null,$case?['cliente'=>$case['cliente'],'version'=>$case['numero_version'],'code'=>$case['codigo_demo']]:null);
?>
<header class="page-heading"><div><span class="eyebrow">Motor de IA · Día 4</span><h1>Extraer afirmaciones</h1><p>Convierte un texto fuente en propuestas con evidencia. Revisa antes de incorporarlas al directorio.</p></div></header>
<?php if ($error!==''): ?><p class="message error" role="alert"><?= preverix_html($error) ?></p><?php endif; ?>
<?php if ($notice!==''): ?><p class="message" role="status"><?= preverix_html($notice) ?></p><?php endif; ?>
<?php if (!$operator): ?><a class="button-secondary" href="index.php?entorno=<?= preverix_html($environment??'demo') ?>">Iniciar sesión</a><?php endif; ?>
<?php if ($operator && $case && $pdo): ?>
<div class="d4-status"><span class="badge <?= $configured?'':'pending' ?>"><?= $configured?'Extractor configurado':'Configuración pendiente' ?></span><span><?= $budget ?> / 20 envíos IA utilizados</span><a href="directorio.php?entorno=<?= preverix_html($environment) ?>">Abrir directorio</a></div>
<p>Groq es el proveedor principal; Gemini es el respaldo ante HTTP 503 de Groq o cuota de Groq confirmada. Si Groq no está configurado, se usa Gemini directamente.</p>
<?php if (!$configured): ?><p class="message">Guarde el prompt del equipo y configure <code>GROQ_API_KEY</code> y <code>GROQ_MODEL</code> como principal, o configure <code>GEMINI_API_KEY</code> y <code>GEMINI_MODEL</code> para usar Gemini directamente si Groq no está configurado. Puede evaluar un JSON con el verificador sin consumir API.</p><?php elseif (!$groqConfigured && $geminiConfigured): ?><p class="message">Groq no está configurado; se utilizará Gemini directamente.</p><?php elseif ($groqConfigured && !$geminiConfigured): ?><p class="message">Groq está configurado como principal; configure Gemini para habilitar el respaldo.</p><?php endif; ?>
<section class="panel">
<h2>1. Texto y fuente</h2>
<details class="d4-details"><summary>Registrar otra fuente</summary><form method="post" class="claim-form" action="<?= preverix_html($base) ?>"><input type="hidden" name="csrf" value="<?= preverix_html(preverix_csrf($environment.':extraer')) ?>"><input type="hidden" name="accion" value="registrar_fuente"><div class="form-grid"><label class="wide">Documento o URL<input name="documento" maxlength="2048" required></label><label>Clase de evidencia<select name="clase_evidencia"><option value="oficial_cliente">Oficial del cliente</option><?php if ($environment==='demo'): ?><option value="declaracion_profesional">Declaración profesional</option><option value="tercero">Tercero</option><?php endif; ?></select></label><label>Fecha del dato, si existe<input type="date" name="fecha_dato"></label><?php if ($environment==='demo'): ?><label>Código simulado<input name="codigo_demo" placeholder="DEMO-F-..." maxlength="80" required></label><?php endif; ?></div><button type="submit" class="button-secondary">Registrar fuente</button></form></details>
<?php if ($environment==='demo'): ?><p class="section-links">Cargar ejemplo: <?php foreach (['A','B','C'] as $key): ?><a href="<?= preverix_html($base.'&ejemplo='.$key) ?>">Texto <?= $key ?></a><?php endforeach; ?></p><?php endif; ?>
<form method="post" class="claim-form" action="<?= preverix_html($base) ?>">
<input type="hidden" name="csrf" value="<?= preverix_html(preverix_csrf($environment.':extraer')) ?>"><input type="hidden" name="operacion_id" value="<?= preverix_html($operation) ?>">
<div class="form-grid"><label class="wide">Fuente registrada<select name="fuente_id" required><option value="">Seleccione una fuente</option><?php foreach ($sources as $source): ?><option value="<?= preverix_html($source['id']) ?>" <?= $sourceId===(string)$source['id']?'selected':'' ?>><?= preverix_html(($source['codigo_demo']??'#'.$source['id']).' · '.$source['clase_evidencia'].' · Dato: '.($source['fecha_dato']??'sin fecha')) ?></option><?php endforeach; ?></select></label>
<label class="wide">Texto fuente<textarea name="texto" rows="8" maxlength="8000" required><?= preverix_html($text) ?></textarea></label>
<label class="wide">Prompt del equipo<select name="prompt_version"><option value="">Seleccione una versión</option><?php foreach ($prompts as $version): ?><option value="<?= preverix_html($version) ?>" <?= $selectedPrompt===$version?'selected':'' ?>><?= preverix_html($version) ?></option><?php endforeach; ?></select></label></div>
<button type="submit" name="accion" value="extraer" <?= !$configured?'disabled':'' ?>><?= $groqConfigured?'Extraer con Groq':'Extraer con Gemini' ?></button>
<details class="d4-details"><summary>Evaluar un JSON sin llamar a la IA</summary><p>Solo muestra qué aceptaría o descartaría el verificador. No crea propuestas ni afirmaciones.</p><label>Respuesta JSON<textarea name="respuesta_json" rows="9" spellcheck="false"><?= preverix_html($json) ?></textarea></label><button class="button-secondary" type="submit" name="accion" value="previsualizar">Evaluar JSON</button></details>
</form></section>
<details class="panel"><summary>Biblioteca de prompts del equipo</summary><p>Escriba las instrucciones del extractor. Se guardarán en una versión nueva; las anteriores se conservan.</p>
<form method="post" action="<?= preverix_html($base) ?>" class="claim-form"><input type="hidden" name="csrf" value="<?= preverix_html(preverix_csrf($environment.':extraer')) ?>"><input type="hidden" name="accion" value="guardar_prompt"><label>Instrucciones redactadas por el equipo<textarea name="prompt_equipo" rows="10" maxlength="6000" required><?= preverix_html(preverix_input($_POST,'prompt_equipo')) ?></textarea></label><button type="submit">Guardar nueva versión</button></form>
<?php if ($prompts!==[]): ?><p>Versiones disponibles: <?= preverix_html(implode(', ',$prompts)) ?></p><?php endif; ?></details>
<?php if ($preview!==null): ?><section class="panel"><h2>Vista previa del verificador</h2><p><?= count($preview['aceptadas']) ?> aceptadas · <?= count($preview['descartadas']) ?> descartadas · sin altas</p>
<?php foreach ($preview['aceptadas'] as $item): ?><article class="d4-claim"><strong><?= preverix_html($item['afirmacion']['sujeto'].' · '.$item['afirmacion']['atributo']) ?></strong><p><?= preverix_html($item['afirmacion']['valor']) ?></p><span class="badge"><?= preverix_html($item['evaluacion']['e'].' / '.$item['evaluacion']['v']) ?></span></article><?php endforeach; ?>
<?php foreach ($preview['descartadas'] as $item): ?><p class="message error"><?= preverix_html($item['regla'].' · '.$item['motivo']) ?></p><?php endforeach; ?>
<?php foreach ($preview['instrucciones_detectadas'] as $instruction): ?><blockquote><?= preverix_html($instruction) ?></blockquote><?php endforeach; ?></section><?php endif; ?>
<section class="panel"><h2>2. Ingestas y revisión</h2><?php if ($ingests===[]): ?><p>Aún no hay ingestas. Al extraer un texto, las propuestas aparecerán aquí.</p><?php endif; ?><div class="d4-history"><?php foreach ($ingests as $ingest): ?><a href="<?= preverix_html($base.'&ingesta='.$ingest['id']) ?>">#<?= preverix_html($ingest['id']) ?> · <?= preverix_html($ingest['proveedor'].' · '.$ingest['prompt_version'].' · '.$ingest['resultado']) ?></a><?php endforeach; ?></div>
<?php if ($selectedIngest): ?><h3>Ingesta #<?= preverix_html($selectedIngest['id']) ?> · <?= preverix_html($selectedIngest['fuente_codigo']??'Fuente registrada') ?></h3>
<p><?= preverix_html($selectedIngest['proveedor'].' / '.$selectedIngest['modelo'].' · '.$selectedIngest['prompt_version']) ?></p>
<?php if ($selectedIngest['proveedor']==='gemini' && ($selectedProviders[0]??null)==='groq'): ?><p class="message">Groq no completó la solicitud; se utilizó Gemini de respaldo.</p><?php endif; ?>
<p><?= (int)$selectedIngest['cantidad_afirmaciones'] ?> propuestas · <?= count($proposals) ?> aceptadas por el verificador · <?= count($discards) ?> descartadas · <?= count(array_filter($proposals,static fn($p)=>$p['afirmacion_version_id']!==null)) ?> altas incorporadas</p>
<h3>Aceptadas para revisión</h3><?php if ($proposals===[]): ?><p>No hay propuestas aceptadas en esta ingesta.</p><?php endif; ?>
<?php foreach ($proposals as $proposal):
$claim=json_decode($proposal['propuesta_json'],true);$evaluation=preverix_vr4_evidencia_vigencia($claim,preverix_d4_source($pdo,(string)$case['id'],(string)$proposal['fuente_id']),$result['texto_fuente']??$claim['texto_literal']); ?>
<article class="d4-claim"><strong><?= preverix_html($proposal['sujeto'].' · '.$proposal['atributo']) ?></strong><p><?= preverix_html($proposal['valor']) ?></p>
<?php if ($proposal['traduccion_es']!==null): ?><p>Traducción: <?= preverix_html($proposal['traduccion_es']) ?></p><?php endif; ?><blockquote><?= preverix_html($proposal['texto_literal']) ?></blockquote><p><span class="badge"><?= preverix_html($evaluation['e'].' / '.$evaluation['v']) ?></span> <?= preverix_html($proposal['decision']) ?></p>
<?php if ($proposal['decision']==='propuesto'): ?><form method="post" action="<?= preverix_html($base.'&ingesta='.$selectedIngest['id']) ?>" class="claim-form"><input type="hidden" name="csrf" value="<?= preverix_html(preverix_csrf($environment.':extraer')) ?>"><input type="hidden" name="accion" value="revisar"><input type="hidden" name="propuesta_id" value="<?= preverix_html($proposal['id']) ?>"><input type="hidden" name="ingesta_id" value="<?= preverix_html($selectedIngest['id']) ?>">
<?php if ($proposal['atributo']==='vinculo'): ?><div class="form-grid"><label>Persona literal<input name="persona_nombre" maxlength="255" value="<?= preverix_html($proposal['sujeto_tipo']==='persona'?$proposal['sujeto']:'') ?>"></label><label>Destino del vínculo<input name="destino_nombre" maxlength="255"></label><label>Tipo de destino<select name="destino_tipo"><option value="cargo">Cargo</option><option value="unidad">Unidad organizativa</option></select></label></div><?php endif; ?>
<?php if ($evaluation['e']==='E5'): ?><?php if ($proposal['atributo']==='titulo' && $proposal['sujeto_tipo']==='cargo'): ?><label>Cargo o unidad literal al que se refiere la sugerencia<input name="sujeto_documentado" maxlength="255" value="<?= preverix_html($proposal['sujeto']) ?>"></label><?php endif; ?><label>UUID de versiones de base<input name="bases" required></label><label>Razonamiento revisado<textarea name="razonamiento" required rows="2"></textarea></label><?php endif; ?>
<label>Motivo de la decisión<input name="motivo" maxlength="500" required></label><label class="check"><input type="checkbox" name="actualidad" value="1"> Revisé que el fragmento respalda actualidad a la fecha del dato</label><div class="section-links"><button name="decision" value="aprobado" type="submit">Aceptar e incorporar</button><button class="button-secondary" name="decision" value="rechazado" type="submit" formnovalidate>Rechazar</button></div></form><?php endif; ?></article><?php endforeach; ?>
<h3>Descartadas</h3><?php if ($discards===[]): ?><p>Sin descartes en esta ingesta.</p><?php endif; ?><?php foreach ($discards as $discard): ?><p class="message error"><?= preverix_html($discard['regla'].' · '.$discard['motivo']) ?></p><?php endforeach; ?>
<h3>Instrucciones detectadas</h3><?php if (empty($result['instrucciones_detectadas'])): ?><p>No se reportaron instrucciones incrustadas.</p><?php endif; ?><?php foreach ($result['instrucciones_detectadas']??[] as $instruction): ?><blockquote><?= preverix_html($instruction) ?></blockquote><?php endforeach; ?>
<?php endif; ?></section>
<?php endif; preverix_page_end(); ?>
