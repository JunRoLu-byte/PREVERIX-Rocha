<?php

declare(strict_types=1);
require_once __DIR__ . '/afirmacion-data.php';

$environment = null;
$operator = null;
$case = null;
$subjects = $sources = $errors = [];
$form = [];
$offline = false;
$ready = false;
$filters = preverix_directory_filters([]);
$isPost = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
if ($isPost) { $form = $_POST; }
try {
    $environment = preverix_environment($_GET['entorno'] ?? 'demo');
    if (!preverix_start_session()) { throw new DomainException('Abra PREVERIX por HTTPS o desde el servidor local.'); }
    $config = preverix_operator_config();
    $operator = $_SESSION['operador'] ?? null;
    if ($config === [] || $operator !== $config['user']) {
        $operator = null;
        throw new DomainException('Inicie sesión como operador desde P1 para registrar o corregir afirmaciones.');
    }
    $filters = preverix_directory_filters($_GET);
    $pdo = preverix_db_connect($environment);
    $case = preverix_directory_context($pdo, $environment, $_GET['expediente'] ?? null);
    if (!$case) { throw new OutOfBoundsException('No hay expediente activo. Cree su ficha en P1.'); }
    $subjects = preverix_claim_subjects($pdo, (string) $case['id']);
    $sources = preverix_claim_sources($pdo, (string) $case['id']);
    $ready = true;
    if ($isPost) {
        $form = $_POST;
        if (!hash_equals(preverix_csrf($environment . ':afirmacion'), preverix_input($_POST, 'csrf'))) {
            throw new DomainException('La solicitud expiró o el token CSRF es inválido. Revise los valores y vuelva a guardar.');
        }
        $saved = preverix_claim_save($pdo, $environment, $_POST, $operator);
        [$type, $subjectId] = explode(':', preverix_input($_POST, 'sujeto'), 2);
        $_SESSION['afirmacion_guardada'] = ['id' => $saved['id'], 'version' => $saved['version'],
            'mensaje' => 'Guardado: versión ' . $saved['numero'] . ($saved['repetida'] ? ' recuperada (operación ya registrada).' : ' registrada.')];
        $url = 'detalle.php?' . http_build_query(['entorno' => $environment, 'expediente' => $case['id'],
            'tipo' => $type, 'id' => $subjectId, 'afirmacion' => $saved['id'], 'version' => $saved['version']] + $filters, '', '&', PHP_QUERY_RFC3986);
        header('Location: ' . $url . '#version-' . rawurlencode($saved['version']), true, 303);
        exit;
    }
    $form = ['expediente_id' => (string) $case['id'], 'afirmacion_id' => '', 'version_esperada' => '',
        'operacion_id' => preverix_case_new_operation(), 'autor' => $operator, 'naturaleza' => 'afirmacion', 'clases' => []];
    foreach ($sources as $id => $source) {
        $form['clases'][$id] = match ($source['tipo']) {
            'oficial_cliente', 'prueba_demo' => 'oficial', 'testimonio' => 'testimonio', default => 'externa',
        };
    }
    if (isset($_GET['tipo']) || isset($_GET['id'])) {
        $request = preverix_detail_request($_GET);
        $key = $request['tipo'] . ':' . $request['id'];
        if (!isset($subjects[$key])) { throw new OutOfBoundsException('El sujeto no pertenece al expediente activo.'); }
        $form['sujeto'] = $key;
    }
    if (isset($_GET['afirmacion'])) {
        $claimId = preverix_detail_id($_GET['afirmacion'], 'afirmación');
        $query = $pdo->prepare('SELECT a.*, v.id AS version_id, v.valor, v.fragmento, v.fuente_principal_id,
            v.fecha_efectiva_atributo, v.fecha_fin_atributo FROM afirmacion a
            JOIN afirmacion_version v ON v.id = a.version_activa_id AND v.afirmacion_id = a.id
            WHERE a.id = ? AND a.expediente_id = ?');
        $query->execute([$claimId, $case['id']]);
        $claim = $query->fetch();
        if (!$claim) { throw new OutOfBoundsException('La afirmación activa no existe en este expediente.'); }
        foreach (array_keys(PREVERIX_SUBJECTS) as $type) {
            if ($claim[$type . '_id'] !== null) { $key = $type . ':' . $claim[$type . '_id']; }
        }
        if (!isset($subjects[$key]) || (isset($form['sujeto']) && $form['sujeto'] !== $key)) {
            throw new OutOfBoundsException('La afirmación no pertenece al sujeto seleccionado.');
        }
        foreach (['atributo', 'naturaleza', 'valor', 'fragmento', 'fuente_principal_id', 'fecha_efectiva_atributo', 'fecha_fin_atributo'] as $field) {
            $form[$field] = (string) $claim[$field];
        }
        $form['sujeto'] = $key;
        $form['afirmacion_id'] = $claimId;
        $form['version_esperada'] = $claim['version_id'];
        $query = $pdo->prepare('SELECT fuente_id, revisada_independencia FROM afirmacion_fuente WHERE afirmacion_version_id = ? AND rol <> \'principal\'');
        $query->execute([$claim['version_id']]);
        $form['adicionales'] = array_map('strval', array_column($query->fetchAll(), 'fuente_id'));
        $query = $pdo->prepare('SELECT conflictos FROM evaluacion WHERE afirmacion_version_id = ? AND evaluacion_tipo = \'inicial\'');
        $query->execute([$claim['version_id']]);
        $trace = json_decode((string) $query->fetchColumn(), true);
        if (is_array($trace) && ($trace['p4'] ?? null) === 1) {
            foreach (['conflicto', 'razonamiento', 'independencia_motivo', 'clases'] as $field) { $form[$field] = $trace[$field]; }
            foreach (['actualidad', 'cese', 'insuficiente', 'independencia'] as $field) { $form[$field] = $trace[$field] ? '1' : ''; }
            $form['bases'] = implode("\n", $trace['bases']);
        } else {
            // Old seed classifications are not silently reused as a new evaluation.
            $errors[] = 'Revise el tipo de cada respaldo, las fechas y las confirmaciones de actualidad/cese. La nueva evaluación se calcula con sus selecciones.';
            $form['cese'] = $form['fecha_fin_atributo'] !== '' ? '1' : '';
        }
    }
} catch (DomainException $exception) {
    http_response_code(403);
    $errors[] = $exception->getMessage();
} catch (PreverixClaimConflict $exception) {
    http_response_code(409);
    $errors[] = $exception->getMessage();
} catch (InvalidArgumentException $exception) {
    http_response_code(422);
    $errors[] = $exception->getMessage();
} catch (OutOfBoundsException $exception) {
    http_response_code(404);
    $errors[] = $exception->getMessage();
} catch (PDOException $exception) {
    http_response_code(503);
    $errors[] = (int) ($exception->errorInfo[1] ?? 0) === 1142
        ? 'La cuenta MySQL no tiene los permisos de P4. El administrador debe aplicar database/p4-permisos.sql. La operación se revirtió; sus valores se conservan.'
        : 'MySQL rechazó una restricción o no pudo completar la operación. Se revirtieron las escrituras; sus valores se conservan. Revise las referencias y vuelva a intentar con la misma operación.';
} catch (RuntimeException $exception) {
    http_response_code(503);
    if ($isPost) { $form = $_POST; }
    if ($isPost && !$ready && $operator !== null) {
        $offline = $ready = true;
        $case = ['id' => preverix_input($form, 'expediente_id'), 'cliente' => 'Expediente sin conexión · valores conservados'];
    }
    $errors[] = 'No se pudo completar el guardado o la consulta en MySQL. No se confirmó ningún cambio parcial. Revise la conexión y los permisos de P4; reenvíe la misma operación para recuperar un guardado ya confirmado.';
}
$value = static fn(string $key): string => preverix_input($form, $key);
$back = $environment === null ? null : preverix_detail_back_url($environment, $case, $filters);
$caseSummary = $case === null ? null : [
    'cliente' => $case['cliente'] ?? 'Expediente activo',
    'ruta' => PREVERIX_CASE_ROUTE,
    'version' => $case['numero_version'] ?? '',
    'code' => $case['codigo_demo'] ?? null,
];
$shellClaimUrl = null;
$shellDetailUrl = null;
if ($environment !== null && $case !== null) {
    $claimParams = ['entorno' => $environment, 'expediente' => $case['id']] + $filters;
    if ($value('sujeto') !== '') {
        [$subjectType, $subjectId] = explode(':', $value('sujeto'), 2);
        $shellDetailUrl = 'detalle.php?' . http_build_query([
            'entorno' => $environment, 'expediente' => $case['id'], 'tipo' => $subjectType, 'id' => $subjectId,
        ] + $filters, '', '&', PHP_QUERY_RFC3986);
        $claimParams['tipo'] = $subjectType;
        $claimParams['id'] = $subjectId;
    }
    if ($value('afirmacion_id') !== '') {
        $claimParams['afirmacion'] = $value('afirmacion_id');
    }
    $shellClaimUrl = 'afirmacion.php?' . http_build_query($claimParams, '', '&', PHP_QUERY_RFC3986);
}
preverix_page_start($environment, $operator, 'afirmacion', $back, $caseSummary, $shellDetailUrl, $shellClaimUrl);
?>
<h1><?= $value('afirmacion_id') !== '' ? 'Corregir afirmación' : 'Registrar afirmación' ?></h1>
<?php foreach ($errors as $error): ?><p class="message error" role="alert"><?= preverix_html($error) ?></p><?php endforeach; ?>
<?php if ($operator === null && $environment !== null): ?><p><a href="<?= preverix_html(preverix_case_url($environment)) ?>">Abrir acceso del operador</a></p><?php endif; ?>
<?php if ($ready): ?>
<p><?= preverix_html($case['cliente']) ?> · <?= preverix_html($operator) ?></p>
<p class="message">El alta manual queda aprobada. Una corrección crea una sucesora propuesta; la anterior conserva todos sus datos y evidencias en P3. E y V se calculan al guardar.</p>
<form method="post" class="panel claim-form">
    <input type="hidden" name="csrf" value="<?= preverix_html(preverix_csrf($environment . ':afirmacion')) ?>">
    <?php foreach (['expediente_id', 'afirmacion_id', 'version_esperada', 'operacion_id'] as $key): ?>
        <input type="hidden" name="<?= $key ?>" value="<?= preverix_html($value($key)) ?>">
    <?php endforeach; ?>
    <?php if ($value('version_esperada') !== ''): ?><p>Versión esperada: <?= preverix_html($value('version_esperada')) ?></p><?php endif; ?>
    <div class="form-grid">
        <label class="wide">Sujeto único
            <select name="sujeto" required>
                <option value="">Seleccione un sujeto</option>
                <?php if ($offline): ?><option selected value="<?= preverix_html($value('sujeto')) ?>"><?= preverix_html('Referencia conservada: ' . $value('sujeto')) ?></option><?php endif; ?>
                <?php foreach ($subjects as $key => $subject): ?>
                <option value="<?= preverix_html($key) ?>" <?= $value('sujeto') === $key ? 'selected' : '' ?>><?= preverix_html(PREVERIX_SUBJECTS[$subject['tipo']] . ' · ' . $subject['etiqueta'] . ($subject['codigo_demo'] ? ' · Simulado · ' . $subject['codigo_demo'] : '')) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Atributo<input name="atributo" maxlength="150" required value="<?= preverix_html($value('atributo')) ?>" <?= $value('afirmacion_id') !== '' ? 'readonly' : '' ?>></label>
        <label>Naturaleza<select name="naturaleza" required>
            <?php foreach (['afirmacion' => 'Afirmación factual', 'hipotesis' => 'Hipótesis · E5', 'recomendacion' => 'Recomendación · E5'] as $key => $label): ?>
            <option value="<?= $key ?>" <?= $value('naturaleza') === $key ? 'selected' : '' ?>><?= $label ?></option>
            <?php endforeach; ?>
        </select></label>
        <label class="wide">Valor<textarea name="valor" rows="3" required><?= preverix_html($value('valor')) ?></textarea></label>
        <label class="wide">Fragmento o respaldo identificable<textarea name="fragmento" rows="4" required><?= preverix_html($value('fragmento')) ?></textarea></label>
        <label>Autor<input name="autor" maxlength="150" required value="<?= preverix_html($value('autor')) ?>"></label>
        <label>Motivo<input name="motivo" maxlength="500" required value="<?= preverix_html($value('motivo')) ?>"></label>
    </div>
    <h2>Fuentes registradas</h2>
    <label>Fuente principal obligatoria<select name="fuente_principal_id" required>
        <option value="">Seleccione una fuente registrada</option>
        <?php if ($offline): ?><option selected value="<?= preverix_html($value('fuente_principal_id')) ?>"><?= preverix_html('Referencia conservada: ' . $value('fuente_principal_id')) ?></option><?php endif; ?>
        <?php foreach ($sources as $id => $source): ?><option value="<?= preverix_html($id) ?>" <?= $value('fuente_principal_id') === (string) $id ? 'selected' : '' ?>><?= preverix_html('#' . $id . ' · ' . ($source['codigo_demo'] ? 'Simulado · ' . $source['codigo_demo'] : 'Oficial real') . ' · ' . $source['url_o_documento']) ?></option><?php endforeach; ?>
    </select></label>
    <?php if ($offline): ?>
        <?php foreach (is_array($form['adicionales'] ?? null) ? $form['adicionales'] : [] as $id): if (!is_string($id)) { continue; } ?>
            <input type="hidden" name="adicionales[]" value="<?= preverix_html($id) ?>">
        <?php endforeach; ?>
        <?php foreach (is_array($form['clases'] ?? null) ? $form['clases'] : [] as $id => $class): if (!is_string($class) || !ctype_digit((string) $id)) { continue; } ?>
            <input type="hidden" name="clases[<?= preverix_html($id) ?>]" value="<?= preverix_html($class) ?>">
        <?php endforeach; ?>
    <?php endif; ?>
    <p>Las afirmaciones simuladas requieren exclusivamente fuentes simuladas. El supuesto «oficial» de prueba_demo solo clasifica el ejercicio DEMO.</p>
    <?php foreach ($sources as $id => $source): ?>
    <fieldset class="source-choice">
        <legend>Fuente #<?= preverix_html($id) ?> · <?= preverix_html($source['tipo']) ?></legend>
        <?php preverix_demo_label($source['codigo_demo']); ?>
        <p><?= preverix_html($source['url_o_documento']) ?><br>Dato: <?= preverix_html($source['fecha_dato'] ?? 'Desconocido') ?> · Consulta: <?= preverix_html($source['fecha_consulta']) ?></p>
        <label class="check"><input type="checkbox" name="adicionales[]" value="<?= preverix_html($id) ?>" <?= in_array((string) $id, is_array($form['adicionales'] ?? null) ? $form['adicionales'] : [], true) ? 'checked' : '' ?>> Incluir como adicional (no marque la principal)</label>
        <label>Tipo de respaldo #<?= preverix_html($id) ?><select name="clases[<?= preverix_html($id) ?>]">
            <?php foreach (PREVERIX_SOURCE_CLASSES as $key => $label): ?><option value="<?= $key ?>" <?= (is_array($form['clases'] ?? null) ? ($form['clases'][$id] ?? '') : '') === $key ? 'selected' : '' ?>><?= preverix_html($label) ?></option><?php endforeach; ?>
        </select></label>
    </fieldset>
    <?php endforeach; ?>
    <h2>Evaluación con causa</h2>
    <div class="form-grid">
        <label>Fecha efectiva del atributo<input type="date" name="fecha_efectiva_atributo" value="<?= preverix_html($value('fecha_efectiva_atributo')) ?>"></label>
        <label>Fecha de fin documentado<input type="date" name="fecha_fin_atributo" value="<?= preverix_html($value('fecha_fin_atributo')) ?>"></label>
        <?php foreach (['actualidad' => 'El fragmento respalda expresamente actualidad a la fecha indicada', 'cese' => 'El fragmento documenta el fin del atributo', 'insuficiente' => 'Respaldo insuficiente (E6 factual)', 'independencia' => 'Revisé la independencia de los orígenes no testimoniales; no son copias'] as $key => $label): ?>
        <label class="wide check"><input type="checkbox" name="<?= $key ?>" value="1" <?= $value($key) === '1' ? 'checked' : '' ?>> <?= preverix_html($label) ?></label>
        <?php endforeach; ?>
        <label class="wide">Revisión de independencia: justificación<textarea name="independencia_motivo" maxlength="1000" rows="2"><?= preverix_html($value('independencia_motivo')) ?></textarea></label>
        <label class="wide">Contradicción o ambigüedad abierta (deje vacío si no existe)<textarea name="conflicto" maxlength="2000" rows="2"><?= preverix_html($value('conflicto')) ?></textarea></label>
        <label class="wide">Versiones de base para E5 (UUID separados por espacios o comas)<textarea name="bases" rows="2"><?= preverix_html($value('bases')) ?></textarea></label>
        <label class="wide">Razonamiento explícito para E5<textarea name="razonamiento" maxlength="2000" rows="3"><?= preverix_html($value('razonamiento')) ?></textarea></label>
    </div>
    <p class="directory-note">La consulta no acredita actualidad. La fecha efectiva tiene prioridad sobre la publicación. Sin respaldo suficiente, una acción genérica de investigar se registra como acción; no invente una fuente para convertirla en afirmación.</p>
    <button type="submit">Guardar y comprobar en P3</button>
</form>
<?php if ($value('sujeto') !== '' && isset($subjects[$value('sujeto')])):
    $subject = $subjects[$value('sujeto')];
    $detailUrl = 'detalle.php?' . http_build_query(['entorno' => $environment, 'expediente' => $case['id'], 'tipo' => $subject['tipo'], 'id' => $subject['id']] + $filters); ?>
    <p><a href="<?= preverix_html($detailUrl) ?>">Volver a P3 sin guardar</a></p>
<?php endif; ?>
<?php endif; preverix_page_end(); ?>
