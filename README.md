# Sistema de Gestión de Recetas e Ingredientes

Proyecto desarrollado en **PHP 8 (PDO)**, **MySQL** y **jQuery 4 (AJAX)** para la Evaluación Parcial 2 de la asignatura **Aplicaciones Web** (Carrera de Ingeniería de Software — UNIANDES).

## Descripción

Aplicación web dinámica que permite administrar **Recetas**, **Ingredientes** y la relación **Muchos a Muchos (N:M)** entre ambos mediante una tabla intermedia (`Receta_Ingredientes`), ejecutando operaciones CRUD completas sin recargar la página, con validaciones en cliente y servidor, consultas preparadas PDO para prevenir inyección SQL y cálculo automático de calorías totales por receta.

## Modelo Relacional de Base de Datos

- **`Recetas`**: `receta_id` (PK), `nombre`, `descripcion`, `tiempo_preparacion`, `dificultad`, `creado_en`
- **`Ingredientes`**: `ingrediente_id` (PK), `nombre` (UNIQUE), `cantidad`, `unidad`, `calorias`, `creado_en`
- **`Receta_Ingredientes`** *(tabla puente N:M)*: `id` (PK), `receta_id` (FK → `Recetas` `ON DELETE CASCADE`), `ingrediente_id` (FK → `Ingredientes` `ON DELETE RESTRICT`), `cantidad_usada`, `unidad_usada`, `notas`, restricción `UNIQUE(receta_id, ingrediente_id)`.

```text
+-----------------------+       +---------------------------+       +----------------------+
|        Recetas        |       |    Receta_Ingredientes    |       |     Ingredientes     |
+-----------------------+       +---------------------------+       +----------------------+
| PK receta_id          | 1───N | PK id                     | N───1 | PK ingrediente_id    |
|    nombre             |       | FK receta_id (CASCADE)    |       |    nombre (UNIQUE)   |
|    descripcion        |       | FK ingrediente_id (RESTR.)|       |    cantidad          |
|    tiempo_preparacion |       |    cantidad_usada         |       |    unidad            |
|    dificultad         |       |    unidad_usada           |       |    calorias          |
+-----------------------+       |    notas                  |       +----------------------+
                                +---------------------------+
```

## Estructura del Proyecto

```text
sistema-gestion-recetas/
├── config/
│   └── config.php              # Credenciales de conexión a MySQL (fuera de public)
├── database/
│   └── gestion_recetas.sql     # Script DDL y datos de ejemplo
├── src/
│   ├── Conexion.php            # Conexión Singleton con PDO y sentencias preparadas reales
│   └── Http.php                # Utilidades de respuestas JSON y lectura de peticiones
├── public/
│   ├── index.php               # Interfaz principal (Recetas, Ingredientes y Relaciones)
│   ├── css/estilos.css         # Estilos responsivos
│   ├── js/app.js               # Lógica frontend con jQuery 4 y $.ajax
│   └── api/
│       ├── recetas.php         # API REST CRUD de Recetas
│       ├── ingredientes.php    # API REST CRUD de Ingredientes (control error 1451)
│       └── relaciones.php      # API REST de asignación Receta <-> Ingredientes
├── .gitignore
└── README.md
```

## Instalación y Ejecución (MAMP / XAMPP)

1. **Importar la base de datos:**
   - Abrir **phpMyAdmin** y ejecutar o importar el archivo `database/gestion_recetas.sql`.
2. **Configurar credenciales:**
   - Revisar `config/config.php` (`db_user = 'root'`, `db_pass = 'root'` para MAMP o `''` para XAMPP).
3. **Ejecutar la aplicación:**
   - Copiar la carpeta en `C:\MAMP\htdocs\sistema-gestion-recetas` (o `htdocs` en XAMPP) y abrir:
     `http://localhost/sistema-gestion-recetas/public/`
   - O desde terminal dentro de la carpeta del proyecto:
     ```bash
     php -S localhost:8000 -t public
     ```
     y abrir `http://localhost:8000`.
