<?php
/**
 * Template PDF · Reporte de Escaneos de Unidades
 * UNA SOLA FILA DE FECHAS - sin duplicados, sin segunda fila
 * Si es una unidad: quita columnas Unidad/VIN, muestra nombre de persona (truncado)
 */

$items  = $items  ?? [];
$filtro = $filtro ?? [];

$esc = fn($v) => htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');

// Helper: truncar nombre de persona
$nombrePersona = function($nombre, $max = 25) {
    if (!$nombre || $nombre === 'Sistema') return $nombre;
    return mb_strlen($nombre, 'UTF-8') > $max 
        ? mb_substr($nombre, 0, $max, 'UTF-8') . '…' 
        : $nombre;
};

// Calcular totales
$unidadesUnicas = array_unique(array_column($items, 'id_unidad'));
$totalUnidades = count($unidadesUnicas);
$totalEscaneos = count($items);

// Rango REAL de los datos (siempre calculado de los items)
$fechas = array_filter(array_column($items, 'fecha_escaneo'));
$fechaMin = $fechas ? date('d/m/Y', strtotime(min($fechas))) : '—';
$fechaMax = $fechas ? date('d/m/Y', strtotime(max($fechas))) : '—';

// Detectar unidad única
$esUnaUnidad = ($totalUnidades === 1 && $totalEscaneos > 0);
$unidadNombre = $esUnaUnidad ? ($items[0]['id_unidad'] ?? '') : '';
$unidadVin = $esUnaUnidad ? ($items[0]['vim_unidad'] ?? '') : '';

// FECHAS A MOSTRAR: prioridad al filtro del usuario, si no hay filtro usa rango real
$tieneFiltro = !empty($filtro['desde']) || !empty($filtro['hasta']);
$desde = $tieneFiltro ? ($filtro['desde'] ?? '—') : $fechaMin;
$hasta = $tieneFiltro ? ($filtro['hasta'] ?? '—') : $fechaMax;
?>

<div class="pdf-content">

    <h1 class="pdf-titulo">Reporte de Escaneos de Unidades</h1>
    <p class="pdf-subtitulo">Generado el <?= date('d/m/Y H:i') ?></p>

    <!-- UNA SOLA CABECERA CON FECHAS - UNA SOLA FILA, SIN DUPLICADOS -->
    <div class="section-box no-break">
        <div class="section-title">
            <?= $esUnaUnidad ? 'Unidad: ' . $esc($unidadNombre) . ' (VIN: ' . $esc($unidadVin) . ')' : 'Reporte General' ?>
        </div>
        <table width="100%" cellpadding="3" cellspacing="0" style="font-size:9px;">
            <tr>
                <?php if ($esUnaUnidad): ?>
                    <td width="22%"><span class="label-min">Unidad</span><br><span class="val-text" style="font-size:11px; font-weight:900;"><?= $esc($unidadNombre) ?></span></td>
                    <td width="22%"><span class="label-min">VIN</span><br><span class="val-text" style="font-size:10px;"><?= $esc($unidadVin) ?></span></td>
                    <td width="28%"><span class="label-min">Desde</span><br><span class="val-text" style="font-size:10px;"><?= $esc($desde) ?></span></td>
                    <td width="28%"><span class="label-min">Hasta</span><br><span class="val-text" style="font-size:10px;"><?= $esc($hasta) ?></span></td>
                <?php else: ?>
                    <td width="30%"><span class="label-min">Desde</span><br><span class="val-text" style="font-size:11px;"><?= $esc($desde) ?></span></td>
                    <td width="30%"><span class="label-min">Hasta</span><br><span class="val-text" style="font-size:11px;"><?= $esc($hasta) ?></span></td>
                    <td width="20%" style="text-align:center; border-right:1px solid #e2e8f0;">
                        <span class="label-min">Total Escaneos</span><br>
                        <span class="val-text" style="font-size:14px; font-weight:900; color:#0f172a;"><?= $totalEscaneos ?></span>
                    </td>
                    <td width="20%" style="text-align:center;">
                        <span class="label-min">Unidades Únicas</span><br>
                        <span class="val-text" style="font-size:14px; font-weight:900; color:#1e40af;"><?= $totalUnidades ?></span>
                    </td>
                <?php endif; ?>
            </tr>
        </table>
    </div>

    <!-- Tabla de escaneos -->
    <div class="section-box">
        <div class="section-title">Detalle de Escaneos (<?= $totalEscaneos ?>)</div>
        <table class="items-table">
            <thead>
                <tr>
                    <?php if ($esUnaUnidad): ?>
                        <!-- UNA UNIDAD: sin Unidad ni VIN -->
                        <th width="50%">Diagnóstico / Descripción</th>
                        <th width="25%" class="text-center">Fecha</th>
                        <th width="25%">Registrado por</th>
                    <?php else: ?>
                        <!-- REPORTE GENERAL: con Unidad y VIN -->
                        <th width="12%">ID Unidad</th>
                        <th width="15%">VIN</th>
                        <th width="38%">Diagnóstico / Descripción</th>
                        <th width="15%" class="text-center">Fecha</th>
                        <th width="20%">Registrado por</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($items)): ?>
                    <tr><td colspan="<?= $esUnaUnidad ? 3 : 5 ?>" class="text-center text-muted">No se encontraron escaneos.</td></tr>
                <?php else: ?>
                    <?php foreach ($items as $e): ?>
                        <tr>
                            <?php if (!$esUnaUnidad): ?>
                                <td class="text-bold"><?= $esc($e['id_unidad'] ?? '') ?></td>
                                <td><code style="font-size:.72rem;"><?= $esc($e['vim_unidad'] ?? '—') ?></code></td>
                            <?php endif; ?>
                            <td style="font-size:8.5px;"><?= $esc($e['diagnostico'] ?? '') ?></td>
                            <td class="text-center" style="font-size:8px;"><?= !empty($e['fecha_escaneo']) ? date('d/m/Y H:i', strtotime($e['fecha_escaneo'])) : '—' ?></td>
                            <td style="font-size:7.5px;"><?= $esc($nombrePersona($e['usuario_nombre'] ?? $e['usuario_nick'] ?? 'Sistema')) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

</div>