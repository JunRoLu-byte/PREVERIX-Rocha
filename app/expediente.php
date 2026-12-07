<?php

declare(strict_types=1);

require_once __DIR__ . '/web.php';

const PREVERIX_CASE_ROUTE = 'R00 → R01';
const PREVERIX_CASE_FIELDS = [
    'cliente' => ['Cliente', 255],
    'pais' => ['País', 100],
    'oferta' => ['Oferta', 65535],
    'objetivo' => ['Objetivo', 65535],
    'idiomas' => ['Idiomas', 255],
    'decision_1_profundidad' => ['1. Profundidad', 255],
    'autor' => ['Autor', 150],
    'motivo' => ['Motivo', 500],
];
const PREVERIX_CASE_BOOLEAN_FIELDS = [
    'decision_2_desde_cero' => '2. Iniciar desde cero',
    'decision_3_reporte_html' => '3. Elaborar reporte HTML',
];

final class PreverixCaseConflict extends RuntimeException {}

function preverix_case_identity(PDO $pdo, string $environment, bool $lock = false): ?array
{
    $sql = 'SELECT id, cliente, version_activa_id, codigo_demo FROM expediente WHERE entorno = ?';
    $query = $pdo->prepare($lock ? $sql . ' FOR UPDATE' : $sql);
    $query->execute([preverix_environment($environment)]);
    return $query->fetch() ?: null;
}

function preverix_case_versions(PDO $pdo, string $environment, string $id): array
{
    $query = $pdo->prepare(
        'SELECT v.*, (v.id <=> e.version_activa_id) AS activa
         FROM expediente e JOIN expediente_version v ON v.expediente_id = e.id
         WHERE e.entorno = ? AND e.id = ? ORDER BY v.numero_version DESC'
    );
    $query->execute([preverix_environment($environment), $id]);
    return $query->fetchAll();
}

function preverix_case_form(array $input): array
{
    $values = [];
    $errors = [];
    foreach (PREVERIX_CASE_FIELDS as $field => [$label, $limit]) {
        $raw = preverix_input($input, $field);
        $value = preg_replace('/\A\s+|\s+\z/u', '', $raw);
        if ($value === null || mb_strlen($value, 'UTF-8') > $limit) {
            $errors[$field] = "$label admite hasta $limit caracteres de texto válido.";
        } elseif (in_array($field, ['oferta', 'objetivo'], true) && strlen($value) > 65535) {
            $errors[$field] = "El texto de «{$label}» supera el tamaño permitido.";
        } elseif ($value === '' && $field !== 'idiomas') {
            $errors[$field] = "Complete el campo «{$label}».";
        } elseif (preg_match('~[\w.+%-]+@[\w.-]+\.[a-z]{2,}|(?:linkedin|facebook|instagram|tiktok|twitter)\.com/|(?:\+\d[\d(). \-]{6,}\d)~iu', $value)) {
            $errors[$field] = "Retire los datos de contacto o redes sociales del campo «{$label}».";
        }
        $values[$field] = $value ?? $raw;
    }
    foreach (PREVERIX_CASE_BOOLEAN_FIELDS as $field => $label) {
        $values[$field] = preverix_input($input, $field);
        if (!in_array($values[$field], ['0', '1'], true)) {
            $errors[$field] = "Seleccione Sí o No en «{$label}».";
        }
    }

    foreach (['expediente_id', 'version_esperada', 'operacion_id'] as $field) {
        $values[$field] = preverix_input($input, $field);
    }
    if (($values['expediente_id'] !== '' && !preg_match('/\A[1-9][0-9]{0,19}\z/', $values['expediente_id']))
        || ($values['version_esperada'] !== '' && !preverix_case_uuid_valid($values['version_esperada']))
        || !preverix_case_uuid_valid($values['operacion_id'])
        || ($values['version_esperada'] !== '' && $values['expediente_id'] === '')) {
        $errors['referencias'] = 'La referencia al expediente, a la versión o a la operación es inválida. Abra de nuevo la ficha.';
    }
    return [$values, $errors];
}

