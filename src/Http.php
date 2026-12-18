<?php
declare(strict_types=1);

/**
 * Utilidades para respuestas JSON y lectura de datos de entrada.
 */
final class Http
{
    public static function json(mixed $data, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    /**
     * Obtiene los datos enviados tanto por formulario (application/x-www-form-urlencoded)
     * como por cuerpo JSON (application/json) o métodos PUT/DELETE.
     */
    public static function input(): array
    {
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
        $raw = file_get_contents('php://input');

        if (stripos($contentType, 'application/json') !== false && $raw !== false && trim($raw) !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        if (!empty($_POST)) {
            return $_POST;
        }

        if ($raw !== false && trim($raw) !== '') {
            $parsed = [];
            parse_str($raw, $parsed);
            if (!empty($parsed)) {
                return $parsed;
            }
        }

        return [];
    }
}
