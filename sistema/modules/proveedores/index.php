<?php
require_once __DIR__ . '/../../config/config.php';
requierePermiso('proveedores');
$pdo = conectarDB();
$tituloPagina = 'Proveedores';

// Crear proveedor
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'crear') {
    $nombre = trim($_POST['nombre'] ?? '');
    if ($nombre !== '') {
        $stmt = $pdo->prepare('INSERT INTO proveedores (nombre, telefono, email, direccion, notas) VALUES (?,?,?,?,?)');
        $stmt->execute([
            $nombre,
            trim($_POST['telefono'] ?? ''),
            trim($_POST['email'] ?? ''),
            trim($_POST['direccion'] ?? ''),
            trim($_POST['notas'] ?? ''),
        ]);
        registrarLog('crear', 'proveedores', $pdo->lastInsertId(), 'Proveedor creado: ' . $nombre);
    }
    redirigir(APP_URL_BASE . '/modules/proveedores/index.php');
}

// Editar proveedor
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'editar') {
    $id = (int)$_POST['id'];
    $stmt = $pdo->prepare('UPDATE proveedores SET nombre=?, telefono=?, email=?, direccion=?, notas=? WHERE id=?');
    $stmt->execute([
        trim($_POST['nombre']),
        trim($_POST['telefono']),
        trim($_POST['email']),
        trim($_POST['direccion']),
        trim($_POST['notas']),
        $id,
    ]);
    registrarLog('editar', 'proveedores', $id, 'Proveedor editado');
    redirigir(APP_URL_BASE . '/modules/proveedores/index.php');
}

// Eliminar proveedor
if (($_GET['eliminar'] ?? '') !== '') {
    $id = (int)$_GET['eliminar'];
    // Verificar si tiene compras asociadas
    $tieneCompras = $pdo->prepare('SELECT COUNT(*) FROM compras WHERE proveedor_id = ?');
    $tieneCompras->execute([$id]);
    if ((int)$tieneCompras->fetchColumn() > 0) {
        $errorEliminar = 'No se puede eliminar: el proveedor tiene compras registradas.';
    } else {
        $pdo->prepare('DELETE FROM proveedores WHERE id = ?')->execute([$id]);
        registrarLog('eliminar', 'proveedores', $id, 'Proveedor eliminado');
        redirigir(APP_URL_BASE . '/modules/proveedores/index.php');
    }
}

// Proveedor a editar (para prellenar modal)
$editando = null;
if (($_GET['editar'] ?? '') !== '') {
    $stmt = $pdo->prepare('SELECT * FROM proveedores WHERE id = ?');
    $stmt->execute([(int)$_GET['editar']]);
    $editando = $stmt->fetch();
}