function preverix_case_uuid_valid(string $value): bool
{
    return preg_match('/\A[0-9a-f]{8}(?:-[0-9a-f]{4}){3}-[0-9a-f]{12}\z/', $value) === 1;
}

function preverix_case_new_operation(): string
{
    $bytes = random_bytes(16);
    $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
    $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
}

function preverix_case_initialize_matrix(PDO $pdo, string $id, ?string $demoCode): void
{
    $priorities = [
        'compras_bienes' => ['media', 'alta_critica', 'alta_critica'],
        'materiales_almacenes' => ['baja', 'media', 'alta'],
        'usuario_tecnico' => ['baja', 'alta_critica', 'media'],
    ];
    $levels = ['gerencia', 'jefatura', 'profesional'];
    $query = $pdo->prepare(
        'INSERT INTO celda_matriz (expediente_id, familia, nivel, aplica, prioridad, estado_investigacion, codigo_demo)
         SELECT ?, ?, ?, TRUE, ?, \'sin_investigar\', ?
         WHERE NOT EXISTS (SELECT 1 FROM celda_matriz WHERE expediente_id = ? AND familia = ? AND nivel = ?)'
    );
    $number = 0;
    foreach ($priorities as $family => $row) {
        foreach ($levels as $index => $level) {
            $number++;
            $query->execute([
                $id, $family, $level, $row[$index], $demoCode === null ? null : "DEMO-M$number-$id",
                $id, $family, $level,
            ]);
        }
    }
}

