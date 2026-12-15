<?php
$uri        = $_SERVER['REQUEST_URI'];
$user       = usuarioActual();
$inicial    = strtoupper(substr($user['nombre'] ?: 'A', 0, 1));
$rolNombre  = $_SESSION['usuario_rol_nombre'] ?? ucfirst($user['rol']);
$turno      = function_exists('turnoActivo') ? turnoActivo() : null;

function navItem($href, $label, $uri) {
    $activo = strpos($uri, $href) !== false ? 'activo' : '';
    return "<a href=\"" . APP_URL_BASE . $href . "\" class=\"nav-item $activo\">$label</a>";
}
?>
<aside class="sidebar">

    <!-- Marca -->
    <div class="sidebar-brand">
        <img src="<?= APP_URL_BASE ?>/assets/img/logo.jpg" alt="ARX Parfums">
        <div>
            <span class="marca-nombre">ARX</span>
            <span class="marca-sub">PARFUMS</span>
        </div>
    </div>

    

    <!-- Navegacion -->
    <nav class="nav-grupo">

        <div class="nav-titulo">Principal</div>
        <a href="<?= APP_URL_BASE ?>/index.php" class="nav-item <?= (basename($_SERVER['PHP_SELF']) === 'index.php' && strpos($uri,'modules') === false) ? 'activo' : '' ?>">
            <span class="nav-icono">◈</span> Dashboard
        </a>

        <?php if (puedeVer('ventas')): ?>
        <a href="<?= APP_URL_BASE ?>/modules/ventas/pos.php" class="nav-item <?= strpos($uri,'/ventas/') !== false ? 'activo' : '' ?>">
            <span class="nav-icono">⊕</span> Punto de venta
        </a>
        <a href="<?= APP_URL_BASE ?>/modules/cotizaciones/index.php" class="nav-item <?= strpos($uri,'/cotizaciones/') !== false ? 'activo' : '' ?>">
    <span class="nav-icono">◷</span> Cotizaciones
</a>
        <?php endif; ?>

        <?php if (puedeVer('caja')): ?>
        <a href="<?= APP_URL_BASE ?>/modules/caja/index.php" class="nav-item <?= strpos($uri,'/caja/') !== false ? 'activo' : '' ?>">
            <span class="nav-icono">◻</span> Caja
        </a>
        <?php endif; ?>

        <div class="nav-titulo">Clientes</div>

        <?php if (puedeVer('clientes')): ?>
        <a href="<?= APP_URL_BASE ?>/modules/clientes/index.php" class="nav-item <?= strpos($uri,'/clientes/') !== false ? 'activo' : '' ?>">
            <span class="nav-icono">◎</span> Clientes
        </a>
        <?php endif; ?>

        <?php if (puedeVer('cuotas')): ?>
    
        <a href="<?= APP_URL_BASE ?>/modules/cuotas/index.php" class="nav-item <?= strpos($uri,'/cuotas/') !== false ? 'activo' : '' ?>">
            <span class="nav-icono">◐</span> Cuotas
        </a>
        <?php endif; ?>

        <div class="nav-titulo">Inventario</div>

        <?php if (puedeVer('inventario') || puedeVer('inventario_ver')): ?>
        <a href="<?= APP_URL_BASE ?>/modules/inventario/index.php" class="nav-item <?= strpos($uri,'/inventario/') !== false ? 'activo' : '' ?>">
            <span class="nav-icono">◫</span> Productos
        </a>
        <?php endif; ?>

        <?php if (puedeVer('proveedores')): ?>
        <a href="<?= APP_URL_BASE ?>/modules/proveedores/index.php" class="nav-item <?= strpos($uri,'/proveedores/') !== false ? 'activo' : '' ?>">
            <span class="nav-icono">◉</span> Proveedores
        </a>
        <?php endif; ?>

        <?php if (puedeVer('compras')): ?>
        <a href="<?= APP_URL_BASE ?>/modules/compras/index.php" class="nav-item <?= strpos($uri,'/compras/') !== false ? 'activo' : '' ?>">
            <span class="nav-icono">◈</span> Compras
        </a>
        <?php endif; ?>

        <div class="nav-titulo">Negocio</div>

        <?php if (puedeVer('reportes')): ?>
        <a href="<?= APP_URL_BASE ?>/modules/reportes/index.php" class="nav-item <?= strpos($uri,'/reportes/') !== false ? 'activo' : '' ?>">
            <span class="nav-icono">◧</span> Reportes
        </a>
        <?php endif; ?>

        <?php if (puedeVer('contabilidad')): ?>
        <a href="<?= APP_URL_BASE ?>/modules/contabilidad/index.php" class="nav-item <?= strpos($uri,'/contabilidad/') !== false ? 'activo' : '' ?>">
            <span class="nav-icono">◨</span> Contabilidad
        </a>
        <?php endif; ?>

        <?php if ($user['rol'] === 'admin'): ?>
        <a href="<?= APP_URL_BASE ?>/modules/auditoria/index.php" class="nav-item <?= strpos($uri,'/auditoria/') !== false ? 'activo' : '' ?>">
            <span class="nav-icono">◬</span> Auditoría
        </a>
        <a href="<?= APP_URL_BASE ?>/modules/usuarios/index.php" class="nav-item <?= strpos($uri,'/usuarios/') !== false ? 'activo' : '' ?>">
            <span class="nav-icono">◯</span> Usuarios
        </a>
        <a href="<?= APP_URL_BASE ?>/modules/respaldo/index.php" class="nav-item <?= strpos($uri,'/respaldo/') !== false ? 'activo' : '' ?>">
            <span class="nav-icono">⤓</span> Respaldo
        </a>
        <?php endif; ?>

    </nav>

    <!-- Footer -->
    <div class="sidebar-footer">
        <div class="usuario-chip">
            <div class="usuario-avatar"><?= $inicial ?></div>
            <div>
                <div class="usuario-nombre"><?= htmlspecialchars($user['nombre']) ?></div>
                <div class="usuario-rol"><?= htmlspecialchars($rolNombre) ?></div>
            </div>
        </div>
        <a href="<?= APP_URL_BASE ?>/logout.php" class="link-salir">Cerrar sesión</a>
    </div>

</aside>