<?php
declare(strict_types=1);

require __DIR__ . '/../../src/Conexion.php';
require __DIR__ . '/../../src/Http.php';

$pdo = Conexion::obtener();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$input = Http::input();

if ($method === 'POST' && isset($input['_method'])) {
    $method = strtoupper((string) $input['_method']);
}

try {
    if ($method === 'GET') {
        $recetaId = filter_input(INPUT_GET, 'receta_id', FILTER_VALIDATE_INT);

        if (!$recetaId) {
            Http::json(['error' => 'Debe especificar un receta_id válido.'], 400);
        }

        $stRec = $pdo->prepare('SELECT * FROM Recetas WHERE receta_id = ?');
        $stRec->execute([$recetaId]);
        $receta = $stRec->fetch();

        if (!$receta) {
            Http::json(['error' => 'Receta no encontrada.'], 404);
        }

        $st = $pdo->prepare(
            'SELECT ri.id, ri.receta_id, ri.ingrediente_id,
                    i.nombre AS ingrediente_nombre,
                    ri.cantidad_usada, ri.unidad_usada, ri.notas,
                    i.cantidad AS cantidad_base, i.unidad AS unidad_base, i.calorias AS calorias_base,
                    ROUND(CASE WHEN i.cantidad > 0 THEN (ri.cantidad_usada / i.cantidad) * i.calorias ELSE 0 END, 2) AS calorias_aportadas
             FROM Receta_Ingredientes ri
             INNER JOIN Ingredientes i ON i.ingrediente_id = ri.ingrediente_id
             WHERE ri.receta_id = ?
             ORDER BY i.nombre ASC'
        );
        $st->execute([$recetaId]);
        $items = $st->fetchAll();

        $totalCalorias = 0.0;
        foreach ($items as $item) {
            $totalCalorias += (float) $item['calorias_aportadas'];
        }

        Http::json([
            'receta'         => $receta,
            'ingredientes'   => $items,
            'total_calorias' => round($totalCalorias, 2),
        ]);
    }

    if ($method === 'POST') {
        $recetaId = filter_var($input['receta_id'] ?? null, FILTER_VALIDATE_INT);
        $ingredienteId = filter_var($input['ingrediente_id'] ?? null, FILTER_VALIDATE_INT);
        $cantidadUsada = filter_var($input['cantidad_usada'] ?? null, FILTER_VALIDATE_FLOAT);
        $unidadUsada = trim((string) ($input['unidad_usada'] ?? ''));
        $notas = trim((string) ($input['notas'] ?? ''));

        $errores = [];
        if (!$recetaId || $recetaId <= 0) {
            $errores['receta_id'] = 'Seleccione una receta válida.';
        }
        if (!$ingredienteId || $ingredienteId <= 0) {
            $errores['ingrediente_id'] = 'Seleccione un ingrediente válido.';
        }
        if ($cantidadUsada === false || $cantidadUsada <= 0) {
            $errores['cantidad_usada'] = 'La cantidad utilizada debe ser mayor a 0.';
        }
        if (mb_strlen($unidadUsada) < 1 || mb_strlen($unidadUsada) > 30) {
            $errores['unidad_usada'] = 'Indique la unidad de medida.';
        }

        if ($errores) {
            Http::json(['errores' => $errores], 422);
        }

        $st = $pdo->prepare(
            'INSERT INTO Receta_Ingredientes (receta_id, ingrediente_id, cantidad_usada, unidad_usada, notas)
             VALUES (?, ?, ?, ?, ?)'
        );
        $st->execute([$recetaId, $ingredienteId, $cantidadUsada, $unidadUsada, $notas !== '' ? $notas : null]);

        Http::json([
            'ok'      => true,
            'id'      => (int) $pdo->lastInsertId(),
            'mensaje' => 'Ingrediente agregado a la receta correctamente.',
        ], 201);
    }

    if ($method === 'PUT') {
        $id = filter_var($input['id'] ?? null, FILTER_VALIDATE_INT);
        $cantidadUsada = filter_var($input['cantidad_usada'] ?? null, FILTER_VALIDATE_FLOAT);
        $unidadUsada = trim((string) ($input['unidad_usada'] ?? ''));
        $notas = trim((string) ($input['notas'] ?? ''));

        if (!$id || $cantidadUsada === false || $cantidadUsada <= 0 || $unidadUsada === '') {
            Http::json(['error' => 'Datos inválidos para actualizar la relación.'], 422);
        }

        $st = $pdo->prepare(
            'UPDATE Receta_Ingredientes
             SET cantidad_usada = ?, unidad_usada = ?, notas = ?
             WHERE id = ?'
        );
        $st->execute([$cantidadUsada, $unidadUsada, $notas !== '' ? $notas : null, $id]);

        Http::json(['ok' => true, 'mensaje' => 'Relación actualizada correctamente.']);
    }

    if ($method === 'DELETE') {
        $id = (int) ($input['id'] ?? $_GET['id'] ?? 0);
        if ($id <= 0) {
            Http::json(['error' => 'Identificador de relación inválido.'], 400);
        }

        $st = $pdo->prepare('DELETE FROM Receta_Ingredientes WHERE id = ?');
        $st->execute([$id]);

        if ($st->rowCount() === 0) {
            Http::json(['error' => 'La relación no existe.'], 404);
        }

        Http::json(['ok' => true, 'mensaje' => 'Ingrediente retirado de la receta.']);
    }

    Http::json(['error' => 'Método HTTP no permitido.'], 405);
} catch (PDOException $e) {
    $codigoMysql = (int) ($e->errorInfo[1] ?? 0);
    if ($codigoMysql === 1062) {
        Http::json(['errores' => ['ingrediente_id' => 'Este ingrediente ya está asignado a la receta seleccionada.']], 409);
    }
    if ($codigoMysql === 1452) {
        Http::json(['error' => 'La receta o el ingrediente indicado no existe.'], 400);
    }
    Http::json(['error' => 'Error en la base de datos.', 'detalle' => $e->getMessage()], 500);
}
