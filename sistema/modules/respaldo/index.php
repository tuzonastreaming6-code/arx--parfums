<?php
/**
 * ARX PARFUMS - Respaldo de la base de datos (pantalla del admin)
 *
 * Reutiliza tools/backup.php (que ya genera el .sql y lo guarda).
 * Como la carpeta tools/ esta bloqueada por .htaccess, el admin
 * llega al backup desde aca: entra por el menu y aprieta descargar.
 */

require_once __DIR__ . '/../../config/config.php';
requiereLogin();

// Solo el administrador puede generar respaldos.
if (($_SESSION['usuario_rol'] ?? '') !== 'admin') {
    http_response_code(403);
    exit('Solo el administrador puede generar respaldos.');
}

// Si vino con ?descargar=1, delega en el script de backup, que se
// encarga de generar el .sql, guardarlo en /backups y descargarlo.
if (isset($_GET['descargar'])) {
    require __DIR__ . '/../../tools/backup.php';
    exit;
}

// Contar y ubicar el ultimo respaldo, solo para mostrar info.
$carpeta = __DIR__ . '/../../backups';
$archivos = glob($carpeta . '/arx_parfums_*.sql') ?: [];
$cantidad = count($archivos);
$ultimo   = null;
if ($archivos) {
    usort($archivos, fn($a, $b) => filemtime($b) <=> filemtime($a));
    $ultimo = [
        'nombre' => basename($archivos[0]),
        'fecha'  => date('d/m/Y H:i', filemtime($archivos[0])),
        'peso'   => round(filesize($archivos[0]) / 1024, 1),
    ];
}

$tituloPagina = 'Respaldo';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="topbar">
    <div>
        <h1>Respaldo</h1>
        <div class="topbar-sub">Copia de seguridad de todos los datos</div>
    </div>
</div>

<div class="main-area">

    <div class="panel">
        <div class="panel-header"><h3>Descargar copia de seguridad</h3></div>
        <div class="panel-body">
            <p class="texto-2" style="margin-bottom:18px; line-height:1.7;">
                Genera un archivo con <strong>todos los datos del sistema</strong>
                (ventas, clientes, cuotas, inventario, caja). Al descargarlo,
                guardá el archivo en un lugar seguro y distinto a esta computadora:
                por ejemplo Google Drive, un correo, o un pendrive. Así, si algún
                día se rompe la base, podés recuperar todo.
            </p>

            <a href="?descargar=1" class="btn btn-dorado btn-lg">
                ⬇ Descargar respaldo ahora
            </a>
        </div>
    </div>

    <div class="panel">
        <div class="panel-header"><h3>Último respaldo</h3></div>
        <div class="panel-body">
            <?php if ($ultimo): ?>
                <p style="margin-bottom:6px;">
                    <strong><?= htmlspecialchars($ultimo['nombre']) ?></strong>
                </p>
                <p class="texto-2">
                    Generado el <?= htmlspecialchars($ultimo['fecha']) ?>
                    · <?= $ultimo['peso'] ?> KB
                    · <?= $cantidad ?> respaldo(s) guardado(s) en total
                </p>
            <?php else: ?>
                <p class="texto-2">Todavía no se generó ningún respaldo.</p>
            <?php endif; ?>
        </div>
    </div>

    <div class="panel">
        <div class="panel-header"><h3>Importante</h3></div>
        <div class="panel-body">
            <p class="texto-2" style="line-height:1.7;">
                Este respaldo guarda la <strong>base de datos</strong>. Las
                <strong>fotos de los productos</strong> viven aparte, en la carpeta
                <code>assets/img/productos/</code>. Cada tanto conviene copiar
                también esa carpeta, para no perder las imágenes.
            </p>
        </div>
    </div>

</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>