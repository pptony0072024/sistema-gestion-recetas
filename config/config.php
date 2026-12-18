<?php
declare(strict_types=1);

/**
 * Configuración de conexión a la base de datos MySQL.
 * En MAMP (Windows/macOS) la contraseña por defecto es 'root'.
 * En XAMPP / Laragon la contraseña por defecto suele ser '' (cadena vacía).
 */
return [
    'db_host' => '127.0.0.1',
    'db_port' => '3306',
    'db_name' => 'gestion_recetas',
    'db_user' => 'root',
    'db_pass' => 'root',
];
