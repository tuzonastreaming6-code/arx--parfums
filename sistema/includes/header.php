<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= isset($tituloPagina) ? $tituloPagina . ' · ARX Parfums' : 'ARX Parfums' ?></title>
<link rel="icon" href="<?= APP_URL_BASE ?>/assets/img/logo.jpg">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= APP_URL_BASE ?>/assets/css/estilos.css">
<link rel="stylesheet" href="<?= APP_URL_BASE ?>/assets/css/responsive.css">
</head>
<body>
<div class="app-layout">

<!-- Menu movil: el CSS los esconde en la computadora -->
<button class="menu-toggle" id="menuToggle" aria-label="Menu">&#9776;</button>
<div class="menu-backdrop" id="menuBackdrop"></div>

<?php include __DIR__ . '/sidebar.php'; ?>
<div class="contenido">