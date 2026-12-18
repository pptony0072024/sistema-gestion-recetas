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
            $st = $pdo->prepare('SELECT * FROM Recetas WHERE receta_id = ?');
            $st->execute([$id]);
            $receta = $st->fetch();

            if (!$receta) {
                Http::json(['error' => 'Receta no encontrada'], 404);
            }

            $stIng = $pdo->prepare(
                'SELECT ri.id, ri.receta_id, ri.ingrediente_id, i.nombre AS ingrediente_nombre,
                        ri.cantidad_usada, ri.unidad_usada, ri.notas,
                        i.cantidad AS cantidad_base, i.unidad AS unidad_base, i.calorias AS calorias_base,
                        ROUND(CASE WHEN i.cantidad > 0 THEN (ri.cantidad_usada / i.cantidad) * i.calorias ELSE 0 END, 2) AS calorias_aportadas
                 FROM Receta_Ingredientes ri
                 INNER JOIN Ingredientes i ON i.ingrediente_id = ri.ingrediente_id
                 WHERE ri.receta_id = ?
                 ORDER BY i.nombre'
            );
            $stIng->execute([$id]);
            $receta['ingredientes'] = $stIng->fetchAll();

            Http::json($receta);
        }

        $q = trim((string) ($_GET['q'] ?? ''));
        $dificultad = trim((string) ($_GET['dificultad'] ?? ''));

        $sql = 'SELECT r.receta_id, r.nombre, r.descripcion, r.tiempo_preparacion, r.dificultad,
                       COUNT(ri.id) AS total_ingredientes,
                       COALESCE(ROUND(SUM(CASE WHEN i.cantidad > 0 THEN (ri.cantidad_usada / i.cantidad) * i.calorias ELSE 0 END), 2), 0) AS total_calorias
                FROM Recetas r
                LEFT JOIN Receta_Ingredientes ri ON ri.receta_id = r.receta_id
                LEFT JOIN Ingredientes i ON i.ingrediente_id = ri.ingrediente_id
                WHERE 1 = 1';
        $params = [];

        if ($q !== '') {
            $sql .= ' AND (r.nombre LIKE :q1 OR r.descripcion LIKE :q2)';
            $params[':q1'] = "%{$q}%";
            $params[':q2'] = "%{$q}%";
        }

        if (in_array($dificultad, ['Fácil', 'Media', 'Difícil'], true)) {
            $sql .= ' AND r.dificultad = :dif';
            $params[':dif'] = $dificultad;
        }

        $sql .= ' GROUP BY r.receta_id, r.nombre, r.descripcion, r.tiempo_preparacion, r.dificultad
                  ORDER BY r.receta_id DESC';

        $st = $pdo->prepare($sql);
        $st->execute($params);
        Http::json($st->fetchAll());
    }

    if ($method === 'POST' || $method === 'PUT') {
        $id = isset($input['receta_id']) && $input['receta_id'] !== '' ? (int) $input['receta_id'] : null;
        $nombre = trim((string) ($input['nombre'] ?? ''));
        $descripcion = trim((string) ($input['descripcion'] ?? ''));
        $tiempo = filter_var($input['tiempo_preparacion'] ?? null, FILTER_VALIDATE_INT);
        $dificultad = trim((string) ($input['dificultad'] ?? 'Media'));

        $errores = [];
        if (mb_strlen($nombre) < 2 || mb_strlen($nombre) > 120) {
            $errores['nombre'] = 'El nombre debe tener entre 2 y 120 caracteres.';
        }
        if (mb_strlen($descripcion) < 5) {
            $errores['descripcion'] = 'La descripción debe tener al menos 5 caracteres.';
        }
        if ($tiempo === false || $tiempo <= 0 || $tiempo > 1440) {
            $errores['tiempo_preparacion'] = 'El tiempo de preparación debe ser un entero positivo (minutos).';
        }
        if (!in_array($dificultad, ['Fácil', 'Media', 'Difícil'], true)) {
            $errores['dificultad'] = 'Dificultad inválida (Fácil, Media o Difícil).';
        }

        if ($errores) {
            Http::json(['errores' => $errores], 422);
        }

        if ($method === 'PUT' || $id !== null) {
            if (!$id) {
                Http::json(['error' => 'Falta el parámetro receta_id para actualizar.'], 400);
            }
            $st = $pdo->prepare(
                'UPDATE Recetas
                 SET nombre = ?, descripcion = ?, tiempo_preparacion = ?, dificultad = ?
                 WHERE receta_id = ?'
            );
            $st->execute([$nombre, $descripcion, $tiempo, $dificultad, $id]);

            Http::json(['ok' => true, 'receta_id' => $id, 'mensaje' => 'Receta actualizada correctamente.']);
        }

        $st = $pdo->prepare(
            'INSERT INTO Recetas (nombre, descripcion, tiempo_preparacion, dificultad)
             VALUES (?, ?, ?, ?)'
        );
        $st->execute([$nombre, $descripcion, $tiempo, $dificultad]);

        Http::json([
            'ok'        => true,
            'receta_id' => (int) $pdo->lastInsertId(),
            'mensaje'   => 'Receta registrada correctamente.',
        ], 201);
    }

    if ($method === 'DELETE') {
        $id = (int) ($input['receta_id'] ?? $_GET['id'] ?? 0);
        if ($id <= 0) {
            Http::json(['error' => 'Identificador de receta inválido.'], 400);
        }

        $st = $pdo->prepare('DELETE FROM Recetas WHERE receta_id = ?');
        $st->execute([$id]);

        if ($st->rowCount() === 0) {
            Http::json(['error' => 'La receta no existe.'], 404);
        }

        Http::json(['ok' => true, 'mensaje' => 'Receta y sus relaciones eliminadas correctamente.']);
    }

    Http::json(['error' => 'Método HTTP no permitido.'], 405);
} catch (PDOException $e) {
    Http::json(['error' => 'Error en la base de datos.', 'detalle' => $e->getMessage()], 500);
}
