<?php
require_once __DIR__ . '/../config/config.php';
header('Content-Type: application/json; charset=utf-8');

if (empty($_SESSION['usuario_id'])) {
    echo json_encode(['ok' => false, 'variantes' => []]);
    exit;
}

$productoId = (int)($_GET['producto_id'] ?? 0);
$pdo = conectarDB();

$stmt = $pdo->prepare('SELECT * FROM producto_variantes WHERE producto_id = ? AND activo = 1 ORDER BY nombre');
$stmt->execute([$productoId]);

echo json_encode(['ok' => true, 'variantes' => $stmt->fetchAll()]);