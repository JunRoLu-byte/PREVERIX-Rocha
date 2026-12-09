<?php
declare(strict_types=1);
@ini_set('display_errors', '0');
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
            $reused=preverix_d4_query($pdo,'SELECT 1 FROM operacion_ia WHERE id=?',[$operation])->fetchColumn()===false;
            $query=['entorno'=>$environment,'expediente'=>$case['id'],'ingesta'=>$id];
            if ($reused) {$query['reutilizada']='1';}
            header('Location: extraer.php?'.http_build_query($query),true,303);exit;
        } elseif ($action==='revisar') {
            $notice=preverix_d4_review($pdo,$environment,(string)$case['id'],$_POST,$operator);
        } elseif ($action==='previsualizar') {
            $source=preverix_d4_source($pdo,(string)$case['id'],preverix_detail_id($sourceId,'fuente'));
            $validText=preverix_claim_text($_POST,'texto',8000,true);
            $known=preverix_d4_known_hashes($pdo,(string)$source['id']);
            $preview=preverix_verificar($json,$validText,$source,$known);
            $notice='Vista previa sin llamadas IA ni escrituras de afirmaciones.';
        } else {throw new InvalidArgumentException('Acción desconocida.');}
    } elseif ($environment==='demo' && isset($_GET['ejemplo']) && is_string($_GET['ejemplo']) && in_array($_GET['ejemplo'],['A','B','C'],true)) {
        $key=$_GET['ejemplo'];$examplePath=dirname(__DIR__).'/tests/fuentes/texto_'.$key.'.txt';$text=is_file($examplePath)?trim((string)@file_get_contents($examplePath)):'';
        foreach ($sources as $source) {if ($source['codigo_demo']==='DEMO-F-'.$key) {$sourceId=(string)$source['id'];}}
    }
    $ingests=preverix_d4_query($pdo,'SELECT id,prompt_version,proveedor,modelo,resultado,cantidad_afirmaciones,fecha_ingesta FROM ingesta WHERE expediente_id=? ORDER BY id DESC LIMIT 20',[$case['id']])->fetchAll();
    if (($_GET['reutilizada']??'')==='1' && $notice==='') {$notice='Ya existía una ingesta aceptada con la misma fuente, texto y prompt; se muestra sin consumir un nuevo envío IA.';}
    $ingestId=preverix_input($_GET,'ingesta')?:preverix_input($_POST,'ingesta_id');
    if ($ingestId!=='' && ctype_digit($ingestId)) {
        $selectedIngest=preverix_d4_query($pdo,'SELECT i.*,f.codigo_demo AS fuente_codigo,o.resultado_json FROM ingesta i JOIN fuente f ON f.id=i.fuente_id JOIN operacion_ia o ON o.id=i.operacion_id WHERE i.id=? AND i.expediente_id=?',[$ingestId,$case['id']])->fetch();
        if (!$selectedIngest) {throw new InvalidArgumentException('Ingesta no encontrada en el expediente.');}
        $selectedProviders=preverix_d4_query($pdo,'SELECT proveedor FROM intento_ia WHERE operacion_id=? ORDER BY numero_intento',[$selectedIngest['operacion_id']])->fetchAll(PDO::FETCH_COLUMN);
        $result=json_decode((string)$selectedIngest['resultado_json'],true)??[];
        $proposals=preverix_d4_query($pdo,'SELECT p.*,r.decision FROM propuesta p JOIN revision r ON r.id=(SELECT MAX(id) FROM revision WHERE propuesta_id=p.id) WHERE p.ingesta_id=? AND p.expediente_id=? ORDER BY p.id',[$ingestId,$case['id']])->fetchAll();
        $discards=preverix_d4_query($pdo,'SELECT regla,motivo,payload_enmascarado FROM descarte WHERE ingesta_id=? AND expediente_id=? ORDER BY id',[$ingestId,$case['id']])->fetchAll();
    }
    $budget=(int)preverix_d4_query($pdo,'SELECT intentos_consumidos FROM presupuesto_ia WHERE expediente_id=?',[$case['id']])->fetchColumn();
} catch (DomainException $e) {http_response_code(403);$error=$e->getMessage();}
catch (InvalidArgumentException $e) {http_response_code(422);$error=$e->getMessage();}
catch (PreverixLlmException $e) {http_response_code(502);$error=$e->getMessage();}
catch (Throwable $e) {http_response_code(503);$error='No fue posible completar la operación. Compruebe MySQL, la migración D4 y los permisos configurados.';error_log('PREVERIX D4: '.get_class($e));}
$prompts=array_map('basename',glob(dirname(__DIR__).'/prompts/extractor_v*.md')?:[]);natsort($prompts);$prompts=array_values($prompts);
if ($selectedPrompt==='' && $prompts!==[]) {$selectedPrompt=$prompts[count($prompts)-1];}
try {$settings=preverix_llm_settings();} catch (Throwable $e) {$settings=[];}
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
<label class="wide">Prompt del equipo (límite conjunto con texto fuente: 8000 caracteres)<select name="prompt_version"><option value="">Seleccione una versión</option><?php foreach ($prompts as $version):
$promptChars=mb_strlen((string)@file_get_contents(dirname(__DIR__).'/prompts/'.$version),'UTF-8');
$promptNote=$promptChars>8000?" · {$promptChars} car. (supera 8000)":" · {$promptChars} car. (margen ".(8000-$promptChars)." car.)";
?><option value="<?= preverix_html($version) ?>" <?= $selectedPrompt===$version?'selected':'' ?>><?= preverix_html($version.$promptNote) ?></option><?php endforeach; ?></select></label></div>
<label class="check"><input type="checkbox" name="forzar_reextraccion" value="1"> Forzar nueva extracción IA aunque ya exista una ingesta idéntica</label>
<button type="submit" name="accion" value="extraer" <?= !$configured?'disabled':'' ?>><?= $groqConfigured?'Extraer con Groq':'Extraer con Gemini' ?></button>
<details class="d4-details"><summary>Evaluar un JSON sin llamar a la IA</summary><p>Solo muestra qué aceptaría o descartaría el verificador. No crea propuestas ni afirmaciones.</p><label>Respuesta JSON<textarea name="respuesta_json" rows="9" spellcheck="false"><?= preverix_html($json) ?></textarea></label><button class="button-secondary" type="submit" name="accion" value="previsualizar">Evaluar JSON</button></details>
</form></section>
<?php if ($preview!==null):
$previewSubjects=preverix_d4_group_by_subject($preview['aceptadas'],true); ?>
<section class="panel"><h2>Vista previa del verificador</h2><p><?= count($preview['aceptadas']) ?> aceptadas · <?= count($preview['descartadas']) ?> descartadas · sin altas</p>
<?php foreach ($previewSubjects as $pSub): ?>
<article class="d4-claim d4-subject-card">
<div class="d4-subject-header"><strong><?= preverix_html($pSub['sujeto']) ?></strong><span class="badge"><?= preverix_html($pSub['sujeto_tipo']) ?></span><span class="d4-subject-meta"><?= $pSub['total'] ?> <?= $pSub['total']===1?'propuesta':'propuestas' ?></span></div>
<?php foreach ($pSub['atributos'] as $pAttr):
    $pFirstLit=preverix_vr_normalizar((string)$pAttr['items'][0]['afirmacion']['texto_literal']);
    $pSharedLit=true;
    foreach ($pAttr['items'] as $pi) {if (preverix_vr_normalizar((string)$pi['afirmacion']['texto_literal'])!==$pFirstLit) {$pSharedLit=false;break;}} ?>
