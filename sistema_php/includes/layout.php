<?php
function cabecera(string $titulo, string $activo = '', string $subtitulo = '', string $acciones = ''): void
{
    $u = usuario_actual();
    $menu = ['inicio' => ['Inicio', 'inicio.php'], 'pedidos' => ['Pedidos', 'pedidos.php'], 'clientes' => ['Clientes', 'clientes.php'], 'despachos' => ['Despachos', 'despachos.php']];
    if (puede('usuarios')) $menu['usuarios'] = ['Usuarios', 'usuarios.php'];
    ?><!DOCTYPE html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($titulo) ?> · Loreanne</title><link rel="stylesheet" href="assets/style.css"></head><body>
<?php if ($u): ?>
<div class="shell"><aside class="side"><div class="brand"><b>Loreanne</b><span>Pedidos y despachos</span></div>
<nav class="nav" aria-label="Módulos"><?php foreach ($menu as $k => [$t, $url]): ?><a href="<?= $url ?>" <?= $k === $activo ? 'aria-current="page"' : '' ?>><?= e($t) ?></a><?php endforeach; ?></nav>
<div class="me"><div><b><?= e($u['nombre']) ?></b><span><?= e(ROLES[$u['rol']]) ?></span></div><a class="btn sm" href="logout.php">Cerrar sesión</a></div></aside>
<main class="main"><?php endif; ?>
<?php if (!empty($_SESSION['aviso'])): [$m, $t] = $_SESSION['aviso']; unset($_SESSION['aviso']); ?><div class="aviso <?= e($t) ?>" role="status"><?= e($m) ?></div><?php endif; ?>
<?php if ($u): ?><div class="head"><div><h1><?= e($titulo) ?></h1><?php if ($subtitulo): ?><p><?= e($subtitulo) ?></p><?php endif; ?></div><div class="row"><?= $acciones ?></div></div><?php endif;
}
function pie(): void
{
    if (usuario_actual()) echo '</main></div>';
    echo '</body></html>';
}
