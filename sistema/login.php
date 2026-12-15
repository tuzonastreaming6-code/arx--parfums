<?php
require_once __DIR__ . '/config/config.php';

if (!empty($_SESSION['usuario_id'])) {
    redirigir(APP_URL_BASE . '/index.php');
}

$error = '';

// Cuántos intentos fallidos se permiten y cuánto dura el bloqueo
const LOGIN_MAX_INTENTOS   = 5;
const LOGIN_BLOQUEO_MINUTOS = 2;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario  = trim($_POST['usuario'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($usuario === '' || $password === '') {
        $error = 'Completa usuario y contraseña.';
    } else {
        $pdo = conectarDB();
        $stmt = $pdo->prepare('SELECT u.*, r.codigo AS rol_codigo, r.nombre AS rol_nombre
            FROM usuarios u JOIN roles r ON r.id = u.role_id
            WHERE u.usuario = ? AND u.activo = 1 LIMIT 1');
        $stmt->execute([$usuario]);
        $fila = $stmt->fetch();

        // ¿La cuenta está bloqueada temporalmente por intentos fallidos?
        $bloqueada = $fila
            && !empty($fila['bloqueado_hasta'])
            && strtotime($fila['bloqueado_hasta']) > time();

        if ($bloqueada) {
            $minutos = (int) ceil((strtotime($fila['bloqueado_hasta']) - time()) / 60);
            $error = 'Cuenta bloqueada por demasiados intentos. Probá de nuevo en '
                   . $minutos . ' minuto(s).';

        } elseif ($fila && password_verify($password, $fila['password'])) {
            // LOGIN CORRECTO: se reinicia el contador de intentos
            $pdo->prepare('UPDATE usuarios SET intentos_fallidos = 0, bloqueado_hasta = NULL WHERE id = ?')
                ->execute([$fila['id']]);

            // Regenerar el id de sesión evita el robo de sesión (session fixation)
            session_regenerate_id(true);

            $_SESSION['usuario_id'] = $fila['id'];
            $_SESSION['usuario_nombre'] = $fila['nombre'];
            $_SESSION['usuario_rol'] = $fila['rol_codigo'];
            $_SESSION['usuario_rol_nombre'] = $fila['rol_nombre'];
            registrarLog('login', 'usuarios', $fila['id'], 'Inicio de sesion');
            redirigir(APP_URL_BASE . '/index.php');

        } else {
            // LOGIN FALLIDO. Si el usuario existe, sumamos un intento
            // (y bloqueamos si llegó al máximo).
            if ($fila) {
                $intentos = (int) $fila['intentos_fallidos'] + 1;
                if ($intentos >= LOGIN_MAX_INTENTOS) {
                    $pdo->prepare('UPDATE usuarios
                        SET intentos_fallidos = ?, bloqueado_hasta = DATE_ADD(NOW(), INTERVAL ? MINUTE)
                        WHERE id = ?')
                        ->execute([$intentos, LOGIN_BLOQUEO_MINUTOS, $fila['id']]);
                } else {
                    $pdo->prepare('UPDATE usuarios SET intentos_fallidos = ? WHERE id = ?')
                        ->execute([$intentos, $fila['id']]);
                }
            }
            // Mensaje genérico: no revela si el usuario existe o no.
            $error = 'Usuario o contraseña incorrectos.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Iniciar sesión · ARX Parfums</title>
<link rel="icon" href="<?= APP_URL_BASE ?>/assets/img/logo.jpg">
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= APP_URL_BASE ?>/assets/css/estilos.css">
</head>
<body>
<div class="login-wrap">
    <div class="login-card">
        <img src="<?= APP_URL_BASE ?>/assets/img/logo.jpg" alt="ARX Parfums">
        <span class="marca-nombre">ARX</span>
        <span class="marca-sub">PARFUMS</span>

        <?php if ($error): ?>
            <div class="alerta alerta-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="campo">
                <label>Usuario</label>
                <input type="text" name="usuario" placeholder="admin" required autofocus>
            </div>
            <div class="campo">
                <label>Contraseña</label>
                <input type="password" name="password" placeholder="••••••••" required>
            </div>
            <button type="submit" class="btn btn-dorado" style="width:100%; justify-content:center; margin-top:6px;">
                Ingresar
            </button>
        </form>
    </div>
</div>
</body>
</html>