<div class="d4-attr-section">
<?php if (count($pAttr['items'])>1): ?><div class="d4-attr-heading"><span class="d4-attr-tag"><?= preverix_html($pAttr['atributo']) ?></span><span class="d4-subject-meta"><?= count($pAttr['items']) ?> elementos</span></div><?php endif; ?>
<ul class="d4-group-list">
<?php foreach ($pAttr['items'] as $item): ?>
<li><div class="d4-group-item"><?php if (count($pAttr['items'])===1): ?><span class="d4-attr-tag"><?= preverix_html($item['afirmacion']['atributo']) ?></span><?php endif; ?><span class="d4-item-value"><?= preverix_html($item['afirmacion']['valor']) ?></span><span class="badge"><?= preverix_html($item['evaluacion']['e'].' / '.$item['evaluacion']['v']) ?></span></div><?php if (!$pSharedLit): ?><blockquote><?= preverix_html($item['afirmacion']['texto_literal']) ?></blockquote><?php endif; ?></li>
<?php endforeach; ?>
</ul>
<?php if ($pSharedLit): ?><blockquote><?= preverix_html($pAttr['items'][0]['afirmacion']['texto_literal']) ?></blockquote><?php endif; ?>
</div>
<?php endforeach; ?>
</article>
<?php endforeach; ?>
<?php foreach ($preview['descartadas'] as $item): $dSummary=preverix_d4_discard_summary($item['afirmacion']??[]); ?>
<div class="message error d4-discard">
<span class="badge d4-discard-badge"><?= preverix_html($item['regla']) ?></span>
<?php if ($dSummary['etiqueta']!=='' || $dSummary['valor']!==null): ?>
<?php if ($dSummary['etiqueta']!==''): ?><strong><?= preverix_html($dSummary['etiqueta']) ?><?= $dSummary['valor']!==null?':':'' ?></strong><?php endif; ?>
<?php if ($dSummary['valor']!==null): ?> <span>«<?= preverix_html($dSummary['valor']) ?>»</span><?php endif; ?>
<?php else: ?><strong>Respuesta descartada</strong><?php endif; ?>
<div class="d4-discard-reason">Motivo: <?= preverix_html($item['motivo']) ?></div>
<?php if ($dSummary['fragmento']!==null): ?><div class="d4-discard-literal">Fragmento: <?= preverix_html($dSummary['fragmento']) ?></div><?php endif; ?>
</div>
<?php endforeach; ?>
<?php foreach ($preview['instrucciones_detectadas'] as $instruction): ?><blockquote><?= preverix_html($instruction) ?></blockquote><?php endforeach; ?></section><?php endif; ?>
<section class="panel"><h2>2. Ingestas y revisión</h2><?php if ($ingests===[]): ?><p>Aún no hay ingestas. Al extraer un texto, las propuestas aparecerán aquí.</p><?php endif; ?><div class="d4-history"><?php foreach ($ingests as $ingest): ?><a href="<?= preverix_html($base.'&ingesta='.$ingest['id']) ?>">#<?= preverix_html($ingest['id']) ?> · <?= preverix_html($ingest['proveedor'].' · '.$ingest['prompt_version'].' · '.$ingest['resultado']) ?></a><?php endforeach; ?></div>
<?php if ($selectedIngest): ?><h3>Ingesta #<?= preverix_html($selectedIngest['id']) ?> · <?= preverix_html($selectedIngest['fuente_codigo']??'Fuente registrada') ?></h3>
<p><?= preverix_html($selectedIngest['proveedor'].' / '.$selectedIngest['modelo'].' · '.$selectedIngest['prompt_version']) ?></p>
<?php if ($selectedIngest['proveedor']==='gemini' && ($selectedProviders[0]??null)==='groq'): ?><p class="message">Groq no completó la solicitud; se utilizó Gemini de respaldo.</p><?php endif; ?>
<p><?= (int)$selectedIngest['cantidad_afirmaciones'] ?> propuestas · <?= count($proposals) ?> aceptadas por el verificador · <?= count($discards) ?> descartadas · <?= count(array_filter($proposals,static fn($p)=>$p['afirmacion_version_id']!==null)) ?> altas incorporadas</p>
<h3>Aceptadas para revisión</h3><?php if ($proposals===[]): ?><p>No hay propuestas aceptadas en esta ingesta.</p><?php endif; ?>
<?php
$sourceCache=[];
foreach ($sources as $srcRow) {$sourceCache[(string)$srcRow['id']]=$srcRow;}
$totalPending=0;
foreach ($proposals as &$proposalRef) {
    $fid=(string)$proposalRef['fuente_id'];
    if (!isset($sourceCache[$fid])) {try {$sourceCache[$fid]=preverix_d4_source($pdo,(string)$case['id'],$fid);} catch (Throwable $e) {$sourceCache[$fid]=['id'=>$fid,'clase_evidencia'=>'tercero','fecha_dato'=>null];}}
    $claimDecoded=json_decode($proposalRef['propuesta_json'],true);
    $proposalRef['evaluacion']=preverix_vr4_evidencia_vigencia($claimDecoded,$sourceCache[$fid],$result['texto_fuente']??$claimDecoded['texto_literal']);
    if ($proposalRef['decision']==='propuesto') {$totalPending++;}
}
unset($proposalRef);
$subjectGroups=preverix_d4_group_by_subject($proposals,false);
if ($totalPending>0): ?>
<form method="post" action="<?= preverix_html($base.'&ingesta='.$selectedIngest['id']) ?>" class="claim-form d4-checklist-form" data-extraction-checklist>
<input type="hidden" name="csrf" value="<?= preverix_html(preverix_csrf($environment.':extraer')) ?>"><input type="hidden" name="accion" value="revisar"><input type="hidden" name="ingesta_id" value="<?= preverix_html($selectedIngest['id']) ?>">
<div class="d4-checklist-toolbar">
<label class="check"><input type="checkbox" data-checklist-toggle-all checked><strong>Seleccionar todas las propuestas pendientes</strong></label>
<span class="badge" data-checklist-count><?= $totalPending ?> de <?= $totalPending ?> seleccionadas</span>
</div>
<?php endif; ?>
<?php foreach ($subjectGroups as $sGroup): ?>
<article class="d4-claim d4-subject-card" data-subject-group>
<div class="d4-subject-header">
<?php if ($sGroup['pendientes']>0): ?>
<label class="check d4-subject-toggle"><input type="checkbox" data-checklist-subject checked><strong><?= preverix_html($sGroup['sujeto']) ?></strong></label>
<?php else: ?>
<strong><?= preverix_html($sGroup['sujeto']) ?></strong>
<?php endif; ?>
<span class="badge"><?= preverix_html($sGroup['sujeto_tipo']) ?></span>
<span class="d4-subject-meta"><?= $sGroup['total'] ?> <?= $sGroup['total']===1?'propuesta':'propuestas' ?></span>
</div>
<?php foreach ($sGroup['atributos'] as $attrBlock):
    $firstLiteral=preverix_vr_normalizar((string)$attrBlock['items'][0]['texto_literal']);
    $sharedLiteral=true;
    foreach ($attrBlock['items'] as $aItem) {if (preverix_vr_normalizar((string)$aItem['texto_literal'])!==$firstLiteral) {$sharedLiteral=false;break;}}
    $multiAttr=count($attrBlock['items'])>1; ?>
