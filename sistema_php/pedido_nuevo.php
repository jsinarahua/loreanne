<?php
require __DIR__ . '/includes/bootstrap.php';
exigir_sesion(); exigir('pedidos');
$db = db(); $error = '';
$clientes = $db->query('SELECT * FROM clientes ORDER BY nombre')->fetchAll();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validar_csrf();
    $cid = $_POST['cliente'] ?? ''; $zona = $_POST['zona'] ?? ''; $dir = trim($_POST['direccion'] ?? '');
    $origen = in_array($_POST['origen'] ?? '', ORIGENES, true) ? $_POST['origen'] : 'Otro';
    $items = [];
    foreach (($_POST['desc'] ?? []) as $i => $d) {
        $d = trim((string)$d); $q = (int)($_POST['cant'][$i] ?? 0); $pr = $_POST['precio'][$i] ?? '';
        if ($d === '' && $pr === '') continue;
        if ($d === '' || $q < 1 || !is_numeric($pr) || (float)$pr < 0) { $error = 'Revisa los productos: cada uno necesita nombre, cantidad y precio.'; break; }
        $items[] = [$d, $q, round((float)$pr, 2)];
    }
    if (!$error && !$cid) $error = 'Selecciona un cliente o registra uno nuevo.';
    if (!$error && !in_array($zona, ZONAS, true)) $error = 'Indica la zona de entrega.';
    if (!$error && $dir === '') $error = 'Indica la dirección de entrega.';
    if (!$error && !$items) $error = 'Agrega al menos un producto.';
    $nombreNuevo = trim($_POST['nuevo_nombre'] ?? ''); $telNuevo = solo_digitos($_POST['nuevo_tel'] ?? '');
    if (!$error && $cid === '__nuevo') {
        if ($nombreNuevo === '') $error = 'Escribe el nombre del cliente nuevo.';
        elseif (strlen($telNuevo) < 9) $error = 'El teléfono debe tener al menos 9 dígitos.';
        else {
            $dup = $db->prepare('SELECT nombre FROM clientes WHERE telefono = ?'); $dup->execute([$telNuevo]);
            if ($n = $dup->fetchColumn()) $error = "Ya existe un cliente con ese teléfono: $n. Selecciónalo en la lista.";
        }
    } elseif (!$error) {
        $ex = $db->prepare('SELECT COUNT(*) FROM clientes WHERE id = ?'); $ex->execute([(int)$cid]);
        if (!$ex->fetchColumn()) $error = 'El cliente seleccionado no existe.';
    }
    if (!$error) {
        $db->beginTransaction();
        try {
            if ($cid === '__nuevo') {
                $db->prepare('INSERT INTO clientes (nombre, telefono, direccion, zona, notas) VALUES (?,?,?,?,?)')->execute([$nombreNuevo, $telNuevo, $dir, $zona, '']);
                $cid = (int)$db->lastInsertId();
            }
            $total = array_sum(array_map(fn($i) => $i[1] * $i[2], $items));
            $db->prepare('INSERT INTO pedidos (codigo, cliente_id, origen, zona, direccion, observaciones, total, estado, creado_en) VALUES (?,?,?,?,?,?,?,?,?)')
               ->execute(['TMP' . uniqid(), (int)$cid, $origen, $zona, $dir, trim($_POST['obs'] ?? ''), $total, 'Pendiente de pago', date('Y-m-d H:i:s')]);
            $pid = (int)$db->lastInsertId();
            $codigo = 'LOR-' . str_pad((string)$pid, 4, '0', STR_PAD_LEFT);
            $db->prepare('UPDATE pedidos SET codigo = ? WHERE id = ?')->execute([$codigo, $pid]);
            $ins = $db->prepare('INSERT INTO pedido_items (pedido_id, descripcion, cantidad, precio) VALUES (?,?,?,?)');
            foreach ($items as $it) $ins->execute([$pid, $it[0], $it[1], $it[2]]);
            historial($pid, 'Pedido registrado');
            $db->commit();
            avisar("Pedido $codigo registrado");
            redirigir('pedido_ver.php?id=' . $pid);
        } catch (Throwable $ex) { $db->rollBack(); $error = 'No se pudo registrar el pedido. Inténtalo de nuevo.'; }
    }
}
cabecera('Nuevo pedido', 'pedidos', 'Registra los datos del pedido recibido por TikTok Live o WhatsApp.');
$cliJs = [];
foreach ($clientes as $c) $cliJs[$c['id']] = ['zona' => $c['zona'], 'dir' => $c['direccion']];
?>
<form method="post" class="card form" style="max-width:760px"><?= campo_csrf() ?>
  <div class="f2"><label>Cliente<select name="cliente" id="cliente"><option value="">Selecciona un cliente</option>
    <?php foreach ($clientes as $c): ?><option value="<?= $c['id'] ?>" <?= ($_POST['cliente'] ?? '') == $c['id'] ? 'selected' : '' ?>><?= e($c['nombre']) ?> · <?= e($c['telefono']) ?></option><?php endforeach; ?>
    <option value="__nuevo" <?= ($_POST['cliente'] ?? '') === '__nuevo' ? 'selected' : '' ?>>+ Registrar cliente nuevo</option></select></label>
  <label>Origen del pedido<select name="origen"><?php foreach (ORIGENES as $o): ?><option><?= e($o) ?></option><?php endforeach; ?></select></label></div>
  <div id="nuevo" class="f2 boxed" hidden><label>Nombre completo<input name="nuevo_nombre" value="<?= e($_POST['nuevo_nombre'] ?? '') ?>"></label><label>Teléfono / WhatsApp<input name="nuevo_tel" inputmode="numeric" value="<?= e($_POST['nuevo_tel'] ?? '') ?>"></label></div>
  <div class="f2"><label>Zona de entrega<select name="zona" id="zona"><option value="">Selecciona</option><?php foreach (ZONAS as $z): ?><option <?= ($_POST['zona'] ?? '') === $z ? 'selected' : '' ?>><?= e($z) ?></option><?php endforeach; ?></select></label>
  <label>Dirección de entrega<input name="direccion" id="direccion" value="<?= e($_POST['direccion'] ?? '') ?>"></label></div>
  <div class="sec"><h3>Productos</h3><div id="items">
    <?php $n = max(1, count($_POST['desc'] ?? [])); for ($i = 0; $i < $n; $i++): ?>
    <div class="irow"><input name="desc[]" placeholder="Producto" aria-label="Producto" value="<?= e($_POST['desc'][$i] ?? '') ?>"><input name="cant[]" type="number" min="1" step="1" value="<?= e($_POST['cant'][$i] ?? 1) ?>" aria-label="Cantidad"><input name="precio[]" type="number" min="0" step="0.01" placeholder="Precio" aria-label="Precio unitario" value="<?= e($_POST['precio'][$i] ?? '') ?>"><button type="button" class="quitar" aria-label="Quitar producto">×</button></div>
    <?php endfor; ?></div><div><button type="button" class="btn sm" id="agregar">Agregar producto</button></div></div>
  <div class="tot"><span>Total del pedido</span><strong id="total">S/ 0.00</strong></div>
  <label>Observaciones<input name="obs" value="<?= e($_POST['obs'] ?? '') ?>" placeholder="Opcional"></label>
  <?php if ($error): ?><p class="err" role="alert"><?= e($error) ?></p><?php endif; ?>
  <div class="acts"><a class="btn" href="pedidos.php">Cancelar</a><button class="btn primary" type="submit">Registrar pedido</button></div>