function preverix_case_save(PDO $pdo, string $environment, array $form): array
{
    $pdo->beginTransaction();
    try {
        $identity = preverix_case_identity($pdo, $environment, true);
        $expected = $form['version_esperada'] === '' ? null : $form['version_esperada'];
        $operation = $form['operacion_id'];
        $id = $identity === null ? null : (string) $identity['id'];

        if ($id !== null) {
            $lookup = $pdo->prepare(
                'SELECT numero_version, version_anterior_id FROM expediente_version WHERE expediente_id = ? AND id = ?'
            );
            $lookup->execute([$id, $operation]);
            $previous = $lookup->fetch();
            if ($previous && $previous['version_anterior_id'] === $expected
                && ($form['expediente_id'] === $id || ($form['expediente_id'] === '' && $expected === null))) {
                $pdo->commit();
                return [(int) $previous['numero_version'], true];
            }
        }

        if ($form['expediente_id'] === '' && $identity !== null) {
            throw new PreverixCaseConflict('Ya existe un expediente con cliente en este entorno. Abra su ficha para corregirla.');
        }
        if ($form['expediente_id'] !== ($id ?? '')) {
            throw new PreverixCaseConflict('El expediente indicado no pertenece al entorno activo o ya no está disponible.');
        }
        if ($expected !== ($identity['version_activa_id'] ?? null)) {
            throw new PreverixCaseConflict('Conflicto de versión. La ficha activa cambió desde que abrió el formulario. Revise la versión activa antes de volver a corregirla.');
        }
        if ($identity !== null && $form['cliente'] !== $identity['cliente']) {
            throw new PreverixCaseConflict('El entorno ya tiene un cliente. La corrección debe conservar el cliente del expediente.');
        }

        if ($id === null) {
            $code = $environment === 'demo' ? 'DEMO-EXP-' . $operation : null;
            $query = $pdo->prepare('INSERT INTO expediente (entorno, cliente, codigo_demo) VALUES (?, ?, ?)');
            $query->execute([$environment, $form['cliente'], $code]);
            $id = $pdo->lastInsertId();
        } else {
            $code = $identity['codigo_demo'];
        }

        $number = 1;
        $route = PREVERIX_CASE_ROUTE;
        if ($expected !== null) {
            $query = $pdo->prepare('SELECT numero_version, ruta FROM expediente_version WHERE expediente_id = ? AND id = ?');
            $query->execute([$id, $expected]);
            $active = $query->fetch();
            if ($active === false) {
                throw new PreverixCaseConflict('No se encontró la versión esperada en el expediente.');
            }
            $number = (int) $active['numero_version'] + 1;
            $route = $active['ruta'];
        }

        $query = $pdo->prepare(
            'INSERT INTO expediente_version
             (id, expediente_id, numero_version, cliente, pais, oferta, ruta, objetivo, idiomas,
              decision_1_profundidad, decision_2_desde_cero, decision_3_reporte_html,
              autor, motivo, version_anterior_id, codigo_demo)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $query->execute([
            $operation, $id, $number, $form['cliente'], $form['pais'], $form['oferta'], $route, $form['objetivo'],
            $form['idiomas'] === '' ? 'Español' : $form['idiomas'], $form['decision_1_profundidad'],
            $form['decision_2_desde_cero'], $form['decision_3_reporte_html'], $form['autor'], $form['motivo'],
            $expected, $code === null ? null : 'DEMO-EXP-V-' . $operation,
        ]);
        if ($number === 1) {
            preverix_case_initialize_matrix($pdo, $id, $code);
        }

        $query = $pdo->prepare('UPDATE expediente SET version_activa_id = ? WHERE id = ? AND entorno = ?');
        $query->execute([$operation, $id, $environment]);
        $pdo->commit();
        return [$number, false];
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($exception instanceof PDOException && (int) ($exception->errorInfo[1] ?? 0) === 1213) {
            throw new PreverixCaseConflict('Otro guardado está en curso. Revise la ficha activa y vuelva a intentarlo.');
        }
        throw $exception;
    }
}

function preverix_case_details(array $version): void
{
    $fields = [
        'cliente' => 'Cliente', 'pais' => 'País', 'oferta' => 'Oferta', 'ruta' => 'Ruta',
        'objetivo' => 'Objetivo', 'idiomas' => 'Idiomas',
    ];
    ?>
    <dl class="facts">
        <?php foreach ($fields as $field => $label): ?>
            <div class="<?= in_array($field, ['oferta', 'objetivo'], true) ? 'wide' : '' ?>">
                <dt><?= $label ?></dt><dd><?= preverix_html($version[$field]) ?></dd>
            </div>
        <?php endforeach; ?>
    </dl>
    <h3>Decisiones del expediente</h3>
    <dl class="facts decisions">
        <div><dt>1. Profundidad</dt><dd><?= preverix_html($version['decision_1_profundidad']) ?></dd></div>
        <?php foreach (PREVERIX_CASE_BOOLEAN_FIELDS as $field => $label): ?>
            <div><dt><?= $label ?></dt><dd><?= $version[$field] ? 'Sí' : 'No' ?></dd></div>
        <?php endforeach; ?>
    </dl>
    <dl class="version-meta">
        <div><dt>Autor</dt><dd><?= preverix_html($version['autor']) ?></dd></div>
        <div><dt>Fecha (UTC)</dt><dd><?= preverix_html($version['fecha_creacion']) ?></dd></div>
        <div><dt>Motivo</dt><dd><?= preverix_html($version['motivo']) ?></dd></div>
    </dl>
    <?php
}

function preverix_case_input(string $field, array $form, array $errors): void
{
    [$label, $limit] = PREVERIX_CASE_FIELDS[$field];
    $multiline = in_array($field, ['oferta', 'objetivo', 'motivo'], true);
    $value = preverix_html($form[$field] ?? '');
    $invalid = isset($errors[$field]) ? 'aria-invalid="true"' : '';
    ?>
    <label class="<?= $multiline ? 'wide' : '' ?>"><?= $label ?><?= $field === 'idiomas' ? ' (opcional)' : '' ?>
        <?php if ($multiline): ?>
            <textarea name="<?= $field ?>" rows="3" maxlength="<?= $limit ?>" required <?= $invalid ?>><?= $value ?></textarea>
        <?php else: ?>
            <input name="<?= $field ?>" value="<?= $value ?>" maxlength="<?= $limit ?>"
                <?= $field === 'idiomas' ? '' : 'required' ?> <?= $invalid ?>
                <?= $field === 'cliente' && ($form['expediente_id'] ?? '') !== '' ? 'readonly' : '' ?>>
        <?php endif; ?>
    </label>
    <?php
}