<div class="d4-attr-section">
<?php if ($multiAttr): ?><div class="d4-attr-heading"><span class="d4-attr-tag"><?= preverix_html($attrBlock['atributo']) ?></span><span class="d4-subject-meta"><?= count($attrBlock['items']) ?> elementos</span></div><?php endif; ?>
<ul class="d4-group-list">
<?php foreach ($attrBlock['items'] as $pItem):
    $pid=(string)$pItem['id'];$pEval=$pItem['evaluacion'];$isPending=$pItem['decision']==='propuesto'; ?>
<li>
<?php if ($isPending): ?>
<label class="check d4-group-item"><input type="checkbox" name="propuesta_ids[]" value="<?= preverix_html($pid) ?>" checked><?php if (!$multiAttr): ?><span class="d4-attr-tag"><?= preverix_html($pItem['atributo']) ?></span><?php endif; ?><span class="d4-item-value"><?= preverix_html($pItem['valor']) ?></span><span class="badge"><?= preverix_html($pEval['e'].' / '.$pEval['v']) ?></span><span class="d4-decision-state">propuesto</span></label>
<?php else: ?>
<div class="d4-group-item"><?php if (!$multiAttr): ?><span class="d4-attr-tag"><?= preverix_html($pItem['atributo']) ?></span><?php endif; ?><span class="d4-item-value"><?= preverix_html($pItem['valor']) ?></span><span class="badge"><?= preverix_html($pEval['e'].' / '.$pEval['v']) ?></span><span class="badge <?= $pItem['decision']==='aprobado'?'active':'' ?>"><?= preverix_html($pItem['decision']) ?></span></div>
<?php endif; ?>
<?php if ($pItem['traduccion_es']!==null): ?><p class="d4-item-note">Traducción: <?= preverix_html($pItem['traduccion_es']) ?></p><?php endif; ?>
<?php if (!$sharedLiteral): ?><blockquote><?= preverix_html($pItem['texto_literal']) ?></blockquote><?php endif; ?>
<?php if ($isPending && ($pItem['atributo']==='vinculo' || $pEval['e']==='E5')): ?>
<div class="d4-item-extra" data-proposal-extra="<?= preverix_html($pid) ?>">
<?php if ($pItem['atributo']==='vinculo'):
    $defaultTarget=$pItem['sujeto_tipo']==='persona'?(string)$pItem['valor']:'';
    $isUnitGuess=preg_match('/\b(?:gerencia|superintendencia|jefatura|área|area|unidad|departamento|dirección|direccion)\b/iu',$defaultTarget)===1; ?>
