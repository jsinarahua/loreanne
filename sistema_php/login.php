<?php
require __DIR__ . '/includes/bootstrap.php';
if (usuario_actual()) redirigir('inicio.php');
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validar_csrf();
    $st = db()->prepare('SELECT * FROM usuarios WHERE usuario = ?');
    $st->execute([strtolower(trim($_POST['usuario'] ?? ''))]);
    $u = $st->fetch();
    if (!$u || !password_verify($_POST['clave'] ?? '', $u['clave_hash'])) {
        $error = 'Usuario o contraseña incorrectos.';
    } elseif (!(int)$u['activo']) {
        $error = 'Este usuario está desactivado. Consulta con el administrador.';
    } else {
        session_regenerate_id(true);
        $_SESSION['uid'] = (int)$u['id'];
        redirigir('inicio.php');
    }
}
?><!DOCTYPE html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Ingresar · Loreanne</title><link rel="stylesheet" href="assets/style.css"></head><body>
<div class="login"><div class="card">
  <div><h1>Loreanne</h1><p class="muted" style="margin:4px 0 0">Gestión de pedidos y despachos</p></div>
  <form method="post" class="form"><?= campo_csrf() ?>
    <label>Usuario<input name="usuario" autocomplete="username" required autofocus value="<?= e($_POST['usuario'] ?? '') ?>"></label>
    <label>Contraseña<input name="clave" type="password" autocomplete="current-password" required></label>
    <?php if ($error): ?><p class="err" role="alert"><?= e($error) ?></p><?php endif; ?>
    <button class="btn primary" type="submit">Ingresar</button>
  </form>
  <p class="small muted">Cuentas de prueba: admin / admin123 · atencion / atencion123 · logistica / logistica123</p>
</div></div></body></html>
