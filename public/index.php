<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Gestión de Recetas</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/estilos.css">
</head>
<body>

<header class="navbar-brand-custom text-white py-3 mb-4 shadow-sm">
    <div class="container d-flex flex-wrap justify-content-between align-items-center">
        <div>
            <h1 class="h4 mb-0">Sistema de Gestión de Recetas e Ingredientes</h1>
            <small class="opacity-75">Aplicaciones Web &middot; PHP (PDO) + MySQL + jQuery AJAX</small>
        </div>
        <span class="badge bg-light text-dark px-3 py-2">UNIANDES &middot; Ingeniería de Software</span>
    </div>
</header>

<main class="container pb-5">
    <div id="alertaGlobal" class="alert d-none alert-dismissible fade show" role="alert">
        <span id="alertaTexto"></span>
        <button type="button" class="btn-close" id="btnCerrarAlerta" aria-label="Cerrar"></button>
    </div>

    <ul class="nav nav-pills mb-4 gap-2" id="tabsSistema" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active" id="tab-recetas" data-bs-toggle="pill" data-bs-target="#panel-recetas" type="button" role="tab">
                1. Recetas
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="tab-ingredientes" data-bs-toggle="pill" data-bs-target="#panel-ingredientes" type="button" role="tab">
                2. Ingredientes
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="tab-relaciones" data-bs-toggle="pill" data-bs-target="#panel-relaciones" type="button" role="tab">
                3. Relaciones (Receta &harr; Ingredientes)
            </button>
        </li>
    </ul>

    <div class="tab-content">
        <section class="tab-pane fade show active" id="panel-recetas" role="tabpanel">
            <div class="row g-4">
                <div class="col-lg-4">
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <span id="tituloFormReceta">Nueva Receta</span>
                            <button type="button" class="btn btn-sm btn-outline-secondary d-none" id="btnCancelarReceta">Cancelar</button>
                        </div>
                        <div class="card-body">
                            <form id="formReceta" novalidate>
                                <input type="hidden" name="receta_id" id="receta_id">

                                <div class="mb-3">
                                    <label for="receta_nombre" class="form-label">Nombre *</label>
                                    <input type="text" class="form-control" id="receta_nombre" name="nombre" placeholder="Ej. Locro de Papa" required maxlength="120">
                                    <div class="error-campo" data-error="nombre"></div>
                                </div>

                                <div class="mb-3">
                                    <label for="receta_descripcion" class="form-label">Descripción *</label>
                                    <textarea class="form-control" id="receta_descripcion" name="descripcion" rows="3" placeholder="Breve descripción o pasos principales..." required></textarea>
                                    <div class="error-campo" data-error="descripcion"></div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="receta_tiempo" class="form-label">Tiempo (min) *</label>
                                        <input type="number" class="form-control" id="receta_tiempo" name="tiempo_preparacion" min="1" max="1440" placeholder="45" required>
                                        <div class="error-campo" data-error="tiempo_preparacion"></div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="receta_dificultad" class="form-label">Dificultad *</label>
                                        <select class="form-select" id="receta_dificultad" name="dificultad" required>
                                            <option value="Fácil">Fácil</option>
                                            <option value="Media" selected>Media</option>
                                            <option value="Difícil">Difícil</option>
                                        </select>
                                        <div class="error-campo" data-error="dificultad"></div>
                                    </div>
                                </div>

                                <button type="submit" class="btn btn-primary w-100" id="btnGuardarReceta">Guardar Receta</button>
                            </form>
                        </div>
                    </div>
                </div>

                <div class="col-lg-8">
                    <div class="card">
                        <div class="card-header d-flex flex-wrap gap-2 justify-content-between align-items-center">
                            <span>Listado de Recetas</span>
                            <div class="d-flex gap-2">
                                <input type="search" id="buscarReceta" class="form-control form-control-sm" placeholder="Buscar receta...">
                                <select id="filtroDificultad" class="form-select form-select-sm" style="width: auto;">
                                    <option value="">Todas</option>
                                    <option value="Fácil">Fácil</option>
                                    <option value="Media">Media</option>
                                    <option value="Difícil">Difícil</option>
                                </select>
                            </div>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0" id="tablaRecetas">
                                    <thead class="table-light">
                                        <tr>
                                            <th>ID</th>
                                            <th>Receta</th>
                                            <th>Tiempo</th>
                                            <th>Dificultad</th>
                                            <th>Ingredientes</th>
                                            <th>Calorías</th>
                                            <th class="text-end">Acciones</th>
                                        </tr>
                                    </thead>
                                    <tbody></tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="tab-pane fade" id="panel-ingredientes" role="tabpanel">
            <div class="row g-4">
                <div class="col-lg-4">
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <span id="tituloFormIngrediente">Nuevo Ingrediente</span>
                            <button type="button" class="btn btn-sm btn-outline-secondary d-none" id="btnCancelarIngrediente">Cancelar</button>
                        </div>
                        <div class="card-body">
                            <form id="formIngrediente" novalidate>
                                <input type="hidden" name="ingrediente_id" id="ingrediente_id">

                                <div class="mb-3">
                                    <label for="ing_nombre" class="form-label">Nombre *</label>
                                    <input type="text" class="form-control" id="ing_nombre" name="nombre" placeholder="Ej. Papa chola" required maxlength="100">
                                    <div class="error-campo" data-error="nombre"></div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="ing_cantidad" class="form-label">Cantidad base *</label>
                                        <input type="number" step="0.01" min="0.01" class="form-control" id="ing_cantidad" name="cantidad" placeholder="100" required>
                                        <div class="error-campo" data-error="cantidad"></div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="ing_unidad" class="form-label">Unidad *</label>
                                        <input type="text" class="form-control" id="ing_unidad" name="unidad" placeholder="g, ml, unidad" required maxlength="30">
                                        <div class="error-campo" data-error="unidad"></div>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label for="ing_calorias" class="form-label">Calorías (por cantidad base) *</label>
                                    <input type="number" step="0.01" min="0" class="form-control" id="ing_calorias" name="calorias" placeholder="77.00" required>
                                    <div class="error-campo" data-error="calorias"></div>
                                </div>

                                <button type="submit" class="btn btn-primary w-100" id="btnGuardarIngrediente">Guardar Ingrediente</button>
                            </form>
                        </div>
                    </div>
                </div>

                <div class="col-lg-8">
                    <div class="card">
                        <div class="card-header d-flex flex-wrap gap-2 justify-content-between align-items-center">
                            <span>Catálogo de Ingredientes</span>
                            <input type="search" id="buscarIngrediente" class="form-control form-control-sm" style="max-width: 240px;" placeholder="Buscar ingrediente...">
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0" id="tablaIngredientes">
                                    <thead class="table-light">
                                        <tr>
                                            <th>ID</th>
                                            <th>Nombre</th>
                                            <th>Cantidad base</th>
                                            <th>Unidad</th>
                                            <th>Calorías</th>
                                            <th>En recetas</th>
                                            <th class="text-end">Acciones</th>
                                        </tr>
                                    </thead>
                                    <tbody></tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="tab-pane fade" id="panel-relaciones" role="tabpanel">
            <div class="card mb-4">
                <div class="card-body">
                    <div class="row align-items-end g-3">
                        <div class="col-md-6">
                            <label for="selectorRecetaRelacion" class="form-label fw-semibold">Seleccione una receta para gestionar sus ingredientes:</label>
                            <select id="selectorRecetaRelacion" class="form-select"></select>
                        </div>
                        <div class="col-md-6">
                            <div id="resumenRecetaRelacion" class="summary-box d-none">
                                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                                    <div>
                                        <strong id="resumenNombre"></strong>
                                        <div class="small text-muted" id="resumenMeta"></div>
                                    </div>
                                    <span class="badge bg-primary fs-6" id="resumenCalorias">0 kcal</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-4">
                <div class="col-lg-4">
                    <div class="card">
                        <div class="card-header">Agregar Ingrediente a la Receta</div>
                        <div class="card-body">
                            <form id="formRelacion" novalidate>
                                <div class="mb-3">
                                    <label for="rel_ingrediente" class="form-label">Ingrediente *</label>
                                    <select id="rel_ingrediente" name="ingrediente_id" class="form-select" required></select>
                                    <div class="error-campo" data-error="ingrediente_id"></div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="rel_cantidad" class="form-label">Cantidad usada *</label>
                                        <input type="number" step="0.01" min="0.01" class="form-control" id="rel_cantidad" name="cantidad_usada" placeholder="250" required>
                                        <div class="error-campo" data-error="cantidad_usada"></div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="rel_unidad" class="form-label">Unidad *</label>
                                        <input type="text" class="form-control" id="rel_unidad" name="unidad_usada" placeholder="g" required maxlength="30">
                                        <div class="error-campo" data-error="unidad_usada"></div>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label for="rel_notas" class="form-label">Notas de preparación (opcional)</label>
                                    <input type="text" class="form-control" id="rel_notas" name="notas" placeholder="Ej. Picado en cubos pequeños" maxlength="150">
                                </div>

                                <button type="submit" class="btn btn-success w-100" id="btnAgregarRelacion">Asignar Ingrediente</button>
                            </form>
                        </div>
                    </div>
                </div>

                <div class="col-lg-8">
                    <div class="card">
                        <div class="card-header">Ingredientes asignados a la receta</div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0" id="tablaRelaciones">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Ingrediente</th>
                                            <th>Cantidad usada</th>
                                            <th>Notas</th>
                                            <th>Calorías aprox.</th>
                                            <th class="text-end">Acción</th>
                                        </tr>
                                    </thead>
                                    <tbody></tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>
</main>

<script src="https://code.jquery.com/jquery-4.0.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="js/app.js"></script>
</body>
</html>