// Listar proveedores con resumen de compras y deuda
$proveedores = $pdo->query("
    SELECT p.*,
        COUNT(c.id) AS total_compras,
        COALESCE(SUM(c.total), 0) AS total_comprado,
        COALESCE(SUM(CASE WHEN c.estado_pago != 'pagada' THEN c.total - c.monto_pagado ELSE 0 END), 0) AS deuda_total
    FROM proveedores p
    LEFT JOIN compras c ON c.proveedor_id = p.id
    GROUP BY p.id
    ORDER BY p.nombre
")->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="topbar">
    <div>
        <h1>Proveedores</h1>
        <div class="topbar-sub"><?= count($proveedores) ?> proveedor(es) registrados</div>
    </div>
    <button class="btn btn-dorado" onclick="abrirModal()">+ Nuevo proveedor</button>
</div>

<div class="main-area">

    <?php if (!empty($errorEliminar)): ?>
        <div class="alerta alerta-error"><?= htmlspecialchars($errorEliminar) ?></div>
    <?php endif; ?>

    <div class="panel">
        <div class="panel-body" style="padding:0;">
            <table>
                <thead>
                    <tr>
                        <th>Nombre</th>
                        <th>Telefono</th>
                        <th>Email</th>
                        <th>Compras</th>
                        <th>Total comprado</th>
                        <th>Deuda pendiente</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$proveedores): ?>
                        <tr><td colspan="7" class="texto-secundario" style="padding:20px;">No hay proveedores registrados.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($proveedores as $p): ?>
                    <tr>
                        <td><?= htmlspecialchars($p['nombre']) ?></td>
                        <td><?= htmlspecialchars($p['telefono'] ?: '—') ?></td>
                        <td><?= htmlspecialchars($p['email'] ?: '—') ?></td>
                        <td><?= (int)$p['total_compras'] ?></td>
                        <td><?= moneda($p['total_comprado']) ?></td>
                        <td>
                            <?php if ($p['deuda_total'] > 0): ?>
                                <span class="badge badge-rojo"><?= moneda($p['deuda_total']) ?></span>
                            <?php else: ?>
                                <span class="badge badge-verde">Sin deuda</span>
                            <?php endif; ?>
                        </td>
                        <td style="text-align:right; white-space:nowrap;">
                            <a href="?editar=<?= $p['id'] ?>" class="btn btn-outline btn-sm">Editar</a>
                            <a href="<?= APP_URL_BASE ?>/modules/compras/index.php?proveedor_id=<?= $p['id'] ?>" class="btn btn-outline btn-sm">Ver compras</a>
                            <a href="?eliminar=<?= $p['id'] ?>" class="btn btn-outline btn-sm" onclick="return confirm('¿Eliminar este proveedor?')">Eliminar</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal crear / editar -->
<div id="modalProveedor" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.6); align-items:center; justify-content:center; z-index:50;">
    <div class="panel" style="width:460px; max-height:90vh; overflow-y:auto;">
        <div class="panel-header">
            <h3 id="modalTitulo">Nuevo proveedor</h3>
            <span style="cursor:pointer; color:var(--texto-secundario); font-size:20px;" onclick="cerrarModal()">&times;</span>
        </div>
        <div class="panel-body">
            <form method="POST" id="formProveedor">
                <input type="hidden" name="accion" id="formAccion" value="crear">
                <input type="hidden" name="id" id="formId" value="">
                <div class="campo">
                    <label>Nombre del proveedor</label>
                    <input type="text" name="nombre" id="fNombre" required>
                </div>
                <div class="fila-2">
                    <div class="campo">
                        <label>Telefono</label>
                        <input type="text" name="telefono" id="fTelefono">
                    </div>
                    <div class="campo">
                        <label>Email</label>
                        <input type="email" name="email" id="fEmail">
                    </div>
                </div>
                <div class="campo">
                    <label>Direccion</label>
                    <input type="text" name="direccion" id="fDireccion">
                </div>
                <div class="campo">
                    <label>Notas</label>
                    <textarea name="notas" id="fNotas" rows="2"></textarea>
                </div>
                <button class="btn btn-dorado" style="width:100%; justify-content:center;">Guardar</button>
            </form>
        </div>
    </div>
</div>

<script>
const editando = <?= $editando ? json_encode($editando) : 'null' ?>;

function abrirModal(datos = null) {
    document.getElementById('modalTitulo').textContent = datos ? 'Editar proveedor' : 'Nuevo proveedor';
    document.getElementById('formAccion').value = datos ? 'editar' : 'crear';
    document.getElementById('formId').value = datos ? datos.id : '';
    document.getElementById('fNombre').value = datos ? datos.nombre : '';
    document.getElementById('fTelefono').value = datos ? datos.telefono : '';
    document.getElementById('fEmail').value = datos ? datos.email : '';
    document.getElementById('fDireccion').value = datos ? datos.direccion : '';
    document.getElementById('fNotas').value = datos ? datos.notas : '';
    document.getElementById('modalProveedor').style.display = 'flex';
}

function cerrarModal() {
    document.getElementById('modalProveedor').style.display = 'none';
    if (window.location.search.includes('editar=')) {
        window.history.replaceState({}, '', window.location.pathname);
    }
}

if (editando) abrirModal(editando);
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
