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
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

        if ($id) {
            $st = $pdo->prepare('SELECT * FROM Ingredientes WHERE ingrediente_id = ?');
            $st->execute([$id]);
            $ingrediente = $st->fetch();

            if (!$ingrediente) {
                Http::json(['error' => 'Ingrediente no encontrado.'], 404);
            }
            Http::json($ingrediente);
        }

        $q = trim((string) ($_GET['q'] ?? ''));
        $sql = 'SELECT i.ingrediente_id, i.nombre, i.cantidad, i.unidad, i.calorias,
                       COUNT(ri.id) AS total_recetas
                FROM Ingredientes i
                LEFT JOIN Receta_Ingredientes ri ON ri.ingrediente_id = i.ingrediente_id
                WHERE 1 = 1';
        $params = [];

        if ($q !== '') {
            $sql .= ' AND (i.nombre LIKE :q1 OR i.unidad LIKE :q2)';
            $params[':q1'] = "%{$q}%";
            $params[':q2'] = "%{$q}%";
        }

        $sql .= ' GROUP BY i.ingrediente_id, i.nombre, i.cantidad, i.unidad, i.calorias
                  ORDER BY i.nombre ASC';

        $st = $pdo->prepare($sql);
        $st->execute($params);
        Http::json($st->fetchAll());
    }

    if ($method === 'POST' || $method === 'PUT') {
        $id = isset($input['ingrediente_id']) && $input['ingrediente_id'] !== '' ? (int) $input['ingrediente_id'] : null;
        $nombre = trim((string) ($input['nombre'] ?? ''));
        $cantidad = filter_var($input['cantidad'] ?? null, FILTER_VALIDATE_FLOAT);
        $unidad = trim((string) ($input['unidad'] ?? ''));
        $calorias = filter_var($input['calorias'] ?? null, FILTER_VALIDATE_FLOAT);

        $errores = [];
        if (mb_strlen($nombre) < 2 || mb_strlen($nombre) > 100) {
            $errores['nombre'] = 'El nombre debe tener entre 2 y 100 caracteres.';
        }
        if ($cantidad === false || $cantidad <= 0) {
            $errores['cantidad'] = 'La cantidad base debe ser mayor a 0.';
        }
        if (mb_strlen($unidad) < 1 || mb_strlen($unidad) > 30) {
            $errores['unidad'] = 'La unidad de medida es obligatoria (ej. g, ml, unidad).';
        }
        if ($calorias === false || $calorias < 0) {
            $errores['calorias'] = 'Las calorías deben ser un número mayor o igual a 0.';
        }

        if ($errores) {
            Http::json(['errores' => $errores], 422);
        }

        if ($method === 'PUT' || $id !== null) {
            if (!$id) {
                Http::json(['error' => 'Falta el parámetro ingrediente_id para actualizar.'], 400);
            }
            $st = $pdo->prepare(
                'UPDATE Ingredientes
                 SET nombre = ?, cantidad = ?, unidad = ?, calorias = ?
                 WHERE ingrediente_id = ?'
            );
            $st->execute([$nombre, $cantidad, $unidad, $calorias, $id]);

            Http::json(['ok' => true, 'ingrediente_id' => $id, 'mensaje' => 'Ingrediente actualizado correctamente.']);
        }

        $st = $pdo->prepare(
            'INSERT INTO Ingredientes (nombre, cantidad, unidad, calorias)
             VALUES (?, ?, ?, ?)'
        );
        $st->execute([$nombre, $cantidad, $unidad, $calorias]);

        Http::json([
            'ok'             => true,
            'ingrediente_id' => (int) $pdo->lastInsertId(),
            'mensaje'        => 'Ingrediente registrado correctamente.',
        ], 201);
    }

    if ($method === 'DELETE') {
        $id = (int) ($input['ingrediente_id'] ?? $_GET['id'] ?? 0);
        if ($id <= 0) {
            Http::json(['error' => 'Identificador de ingrediente inválido.'], 400);
        }

        $st = $pdo->prepare('DELETE FROM Ingredientes WHERE ingrediente_id = ?');
        $st->execute([$id]);

        if ($st->rowCount() === 0) {
            Http::json(['error' => 'El ingrediente no existe.'], 404);
        }

        Http::json(['ok' => true, 'mensaje' => 'Ingrediente eliminado correctamente.']);
    }

    Http::json(['error' => 'Método HTTP no permitido.'], 405);
} catch (PDOException $e) {
    $codigoMysql = (int) ($e->errorInfo[1] ?? 0);
    if ($codigoMysql === 1062) {
        Http::json(['errores' => ['nombre' => 'Ya existe un ingrediente registrado con ese nombre.']], 409);
    }
    if ($codigoMysql === 1451) {
        Http::json(['error' => 'No se puede eliminar el ingrediente porque está asignado a una o más recetas.'], 409);
    }
    Http::json(['error' => 'Error en la base de datos.', 'detalle' => $e->getMessage()], 500);
}
