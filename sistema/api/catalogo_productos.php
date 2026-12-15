<?php
require_once __DIR__ . '/../config/database.php';
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

try {
    $pdo = conectarDB();
    $productos = $pdo->query("
        SELECT p.id, p.nombre AS titulo, p.descripcion, p.precio_venta AS precio,
               p.stock_actual, p.imagen, c.nombre AS categoria_nombre, c.id AS categoria_id,
               COALESCE((SELECT SUM(v.stock_actual) FROM producto_variantes v
                         WHERE v.producto_id = p.id AND v.activo = 1), 0) AS stock_variantes,
               (SELECT MIN(v.precio_venta) FROM producto_variantes v
                WHERE v.producto_id = p.id AND v.activo = 1 AND v.stock_actual > 0) AS precio_variante_min
        FROM productos p
        LEFT JOIN categorias c ON c.id = p.categoria_id
        WHERE p.activo = 1
        ORDER BY p.nombre
    ")->fetchAll(PDO::FETCH_ASSOC);

    $resultado = array_map(function($p) {
        // El catálogo cuenta SOLO el stock de frascos completos,
        // no el de las variantes (decants).
        $stockTotal = (int)$p['stock_actual'];
        // El catálogo siempre muestra el precio del frasco completo,
        // aunque el producto tenga variantes (decants) más baratas.
        $precioMostrar = (float)$p['precio'];

        return [
            'id'          => 'prod_' . $p['id'],
            'titulo'      => $p['titulo'],
            'descripcion' => $p['descripcion'] ?? '',
            'precio'      => $precioMostrar,
            'stock'       => $stockTotal,
            'imagen'      => $p['imagen']
                ? '/arx-parfums/assets/img/productos/' . $p['imagen']
                : '/arx-parfums/assets/img/logo.jpg',
            'badge'       => ($stockTotal <= 3 && $stockTotal > 0) ? 'oferta' : '',
            'categoria'   => [
                'id'     => $p['categoria_id'] ? 'cat_' . $p['categoria_id'] : 'sin_cat',
                'nombre' => $p['categoria_nombre'] ?? 'Sin categoría',
            ],
        ];
    }, $productos);

    echo json_encode($resultado);
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}