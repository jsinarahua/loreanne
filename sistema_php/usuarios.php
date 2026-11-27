<?php
require __DIR__ . '/includes/bootstrap.php';
$yo = exigir_sesion(); exigir('usuarios');
$db = db(); $error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validar_csrf();
    if (($_POST['accion'] ?? '') === 'crear') {
        $n = trim($_POST['nombre'] ?? ''); $u = strtolower(trim($_POST['usuario'] ?? '')); $c = $_POST['clave'] ?? '';
        $rol = array_key_exists($_POST['rol'] ?? '', ROLES) ? $_POST['rol'] : 'atencion';
        $ex = $db->prepare('SELECT COUNT(*) FROM usuarios WHERE usuario = ?'); $ex->execute([$u]);
        if ($n === '' || $u === '') $error = 'Completa el nombre y el usuario.';
        elseif (strlen($c) < 6) $error = 'La contraseña debe tener al menos 6 caracteres.';
        elseif ($ex->fetchColumn()) $error = 'Ese nombre de usuario ya existe.';
        else { $db->prepare('INSERT INTO usuarios (nombre, usuario, clave_hash, rol, activo) VALUES (?,?,?,?,1)')->execute([$n, $u, password_hash($c, PASSWORD_DEFAULT), $rol]); avisar('Usuario creado.'); redirigir('usuarios.php'); }
    } elseif (($_POST['accion'] ?? '') === 'alternar') {
        $uid = (int)($_POST['usuario_id'] ?? 0);
        if ($uid !== (int)$yo['id']) { $db->prepare('UPDATE usuarios SET activo = 1 - activo WHERE id = ?')->execute([$uid]); avisar('Estado del usuario actualizado.'); }
        redirigir('usuarios.php');
    }
}
$usuarios = $db->query('SELECT * FROM usuarios ORDER BY id')->fetchAll();
cabecera('Usuarios', 'usuarios', 'Cada perfil accede solo a las acciones de su función.');
?>
<div class="tablewrap"><table><thead><tr><th>Nombre</th><th>Usuario</th><th>Perfil</th><th>Estado</th><th></th></tr></thead><tbody>
<?php foreach ($usuarios as $u): ?><tr><td><b><?= e($u['nombre']) ?></b></td><td><?= e($u['usuario']) ?></td><td><?= e(ROLES[$u['rol']] ?? $u['rol']) ?></td><td><?= $u['activo'] ? chip('Activo', 'good') : chip('Inactivo', 'mute') ?></td>
<td class="r"><?php if ((int)$u['id'] === (int)$yo['id']): ?><span class="muted small">Tu sesión</span><?php else: ?><form method="post"><?= campo_csrf() ?><input type="hidden" name="accion" value="alternar"><input type="hidden" name="usuario_id" value="<?= $u['id'] ?>"><button class="btn sm"><?= $u['activo'] ? 'Desactivar' : 'Activar' ?></button></form><?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div>
<form method="post" class="card form" style="max-width:720px;margin-top:20px"><?= campo_csrf() ?><input type="hidden" name="accion" value="crear"><h2>Nuevo usuario</h2>
  <div class="f2"><label>Nombre<input name="nombre" required value="<?= e($_POST['nombre'] ?? '') ?>"></label><label>Usuario<input name="usuario" autocomplete="off" required value="<?= e($_POST['usuario'] ?? '') ?>"></label></div>
  <div class="f2"><label>Contraseña (mínimo 6 caracteres)<input name="clave" type="password" autocomplete="new-password" required></label><label>Perfil<select name="rol"><?php foreach (ROLES as $k => $r): ?><option value="<?= $k ?>"><?= e($r) ?></option><?php endforeach; ?></select></label></div>
  <?php if ($error): ?><p class="err" role="alert"><?= e($error) ?></p><?php endif; ?><div class="acts"><button class="btn primary" type="submit">Crear usuario</button></div></form>
<div class="card" style="margin-top:20px"><h2>Permisos por perfil</h2><div class="tablewrap"><table><thead><tr><th>Acción</th><?php foreach (ROLES as $r): ?><th><?= e($r) ?></th><?php endforeach; ?></tr></thead><tbody>
<?php foreach ([['Registrar y editar pedidos y clientes', 'pedidos'], ['Registrar y confirmar pagos', 'pagos'], ['Avanzar el estado de un pedido', 'avanzar'], ['Crear y gestionar despachos', 'despachos'], ['Administrar usuarios', 'usuarios']] as [$t, $k]): ?>
<tr><td><?= e($t) ?></td><?php foreach (array_keys(ROLES) as $r): ?><td><?= in_array($k, PERMISOS[$r], true) ? 'Sí' : '—' ?></td><?php endforeach; ?></tr><?php endforeach; ?></tbody></table></div></div>
<?php pie();
