<?php
$instId = $instId ?? inst_actual();
$instNombreFull = 'Institución #' . $instId;
try {
    $row = \App\Core\Database::getConnection()
        ->query("SELECT nombre FROM table_instituciones WHERE id_institucion = " . (int)$instId)
        ->fetch();
    if ($row && !empty($row['nombre'])) $instNombreFull = $row['nombre'];
} catch (\Throwable $e) {}
$instNombreCorto = inst_nombre_corto($instNombreFull);
?>

<div class="page-header">
    <div>
        <h2 class="page-title">
            Escaneo de Unidades
            <span class="badge badge-info" style="font-size:.7rem; vertical-align:middle;"
                  title="<?= e($instNombreFull) ?>">
                <?= e($instNombreCorto) ?>
            </span>
        </h2>
        <p class="page-subtitle">Registro de escaneos de motor y diagnóstico de unidades</p>
    </div>
    <div style="display:flex; gap:.5rem; flex-wrap:wrap;">
        <button id="btnGenerarPdfEscaneo" class="btn btn-primary">
            <?= icon_tag('file-text', 'file-text', 'w-4 h-4') ?>
            <span>Generar PDF</span>
        </button>
        <a href="<?= base_url('flota/i/' . (int)$instId) ?>" class="btn btn-ghost">
            <?= icon_tag('arrow-left', 'arrow-left', 'w-4 h-4') ?>
            <span>Volver a Flota</span>
        </a>
    </div>
</div>

<!-- ============================================ -->
<!-- SECCIÓN FORMULARIO (colapsable)               -->
<!-- ============================================ -->
<section id="seccionForm" class="card form-section collapsed">
    <header class="form-section-header" id="toggleForm">
        <div class="form-section-title">
            <span id="formSectionIconWrap">
                <?= icon_tag('cpu', 'cpu', 'w-5 h-5') ?>
            </span>
            <div>
                <h3 id="formSectionTitle">Nuevo Escaneo</h3>
                <p id="formSectionSubtitle" class="form-section-subtitle">
                    Registra el diagnóstico del escaneo de motor
                </p>
            </div>
        </div>
        <button type="button" class="form-section-toggle" id="btnToggleForm" title="Mostrar/Ocultar">
            <?= icon_tag('chevron-down', 'chevron-down', 'w-5 h-5') ?>
        </button>
    </header>

    <div class="form-section-body" id="formSectionBody">
        <form id="formEscaneo" novalidate>
            <input type="hidden" name="id_escaneo" id="id_escaneo">

            <div class="form-grid">
                <div class="form-group">
                    <label>Unidad <span class="req">*</span></label>
                    <div id="wrapFlota"></div>
                    <input type="hidden" name="id_flota" id="id_flota">
                    <span class="error" data-error="id_flota"></span>
                </div>
                <div class="form-group">
                    <label>Fecha del Escaneo <span class="req">*</span></label>
                    <input type="datetime-local" name="fecha_escaneo" id="fecha_escaneo" required>
                </div>
            </div>

            <div class="form-group" style="margin-top:1rem;">
                <label>Diagnóstico / Descripción <span class="req">*</span></label>
                <textarea name="diagnostico" id="diagnostico" rows="5" required
                          placeholder="Diagnóstico del mecánico, reporte del scanner o descripción de lo realizado a la unidad..."></textarea>
                <span class="error" data-error="diagnostico"></span>
            </div>

            <div class="form-actions">
                <button type="button" id="btnCancelar" class="btn btn-ghost">
                    <?= icon_tag('x', 'x', 'w-4 h-4') ?>
                    <span>Cancelar</span>
                </button>
                <button type="submit" id="btnGuardar" class="btn btn-primary">
                    <?= icon_tag('save', 'save', 'w-4 h-4') ?>
                    <span class="btn-text">Guardar</span>
                </button>
            </div>
        </form>
    </div>
</section>

<!-- ============================================ -->
<!-- TABLA PRINCIPAL                              -->
<!-- ============================================ -->
<div class="card">
    <div class="dt-toolbar">
        <div class="dt-toolbar-left">
            <span class="dt-toolbar-label">Mostrar</span>
            <select id="filtroLimit" class="filter-select" style="min-width:70px;">
                <option value="5">5</option>
                <option value="10" selected>10</option>
                <option value="25">25</option>
                <option value="50">50</option>
                <option value="100">100</option>
            </select>
            <span class="dt-toolbar-label">registros</span>
        </div>

        <div class="dt-toolbar-right" style="gap:.5rem; flex-wrap:wrap;">
            <div id="wrapFiltroFlota" style="min-width:200px;"></div>
            <input type="hidden" id="filtroFlota">

            <input type="date" id="filtroDesde" class="filter-select" style="min-width:140px;" title="Desde">
            <input type="date" id="filtroHasta" class="filter-select" style="min-width:140px;" title="Hasta">
            <button type="button" id="btnLimpiar" class="btn btn-ghost btn-sm">
                <?= icon_tag('x', 'x', 'w-4 h-4') ?>
                <span>Limpiar</span>
            </button>
            <div class="filter-search" style="min-width:240px;">
                <span class="filter-search-icon"><?= icon_tag('search', 'search', 'w-4 h-4') ?></span>
                <input type="text" id="filtroBuscar" placeholder="Buscar unidad, diagnóstico, usuario...">
            </div>
        </div>
    </div>

    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>ID Unidad</th>
                    <th>VIN</th>
                    <th>Diagnóstico</th>
                    <th class="text-center">Fecha</th>
                    <th>Registrado por</th>
                    <th class="text-right">Acciones</th>
                </tr>
            </thead>
            <tbody id="tbodyEscaneo">
                <tr><td colspan="6" class="dt-loading">Cargando...</td></tr>
            </tbody>
        </table>
    </div>

    <div class="dt-footer">
        <div class="dt-info">
            Mostrando <strong id="startEscaneo">0</strong>–<strong id="endEscaneo">0</strong>
            de <strong id="totalEscaneo">0</strong> registros
        </div>
        <div class="dt-pagination" id="paginationEscaneo"></div>
    </div>
</div>

<!-- ============================================ -->
<!-- MODAL GENÉRICO                                -->
<!-- ============================================ -->
<div id="modalGenerico" class="modal-backdrop">
    <div class="modal" style="max-width:520px;">
        <div class="modal-header">
            <h3 id="modalGenericoTitle">Acción</h3>
            <button type="button" class="modal-close" onclick="cerrarModalGenerico()">&times;</button>
        </div>
        <div class="modal-body" id="modalGenericoBody" style="padding:1.5rem;"></div>
        <div class="modal-footer" style="padding:1rem 1.5rem;">
            <button type="button" class="btn btn-ghost" onclick="cerrarModalGenerico()">Cancelar</button>
            <button type="button" class="btn btn-primary" id="modalGenericoOk">Confirmar</button>
        </div>
    </div>
</div>

<script>
    window.SITGO_BASE = "<?= BASE_URL ?>";
    window.SITGO_INST = <?= (int)($instId ?? 1) ?>;
</script>