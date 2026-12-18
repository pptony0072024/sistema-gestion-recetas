$(function () {
    let catalogoIngredientes = [];
    let catalogoRecetas = [];

    function mostrarAlerta(mensaje, tipo = 'success') {
        const $alerta = $('#alertaGlobal');
        $alerta
            .removeClass('d-none alert-success alert-danger alert-warning alert-info')
            .addClass('alert-' + tipo);
        $('#alertaTexto').text(mensaje);
    }

    $('#btnCerrarAlerta').on('click', function () {
        $('#alertaGlobal').addClass('d-none');
    });

    function limpiarErrores($form) {
        $form.find('.error-campo').text('');
        $form.find('.is-invalid').removeClass('is-invalid');
    }

    function mostrarErrores($form, errores) {
        if (!errores) return;
        for (const [campo, msg] of Object.entries(errores)) {
            $form.find(`[data-error="${campo}"]`).text(msg);
            $form.find(`[name="${campo}"]`).addClass('is-invalid');
        }
    }

    function badgeDificultad(dificultad) {
        const clase = dificultad === 'Fácil'
            ? 'badge-facil'
            : (dificultad === 'Difícil' ? 'badge-dificil' : 'badge-media');
        return $('<span>').addClass('badge ' + clase).text(dificultad);
    }

    function cargarRecetas() {
        const params = {
            q: $('#buscarReceta').val().trim(),
            dificultad: $('#filtroDificultad').val()
        };

        $.getJSON('api/recetas.php', params)
            .done(function (datos) {
                catalogoRecetas = datos;
                const $tbody = $('#tablaRecetas tbody').empty();

                if (!datos.length) {
                    $tbody.append(
                        $('<tr>').append(
                            $('<td colspan="7" class="text-center text-muted py-4">').text('No hay recetas registradas.')
                        )
                    );
                } else {
                    datos.forEach(function (r) {
                        const $tdInfo = $('<td>');
                        $tdInfo.append($('<div class="fw-semibold">').text(r.nombre));
                        $tdInfo.append($('<div class="small text-muted text-truncate" style="max-width:260px;">').text(r.descripcion));

                        const $acciones = $('<td class="text-end text-nowrap">').append(
                            $('<button type="button" class="btn btn-sm btn-outline-success me-1 btn-ver-relaciones">').text('Ingredientes'),
                            $('<button type="button" class="btn btn-sm btn-outline-primary me-1 btn-editar-receta">').text('Editar'),
                            $('<button type="button" class="btn btn-sm btn-outline-danger btn-eliminar-receta">').text('Eliminar')
                        );

                        const $tr = $('<tr>').attr('data-id', r.receta_id).append(
                            $('<td>').text(r.receta_id),
                            $tdInfo,
                            $('<td>').text(r.tiempo_preparacion + ' min'),
                            $('<td>').append(badgeDificultad(r.dificultad)),
                            $('<td>').text(r.total_ingredientes),
                            $('<td>').text(Number(r.total_calorias).toFixed(1) + ' kcal'),
                            $acciones
                        );
                        $tbody.append($tr);
                    });
                }

                actualizarSelectorRecetas();
            })
            .fail(function () {
                mostrarAlerta('Error al cargar el listado de recetas.', 'danger');
            });
    }

    function resetFormReceta() {
        const $form = $('#formReceta');
        $form[0].reset();
        $('#receta_id').val('');
        limpiarErrores($form);
        $('#tituloFormReceta').text('Nueva Receta');
        $('#btnGuardarReceta').text('Guardar Receta');
        $('#btnCancelarReceta').addClass('d-none');
    }

    $('#btnCancelarReceta').on('click', resetFormReceta);

    $('#formReceta').on('submit', function (e) {
        e.preventDefault();
        const $form = $(this);
        limpiarErrores($form);

        const id = $('#receta_id').val();
        const payload = $form.serialize() + (id ? '&_method=PUT' : '');
        const $btn = $('#btnGuardarReceta').prop('disabled', true);

        $.ajax({
            url: 'api/recetas.php',
            method: 'POST',
            data: payload,
            dataType: 'json'
        })
        .done(function (res) {
            mostrarAlerta(res.mensaje || 'Receta guardada.', 'success');
            resetFormReceta();
            cargarRecetas();
        })
        .fail(function (xhr) {
            const res = xhr.responseJSON || {};
            if (res.errores) {
                mostrarErrores($form, res.errores);
            } else {
                mostrarAlerta(res.error || 'No se pudo guardar la receta.', 'danger');
            }
        })
        .always(function () {
            $btn.prop('disabled', false);
        });
    });

    $('#tablaRecetas').on('click', '.btn-editar-receta', function () {
        const id = $(this).closest('tr').data('id');
        $.getJSON('api/recetas.php', { id })
            .done(function (r) {
                const $form = $('#formReceta');
                limpiarErrores($form);
                $('#receta_id').val(r.receta_id);
                $('#receta_nombre').val(r.nombre);
                $('#receta_descripcion').val(r.descripcion);
                $('#receta_tiempo').val(r.tiempo_preparacion);
                $('#receta_dificultad').val(r.dificultad);
                $('#tituloFormReceta').text('Editar Receta #' + r.receta_id);
                $('#btnGuardarReceta').text('Actualizar Receta');
                $('#btnCancelarReceta').removeClass('d-none');
                window.scrollTo({ top: 0, behavior: 'smooth' });
            });
    });

    $('#tablaRecetas').on('click', '.btn-eliminar-receta', function () {
        const id = $(this).closest('tr').data('id');
        if (!confirm('¿Eliminar esta receta y todas sus relaciones con ingredientes?')) return;

        $.ajax({
            url: 'api/recetas.php',
            method: 'POST',
            data: { _method: 'DELETE', receta_id: id },
            dataType: 'json'
        })
        .done(function (res) {
            mostrarAlerta(res.mensaje || 'Receta eliminada.', 'info');
            cargarRecetas();
            cargarIngredientes();
        })
        .fail(function (xhr) {
            const res = xhr.responseJSON || {};
            mostrarAlerta(res.error || 'No se pudo eliminar la receta.', 'danger');
        });
    });

    $('#tablaRecetas').on('click', '.btn-ver-relaciones', function () {
        const id = $(this).closest('tr').data('id');
        $('#selectorRecetaRelacion').val(id);
        const tabTrigger = new bootstrap.Tab(document.querySelector('#tab-relaciones'));
        tabTrigger.show();
        cargarRelacionesReceta(id);
    });

    $('#buscarReceta').on('input', cargarRecetas);
    $('#filtroDificultad').on('change', cargarRecetas);

    function cargarIngredientes() {
        const q = $('#buscarIngrediente').val().trim();

        $.getJSON('api/ingredientes.php', { q })
            .done(function (datos) {
                catalogoIngredientes = datos;
                const $tbody = $('#tablaIngredientes tbody').empty();

                if (!datos.length) {
                    $tbody.append(
                        $('<tr>').append(
                            $('<td colspan="7" class="text-center text-muted py-4">').text('No hay ingredientes registrados.')
                        )
                    );
                } else {
                    datos.forEach(function (ing) {
                        const $acciones = $('<td class="text-end text-nowrap">').append(
                            $('<button type="button" class="btn btn-sm btn-outline-primary me-1 btn-editar-ing">').text('Editar'),
                            $('<button type="button" class="btn btn-sm btn-outline-danger btn-eliminar-ing">').text('Eliminar')
                        );

                        const $tr = $('<tr>').attr('data-id', ing.ingrediente_id).append(
                            $('<td>').text(ing.ingrediente_id),
                            $('<td class="fw-semibold">').text(ing.nombre),
                            $('<td>').text(Number(ing.cantidad).toFixed(2)),
                            $('<td>').text(ing.unidad),
                            $('<td>').text(Number(ing.calorias).toFixed(1) + ' kcal'),
                            $('<td>').text(ing.total_recetas),
                            $acciones
                        );
                        $tbody.append($tr);
                    });
                }

                actualizarSelectorIngredientes();
            })
            .fail(function () {
                mostrarAlerta('Error al cargar el catálogo de ingredientes.', 'danger');
            });
    }

    function resetFormIngrediente() {
        const $form = $('#formIngrediente');
        $form[0].reset();
        $('#ingrediente_id').val('');
        limpiarErrores($form);
        $('#tituloFormIngrediente').text('Nuevo Ingrediente');
        $('#btnGuardarIngrediente').text('Guardar Ingrediente');
        $('#btnCancelarIngrediente').addClass('d-none');
    }

    $('#btnCancelarIngrediente').on('click', resetFormIngrediente);

    $('#formIngrediente').on('submit', function (e) {
        e.preventDefault();
        const $form = $(this);
        limpiarErrores($form);

        const id = $('#ingrediente_id').val();
        const payload = $form.serialize() + (id ? '&_method=PUT' : '');
        const $btn = $('#btnGuardarIngrediente').prop('disabled', true);

        $.ajax({
            url: 'api/ingredientes.php',
            method: 'POST',
            data: payload,
            dataType: 'json'
        })
        .done(function (res) {
            mostrarAlerta(res.mensaje || 'Ingrediente guardado.', 'success');
            resetFormIngrediente();
            cargarIngredientes();
            cargarRecetas();
        })
        .fail(function (xhr) {
            const res = xhr.responseJSON || {};
            if (res.errores) {
                mostrarErrores($form, res.errores);
            } else {
                mostrarAlerta(res.error || 'No se pudo guardar el ingrediente.', 'danger');
            }
        })
        .always(function () {
            $btn.prop('disabled', false);
        });
    });

    $('#tablaIngredientes').on('click', '.btn-editar-ing', function () {
        const id = $(this).closest('tr').data('id');
        $.getJSON('api/ingredientes.php', { id })
            .done(function (ing) {
                const $form = $('#formIngrediente');
                limpiarErrores($form);
                $('#ingrediente_id').val(ing.ingrediente_id);
                $('#ing_nombre').val(ing.nombre);
                $('#ing_cantidad').val(ing.cantidad);
                $('#ing_unidad').val(ing.unidad);
                $('#ing_calorias').val(ing.calorias);
                $('#tituloFormIngrediente').text('Editar Ingrediente #' + ing.ingrediente_id);
                $('#btnGuardarIngrediente').text('Actualizar Ingrediente');
                $('#btnCancelarIngrediente').removeClass('d-none');
                window.scrollTo({ top: 0, behavior: 'smooth' });
            });
    });

    $('#tablaIngredientes').on('click', '.btn-eliminar-ing', function () {
        const id = $(this).closest('tr').data('id');
        if (!confirm('¿Desea eliminar este ingrediente del catálogo?')) return;

        $.ajax({
            url: 'api/ingredientes.php',
            method: 'POST',
            data: { _method: 'DELETE', ingrediente_id: id },
            dataType: 'json'
        })
        .done(function (res) {
            mostrarAlerta(res.mensaje || 'Ingrediente eliminado.', 'info');
            cargarIngredientes();
        })
        .fail(function (xhr) {
            const res = xhr.responseJSON || {};
            mostrarAlerta(res.error || 'No se pudo eliminar el ingrediente.', 'warning');
        });
    });

    $('#buscarIngrediente').on('input', cargarIngredientes);

    function actualizarSelectorRecetas() {
        const $sel = $('#selectorRecetaRelacion');
        const actual = $sel.val();
        $sel.empty();

        if (!catalogoRecetas.length) {
            $sel.append($('<option value="">').text('-- No existen recetas --'));
            $('#resumenRecetaRelacion').addClass('d-none');
            $('#tablaRelaciones tbody').empty();
            return;
        }

        catalogoRecetas.forEach(function (r) {
            $sel.append($('<option>').val(r.receta_id).text(`#${r.receta_id} - ${r.nombre}`));
        });

        if (actual && $sel.find(`option[value="${actual}"]`).length) {
            $sel.val(actual);
        }

        const seleccionada = $sel.val();
        if (seleccionada) {
            cargarRelacionesReceta(seleccionada);
        }
    }

    function actualizarSelectorIngredientes() {
        const $sel = $('#rel_ingrediente');
        const actual = $sel.val();
        $sel.empty();

        if (!catalogoIngredientes.length) {
            $sel.append($('<option value="">').text('-- Sin ingredientes --'));
            return;
        }

        $sel.append($('<option value="">').text('-- Seleccione un ingrediente --'));
        catalogoIngredientes.forEach(function (ing) {
            $sel.append(
                $('<option>')
                    .val(ing.ingrediente_id)
                    .attr('data-unidad', ing.unidad)
                    .text(`${ing.nombre} (${ing.calorias} kcal / ${ing.cantidad} ${ing.unidad})`)
            );
        });

        if (actual) {
            $sel.val(actual);
        }
    }

    $('#rel_ingrediente').on('change', function () {
        const unidad = $(this).find(':selected').data('unidad');
        if (unidad) {
            $('#rel_unidad').val(unidad);
        }
    });

    function cargarRelacionesReceta(recetaId) {
        if (!recetaId) return;

        $.getJSON('api/relaciones.php', { receta_id: recetaId })
            .done(function (data) {
                const r = data.receta;
                $('#resumenRecetaRelacion').removeClass('d-none');
                $('#resumenNombre').text(r.nombre);
                $('#resumenMeta').text(`Preparación: ${r.tiempo_preparacion} min · Dificultad: ${r.dificultad}`);
                $('#resumenCalorias').text(Number(data.total_calorias).toFixed(1) + ' kcal totales');

                const $tbody = $('#tablaRelaciones tbody').empty();
                if (!data.ingredientes.length) {
                    $tbody.append(
                        $('<tr>').append(
                            $('<td colspan="5" class="text-center text-muted py-4">').text('Esta receta aún no tiene ingredientes asignados.')
                        )
                    );
                    return;
                }

                data.ingredientes.forEach(function (item) {
                    const $tr = $('<tr>').attr('data-id', item.id).append(
                        $('<td class="fw-semibold">').text(item.ingrediente_nombre),
                        $('<td>').text(`${Number(item.cantidad_usada).toFixed(2)} ${item.unidad_usada}`),
                        $('<td class="text-muted small">').text(item.notas || '—'),
                        $('<td>').text(Number(item.calorias_aportadas).toFixed(1) + ' kcal'),
                        $('<td class="text-end">').append(
                            $('<button type="button" class="btn btn-sm btn-outline-danger btn-quitar-relacion">').text('Quitar')
                        )
                    );
                    $tbody.append($tr);
                });
            })
            .fail(function () {
                mostrarAlerta('No se pudieron cargar los ingredientes de la receta.', 'danger');
            });
    }

    $('#selectorRecetaRelacion').on('change', function () {
        cargarRelacionesReceta($(this).val());
    });

    $('#formRelacion').on('submit', function (e) {
        e.preventDefault();
        const $form = $(this);
        limpiarErrores($form);

        const recetaId = $('#selectorRecetaRelacion').val();
        if (!recetaId) {
            mostrarAlerta('Primero debe crear y seleccionar una receta.', 'warning');
            return;
        }

        const payload = $form.serialize() + '&receta_id=' + encodeURIComponent(recetaId);
        const $btn = $('#btnAgregarRelacion').prop('disabled', true);

        $.ajax({
            url: 'api/relaciones.php',
            method: 'POST',
            data: payload,
            dataType: 'json'
        })
        .done(function (res) {
            mostrarAlerta(res.mensaje || 'Ingrediente asignado.', 'success');
            $form[0].reset();
            cargarRelacionesReceta(recetaId);
            cargarRecetas();
            cargarIngredientes();
        })
        .fail(function (xhr) {
            const res = xhr.responseJSON || {};
            if (res.errores) {
                mostrarErrores($form, res.errores);
            } else {
                mostrarAlerta(res.error || 'No se pudo asignar el ingrediente.', 'danger');
            }
        })
        .always(function () {
            $btn.prop('disabled', false);
        });
    });

    $('#tablaRelaciones').on('click', '.btn-quitar-relacion', function () {
        const relId = $(this).closest('tr').data('id');
        const recetaId = $('#selectorRecetaRelacion').val();
        if (!confirm('¿Quitar este ingrediente de la receta?')) return;

        $.ajax({
            url: 'api/relaciones.php',
            method: 'POST',
            data: { _method: 'DELETE', id: relId },
            dataType: 'json'
        })
        .done(function (res) {
            mostrarAlerta(res.mensaje || 'Ingrediente retirado.', 'info');
            cargarRelacionesReceta(recetaId);
            cargarRecetas();
            cargarIngredientes();
        })
        .fail(function (xhr) {
            const res = xhr.responseJSON || {};
            mostrarAlerta(res.error || 'Error al quitar el ingrediente.', 'danger');
        });
    });

    cargarRecetas();
    cargarIngredientes();
});