<div class="form-grid"><label>Persona literal<input name="persona_nombre[<?= preverix_html($pid) ?>]" maxlength="255" value="<?= preverix_html($pItem['sujeto_tipo']==='persona'?$pItem['sujeto']:'') ?>"></label><label>Destino del vínculo<input name="destino_nombre[<?= preverix_html($pid) ?>]" maxlength="255" value="<?= preverix_html($defaultTarget) ?>"></label><label>Tipo de destino<select name="destino_tipo[<?= preverix_html($pid) ?>]"><option value="cargo" <?= !$isUnitGuess?'selected':'' ?>>Cargo</option><option value="unidad" <?= $isUnitGuess?'selected':'' ?>>Unidad organizativa</option></select></label></div>
<?php endif; ?>
<?php if ($pEval['e']==='E5'): ?>
<?php if ($pItem['atributo']==='titulo' && $pItem['sujeto_tipo']==='cargo'): ?><label>Cargo o unidad literal al que se refiere la sugerencia<input name="sujeto_documentado[<?= preverix_html($pid) ?>]" maxlength="255" value="<?= preverix_html($pItem['sujeto']) ?>"></label><?php endif; ?>
<label>UUID de versiones de base<input name="bases[<?= preverix_html($pid) ?>]" required></label><label>Razonamiento revisado<textarea name="razonamiento[<?= preverix_html($pid) ?>]" required rows="2"></textarea></label>
<?php endif; ?>
</div>
<?php endif; ?>
</li>
<?php endforeach; ?>
</ul>
<?php if ($sharedLiteral): ?><blockquote><?= preverix_html($attrBlock['items'][0]['texto_literal']) ?></blockquote><?php endif; ?>
</div>
<?php endforeach; ?>
</article>
<?php endforeach; ?>
<?php if ($totalPending>0): ?>
<div class="d4-review-footer">
<label>Motivo de la decisión<input name="motivo" maxlength="500" required></label>
<label class="check"><input type="checkbox" name="actualidad" value="1"> Revisé que el fragmento respalda actualidad a la fecha del dato</label>
<div class="section-links"><button name="decision" value="aprobado" type="submit" data-checklist-action>Aceptar e incorporar</button><button class="button-secondary" name="decision" value="rechazado" type="submit" formnovalidate data-checklist-action>Rechazar seleccionadas</button></div>
</div>
</form>
<?php endif; ?>
<h3>Descartadas</h3><?php if ($discards===[]): ?><p>Sin descartes en esta ingesta.</p><?php endif; ?>
<?php foreach ($discards as $discard): $dSummary=preverix_d4_discard_summary($discard['payload_enmascarado']??''); ?>
<div class="message error d4-discard">
<span class="badge d4-discard-badge"><?= preverix_html($discard['regla']) ?></span>
<?php if ($dSummary['etiqueta']!=='' || $dSummary['valor']!==null): ?>
<?php if ($dSummary['etiqueta']!==''): ?><strong><?= preverix_html($dSummary['etiqueta']) ?><?= $dSummary['valor']!==null?':':'' ?></strong><?php endif; ?>
<?php if ($dSummary['valor']!==null): ?> <span>«<?= preverix_html($dSummary['valor']) ?>»</span><?php endif; ?>
<?php else: ?><strong>Respuesta descartada</strong><?php endif; ?>
<div class="d4-discard-reason">Motivo: <?= preverix_html($discard['motivo']) ?></div>
<?php if ($dSummary['fragmento']!==null): ?><div class="d4-discard-literal">Fragmento: <?= preverix_html($dSummary['fragmento']) ?></div><?php endif; ?>
</div>
<?php endforeach; ?>
<h3>Instrucciones detectadas</h3><?php if (empty($result['instrucciones_detectadas'])): ?><p>No se reportaron instrucciones incrustadas.</p><?php endif; ?><?php foreach ($result['instrucciones_detectadas']??[] as $instruction): ?><blockquote><?= preverix_html($instruction) ?></blockquote><?php endforeach; ?>
<?php endif; ?></section>
<?php endif; preverix_page_end(); ?>
