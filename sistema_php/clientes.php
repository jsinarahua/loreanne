<?php
require __DIR__ . '/includes/bootstrap.php';
exigir_sesion();
$db = db(); $error = '';
$editar = null;
if (isset($_GET['editar'])) { $st = $db->prepare('SELECT * FROM clientes WHERE id = ?'); $st->execute([(int)$_GET['editar']]); $editar = $st->fetch() ?: null; }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validar_csrf(); exigir('clientes');
    $id = (int)($_POST['id'] ?? 0);
    $nombre = trim($_POST['nombre'] ?? ''); $tel = solo_digitos($_POST['telefono'] ?? '');
    $zona = in_array($_POST['zona'] ?? '', ZONAS, true) ? $_POST['zona'] : 'Otra zona';
    if ($nombre === '') $error = 'Escribe el nombre del cliente.';
    elseif (strlen($tel) < 9) $error = 'El teléfono debe tener al menos 9 dígitos.';
    else {
        $dup = $db->prepare('SELECT nombre FROM clientes WHERE telefono = ? AND id <> ?'); $dup->execute([$tel, $id]);
        if ($n = $dup->fetchColumn()) $error = "Ese teléfono ya pertenece a $n.";
    }
    if (!$error) {
        $datos = [$nombre, $tel, trim($_POST['direccion'] ?? ''), $zona, trim($_POST['notas'] ?? '')];
        if ($id) { $db->prepare('UPDATE clientes SET nombre=?, telefono=?, direccion=?, zona=?, notas=? WHERE id=?')->execute(array_merge($datos, [$id])); avisar('Cliente actualizado.'); }
        else { $db->prepare('INSERT INTO clientes (nombre, telefono, direccion, zona, notas) VALUES (?,?,?,?,?)')->execute($datos); avisar('Cliente registrado.'); }
        redirigir('clientes.php');
    }
    $editar = ['id' => $id, 'nombre' => $nombre, 'telefono' => $tel, 'direccion' => $_POST['direccion'] ?? '', 'zona' => $zona, 'notas' => $_POST['notas'] ?? ''];
}
$q = trim($_GET['q'] ?? '');
$st = $db->prepare('SELECT c.*, (SELECT COUNT(*) FROM pedidos p WHERE p.cliente_id = c.id) AS npedidos FROM clientes c WHERE (c.nombre LIKE ? OR c.telefono LIKE ? OR c.zona LIKE ?) ORDER BY c.nombre');
$st->execute(["%$q%", "%$q%", "%$q%"]); $filas = $st->fetchAll();
$mostrarForm = puede('clientes') && (isset($_GET['nuevo']) || $editar);
cabecera('Clientes', 'clientes', 'Registra cada cliente una sola vez y reutiliza sus datos en los pedidos.', puede('clientes') ? '<a class="btn primary" href="clientes.php?nuevo=1">Nuevo cliente</a>' : '');
if ($mostrarForm): $c = $editar ?: ['id' => 0, 'nombre' => '', 'telefono' => '', 'direccion' => '', 'zona' => 'Los Olivos', 'notas' => '']; ?>
<form method="post" class="card form" style="max-width:720px;margin-bottom:20px"><?= campo_csrf() ?><input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
  <h2><?= $c['id'] ? 'Editar cliente' : 'Nuevo cliente' ?></h2>
  <div class="f2"><label>Nombre completo<input name="nombre" value="<?= e($c['nombre']) ?>" required></label><label>Teléfono / WhatsApp<input name="telefono" inputmode="numeric" value="<?= e($c['telefono']) ?>" required></label></div>
  <div class="f2"><label>Dirección<input name="direccion" value="<?= e($c['direccion']) ?>"></label><label>Zona<select name="zona"><?php foreach (ZONAS as $z): ?><option <?= $z === $c['zona'] ? 'selected' : '' ?>><?= e($z) ?></option><?php endforeach; ?></select></label></div>
  <label>Notas<input name="notas" value="<?= e($c['notas']) ?>" placeholder="Opcional"></label>
  <?php if ($error): ?><p class="err" role="alert"><?= e($error) ?></p><?php endif; ?>
  <div class="acts"><a class="btn" href="clientes.php">Cancelar</a><button class="btn primary" type="submit">Guardar cliente</button></div></form>
<?php endif; ?>
<form method="get" class="filters"><label>Buscar<input name="q" value="<?= e($q) ?>" placeholder="Nombre, teléfono o zona"></label><div class="row"><button class="btn" type="submit">Buscar</button></div></form>
<div class="tablewrap"><table><thead><tr><th>Cliente</th><th>WhatsApp</th><th>Dirección</th><th>Zona</th><th class="r">Pedidos</th><th></th></tr></thead><tbody>
<?php foreach ($filas as $c): ?><tr><td><b><?= e($c['nombre']) ?></b><?php if ($c['notas']): ?><div class="small muted"><?= e($c['notas']) ?></div><?php endif; ?></td><td><?= e($c['telefono']) ?></td><td><?= e($c['direccion']) ?></td><td><?= e($c['zona']) ?></td><td class="r"><?= (int)$c['npedidos'] ?></td><td class="r"><?php if (puede('clientes')): ?><a class="btn sm" href="clientes.php?editar=<?= $c['id'] ?>">Editar</a><?php endif; ?></td></tr>
<?php endforeach; if (!$filas): ?><tr><td colspan="6"><div class="empty">No hay clientes que coincidan.</div></td></tr><?php endif; ?></tbody></table></div>
<?php pie();
