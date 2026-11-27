<?php
require __DIR__ . '/includes/bootstrap.php';
exigir_sesion();
$q = trim($_GET['q'] ?? ''); $est = $_GET['estado'] ?? ''; $pago = $_GET['pago'] ?? ''; $zona = $_GET['zona'] ?? '';
$desde = $_GET['desde'] ?? ''; $hasta = $_GET['hasta'] ?? '';
$where = []; $par = [];
if ($q !== '') { $where[] = '(p.codigo LIKE ? OR c.nombre LIKE ?)'; $par[] = "%$q%"; $par[] = "%$q%"; }
if ($est !== '') { $where[] = 'p.estado = ?'; $par[] = $est; }
if ($zona !== '') { $where[] = 'p.zona = ?'; $par[] = $zona; }
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $desde)) { $where[] = 'p.creado_en >= ?'; $par[] = $desde . ' 00:00:00'; }
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $hasta)) { $where[] = 'p.creado_en <= ?'; $par[] = $hasta . ' 23:59:59'; }
$sql = 'SELECT p.*, c.nombre AS cliente FROM pedidos p JOIN clientes c ON c.id = p.cliente_id' . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY p.creado_en DESC, p.id DESC';
$st = db()->prepare($sql); $st->execute($par);
$filas = [];
foreach ($st->fetchAll() as $p) {
    $p['ep'] = estado_pago($p);
    if ($pago !== '' && $p['ep'] !== $pago) continue;
    $filas[] = $p;
}
$total = (int)db()->query('SELECT COUNT(*) FROM pedidos')->fetchColumn();
$acc = puede('pedidos') ? '<a class="btn primary" href="pedido_nuevo.php">Nuevo pedido</a>' : '';
cabecera('Pedidos', 'pedidos', 'Busca por código o cliente y filtra por estado, pago, zona o fecha.', $acc);
function opciones(array $lista, string $sel): string { $h = '<option value="">Todos</option>'; foreach ($lista as $o) $h .= '<option' . ($o === $sel ? ' selected' : '') . '>' . e($o) . '</option>'; return $h; }
?>
<form method="get" class="filters">
  <label>Buscar<input name="q" value="<?= e($q) ?>" placeholder="Código o cliente"></label>
  <label>Estado del pedido<select name="estado"><?= opciones(array_merge(ESTADOS, ['Cancelado']), $est) ?></select></label>
  <label>Estado del pago<select name="pago"><?= opciones(['Pendiente', 'En verificación', 'Confirmado', 'Observado'], $pago) ?></select></label>
  <label>Zona<select name="zona"><?= opciones(ZONAS, $zona) ?></select></label>
  <label>Desde<input type="date" name="desde" value="<?= e($desde) ?>"></label>
  <label>Hasta<input type="date" name="hasta" value="<?= e($hasta) ?>"></label>
  <div class="row"><button class="btn primary" type="submit">Filtrar</button><a class="btn" href="pedidos.php">Limpiar</a></div>
</form>
<p class="small muted">Mostrando <?= count($filas) ?> de <?= $total ?> pedidos</p>
<div class="tablewrap"><table><thead><tr><th>Código</th><th>Fecha</th><th>Cliente</th><th>Zona</th><th class="r">Total</th><th>Pago</th><th>Estado</th></tr></thead><tbody>
<?php foreach ($filas as $p): ?><tr><td><a class="link" href="pedido_ver.php?id=<?= $p['id'] ?>"><?= e($p['codigo']) ?></a></td><td><?= fecha($p['creado_en']) ?></td><td><?= e($p['cliente']) ?></td><td><?= e($p['zona']) ?></td><td class="r"><?= dinero($p['total']) ?></td><td><?= chip_pago($p['ep']) ?></td><td><?= chip_estado($p['estado']) ?></td></tr>
<?php endforeach; if (!$filas): ?><tr><td colspan="7"><div class="empty">Ningún pedido coincide con los filtros.</div></td></tr><?php endif; ?>
</tbody></table></div>
<?php pie();