</form>
<script>
const CLIENTES = <?= json_encode($cliJs, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>;
const $ = s => document.querySelector(s);
function total() { let t = 0; document.querySelectorAll('#items .irow').forEach(r => { const i = r.querySelectorAll('input'); t += (+i[1].value || 0) * (+i[2].value || 0); }); $('#total').textContent = 'S/ ' + t.toLocaleString('es-PE', {minimumFractionDigits: 2, maximumFractionDigits: 2}); }
$('#cliente').addEventListener('change', e => { $('#nuevo').hidden = e.target.value !== '__nuevo'; const c = CLIENTES[e.target.value]; if (c) { $('#zona').value = c.zona; $('#direccion').value = c.dir; } });
$('#nuevo').hidden = $('#cliente').value !== '__nuevo';
$('#agregar').addEventListener('click', () => { const d = document.createElement('div'); d.className = 'irow'; d.innerHTML = '<input name="desc[]" placeholder="Producto" aria-label="Producto"><input name="cant[]" type="number" min="1" step="1" value="1" aria-label="Cantidad"><input name="precio[]" type="number" min="0" step="0.01" placeholder="Precio" aria-label="Precio unitario"><button type="button" class="quitar" aria-label="Quitar producto">×</button>'; $('#items').appendChild(d); d.querySelector('input').focus(); });
$('#items').addEventListener('input', total);
$('#items').addEventListener('click', e => { if (e.target.classList.contains('quitar') && document.querySelectorAll('#items .irow').length > 1) { e.target.closest('.irow').remove(); total(); } });
total();
</script>
<?php pie();
