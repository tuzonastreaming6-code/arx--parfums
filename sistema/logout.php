<?php
require_once __DIR__ . '/config/config.php';
if (!empty($_SESSION['usuario_id'])) {
    registrarLog('logout', 'usuarios', $_SESSION['usuario_id'], 'Cierre de sesion');
}
$_SESSION = [];
session_destroy();
redirigir(APP_URL_BASE . '/login.php');
