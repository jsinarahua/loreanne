<?php
require __DIR__ . '/includes/bootstrap.php';
exigir_sesion();
$db = db();
$pend = $db->query("SELECT * FROM pedidos WHERE estado = 'Pendiente de pago'")->fetchAll();
$saldo = 0.0; $atencion = [];
foreach ($pend as $p) {
    $saldo += (float)$p['total'] - total_confirmado((int)$p['id']);
    $ep = estado_pago($p);
    if ($ep === 'En verificación' || $ep === 'Observado') $atencion[] = $p + ['ep' => $ep];
}
$listos = pedidos_listos();
$porZona = [];
foreach ($listos as $p) $porZona[$p['zona']] = ($porZona[$p['zona']] ?? 0) + 1;
arsort($porZona);
$max = max(1, ...array_values($porZona ?: [1]));
$enRuta = (int)$db->query("SELECT COUNT(*) FROM pedidos WHERE estado = 'En despacho'")->fetchColumn();
$entregados = (int)$db->query("SELECT COUNT(*) FROM pedidos WHERE estado = 'Entregado'")->fetchColumn();
$costo = (float)$db->query("SELECT COALESCE(SUM(costo),0) FROM despachos WHERE estado <> 'Programado'")->fetchColumn();
$npeds = (int)$db->query("SELECT COUNT(*) FROM pedidos p JOIN despachos d ON d.id = p.despacho_id WHERE d.estado <> 'Programado' AND p.estado <> 'Cancelado'")->fetchColumn();
$acc = puede('pedidos') ? '<a class="btn primary" href="pedido_nuevo.php">Nuevo pedido</a>' : '';
cabecera('Inicio', 'inicio', 'Resumen del estado de los pedidos al ' . date('d/m/Y') . '.', $acc);
$clientes = [];
foreach ($db->query('SELECT id, nombre FROM clientes')->fetchAll() as $c) $clientes[$c['id']] = $c['nombre'];
?>
<div class="grid g4">
  <div class="card tile warn"><small>Pendientes de pago</small><strong><?= count($pend) ?></strong><span>Saldo por cobrar <?= dinero($saldo) ?></span></div>
  <div class="card tile info"><small>Listos para despachar</small><strong><?= count($listos) ?></strong><span>Sin despacho asignado</span></div>
  <div class="card tile acc"><small>En ruta</small><strong><?= $enRuta ?></strong><span>Con motorizado</span></div>
  <div class="card tile good"><small>Entregados</small><strong><?= $entregados ?></strong><span><?= $npeds ? 'Delivery promedio ' . dinero($costo / $npeds) . ' por pedido' : 'Sin despachos aún' ?></span></div>
</div>
<div class="grid g2" style="margin-top:16px">
  <div class="card"><h2>Requieren atención</h2>
  <?php if ($atencion): ?><div class="list"><?php foreach ($atencion as $p): ?>
    <div class="it"><div><a class="link" href="pedido_ver.php?id=<?= $p['id'] ?>"><?= e($p['codigo']) ?></a> <span class="muted"><?= e($clientes[$p['cliente_id']] ?? '') ?></span>
    <div class="small muted"><?= dinero($p['total']) ?> · saldo <?= dinero($p['total'] - total_confirmado((int)$p['id'])) ?></div></div><?= chip_pago($p['ep']) ?></div>
  <?php endforeach; ?></div><?php else: ?><div class="empty">No hay pagos por verificar.</div><?php endif; ?></div>
  <div class="card"><h2>Listos para despachar por zona</h2>
  <?php if ($porZona): ?><div class="bars"><?php foreach ($porZona as $z => $n): ?>
    <div class="bar"><span><?= e($z) ?></span><div><i style="width:<?= round($n / $max * 100) ?>%"></i></div><b><?= $n ?></b></div>
  <?php endforeach; ?></div><p class="small muted">Agrupar pedidos de una misma zona en un solo despacho reduce el costo de delivery.</p>
  <?php else: ?><div class="empty">No hay pedidos listos para despachar.</div><?php endif; ?></div>
</div>
<?php pie();
