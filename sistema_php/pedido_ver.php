<?php
require __DIR__ . '/includes/bootstrap.php';
exigir_sesion();
$db = db();
$id = (int)($_GET['id'] ?? 0);
$p = pedido_por_id($id);
if (!$p) { http_response_code(404); exit('El pedido no existe.'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validar_csrf();
    $accion = $_POST['accion'] ?? '';
    $cerrado = in_array($p['estado'], ['Cancelado', 'Entregado'], true);
    switch ($accion) {
        case 'pagar':
            exigir('pagos');
            $monto = round((float)($_POST['monto'] ?? 0), 2);
            $medio = in_array($_POST['medio'] ?? '', MEDIOS, true) ? $_POST['medio'] : MEDIOS[0];
            if ($cerrado || $monto <= 0) { avisar('Indica un monto válido para el pago.', 'err'); break; }
            $db->prepare("INSERT INTO pagos (pedido_id, monto, medio, referencia, estado, registrado_por, creado_en) VALUES (?,?,?,?, 'En verificación', ?, ?)")
               ->execute([$id, $monto, $medio, trim($_POST['referencia'] ?? ''), usuario_actual()['nombre'], date('Y-m-d H:i:s')]);
            historial($id, 'Pago de ' . dinero($monto) . ' registrado (en verificación)');
            avisar('Pago registrado, pendiente de verificación.');
            break;
        case 'pago_ok':
        case 'pago_obs':
            exigir('pagos');
            $st = $db->prepare("SELECT * FROM pagos WHERE id = ? AND pedido_id = ? AND estado = 'En verificación'");
            $st->execute([(int)($_POST['pago'] ?? 0), $id]);
            if (!($pg = $st->fetch())) { avisar('Ese pago ya no está en verificación.', 'err'); break; }
            $nuevo = $accion === 'pago_ok' ? 'Confirmado' : 'Observado';
            $db->prepare('UPDATE pagos SET estado = ? WHERE id = ?')->execute([$nuevo, $pg['id']]);
            historial($id, 'Pago de ' . dinero($pg['monto']) . ($nuevo === 'Confirmado' ? ' confirmado' : ' observado'));
            if ($nuevo === 'Confirmado' && $p['estado'] === 'Pendiente de pago' && estado_pago($p) === 'Confirmado') {
                $db->prepare("UPDATE pedidos SET estado = 'Confirmado' WHERE id = ?")->execute([$id]);
                historial($id, 'Pedido confirmado: pago completo');
            }
            avisar($nuevo === 'Confirmado' ? 'Pago confirmado.' : 'Pago marcado como observado.');
            break;
        case 'avanzar':
            exigir('avanzar');
            $a = puede_avanzar($p);
            if (!$a['ok']) { avisar($a['motivo'] ?: 'No se puede avanzar el pedido.', 'err'); break; }
            $db->prepare('UPDATE pedidos SET estado = ? WHERE id = ?')->execute([$a['siguiente'], $id]);
            historial($id, 'Estado: ' . $a['siguiente']);
            avisar('Pedido en «' . $a['siguiente'] . '».');
            break;
        case 'entregar':
            exigir('avanzar');
            if ($p['estado'] !== 'En despacho') { avisar('Solo se puede entregar un pedido que está en despacho.', 'err'); break; }
            entregar_pedido($p);
            avisar('Pedido entregado.');
            break;
        case 'cancelar':
            exigir('pedidos');
            if ($cerrado || $p['estado'] === 'En despacho') { avisar('Este pedido ya no se puede cancelar.', 'err'); break; }
            $db->prepare("UPDATE pedidos SET estado = 'Cancelado', despacho_id = NULL WHERE id = ?")->execute([$id]);
            historial($id, 'Pedido cancelado');
            avisar('Pedido cancelado.');
            break;
    }
    redirigir('pedido_ver.php?id=' . $id);
}

$items = $db->prepare('SELECT * FROM pedido_items WHERE pedido_id = ? ORDER BY id'); $items->execute([$id]); $items = $items->fetchAll();
$pagos = $db->prepare('SELECT * FROM pagos WHERE pedido_id = ? ORDER BY id'); $pagos->execute([$id]); $pagos = $pagos->fetchAll();
$hist = $db->prepare('SELECT * FROM historial WHERE pedido_id = ? ORDER BY id DESC'); $hist->execute([$id]); $hist = $hist->fetchAll();
$desp = null;
if ($p['despacho_id']) {
    $st = $db->prepare('SELECT d.*, m.nombre AS motorizado FROM despachos d LEFT JOIN motorizados m ON m.id = d.motorizado_id WHERE d.id = ?');
    $st->execute([$p['despacho_id']]); $desp = $st->fetch();
}
$ep = estado_pago($p); $adv = puede_avanzar($p);
$conf = total_confirmado($id); $saldo = max(0, (float)$p['total'] - $conf);
$cerrado = in_array($p['estado'], ['Cancelado', 'Entregado'], true);
cabecera('Pedido ' . $p['codigo'], 'pedidos', 'Registrado el ' . fechahora($p['creado_en']) . ' · Origen: ' . $p['origen'], '<a class="btn" href="pedidos.php">Volver a pedidos</a>');
?>
<div class="row" style="margin-bottom:16px"><?= chip_estado($p['estado']) ?> <?= chip_pago($ep) ?></div>
<div class="grid g2">
<div class="card sec"><h3>Cliente y entrega</h3>
  <div><b><?= e($p['cliente']) ?></b> <span class="muted">· <?= e($p['telefono']) ?></span></div>
  <div><?= e($p['direccion']) ?>, <?= e($p['zona']) ?></div>
  <?php if ($p['observaciones']): ?><div class="muted small">Observaciones: <?= e($p['observaciones']) ?></div><?php endif; ?>
  <?php if ($desp): ?><div class="small">Despacho <b><?= e($desp['codigo']) ?></b> · <?= e($desp['motorizado'] ?? 'Sin motorizado') ?> · <?= chip_despacho($desp['estado']) ?></div><?php endif; ?>
</div>
<div class="card sec"><h3>Productos</h3><div class="tablewrap"><table style="min-width:360px"><thead><tr><th>Producto</th><th class="r">Cant.</th><th class="r">Precio</th><th class="r">Subtotal</th></tr></thead><tbody>
<?php foreach ($items as $i): ?><tr><td><?= e($i['descripcion']) ?></td><td class="r"><?= (int)$i['cantidad'] ?></td><td class="r"><?= dinero($i['precio']) ?></td><td class="r"><?= dinero($i['cantidad'] * $i['precio']) ?></td></tr><?php endforeach; ?>
<tr><td colspan="3" class="r"><b>Total</b></td><td class="r"><b><?= dinero($p['total']) ?></b></td></tr></tbody></table></div></div>
</div>
<div class="card sec" style="margin-top:16px"><h3>Pagos</h3>
<?php foreach ($pagos as $g): ?><div class="pay"><div><b><?= dinero($g['monto']) ?></b> · <?= e($g['medio']) ?> <span class="muted small"><?= $g['referencia'] ? '· Op. ' . e($g['referencia']) : '' ?> · <?= fechahora($g['creado_en']) ?></span></div>
  <div class="row"><?= chip_pago($g['estado']) ?>
  <?php if (puede('pagos') && $g['estado'] === 'En verificación' && $p['estado'] !== 'Cancelado'): ?>
    <form method="post"><?= campo_csrf() ?><input type="hidden" name="pago" value="<?= $g['id'] ?>"><button class="btn sm" name="accion" value="pago_ok">Confirmar</button> <button class="btn sm danger" name="accion" value="pago_obs">Observar</button></form>
  <?php endif; ?></div></div>
<?php endforeach; if (!$pagos): ?><div class="muted small">Aún no hay pagos registrados.</div><?php endif; ?>
<div class="small">Pagado y confirmado <b><?= dinero($conf) ?></b> · Saldo <b><?= dinero($saldo) ?></b></div>
<?php if (puede('pagos') && !$cerrado && $saldo > 0): ?>
<form method="post" class="f2 boxed" style="align-items:end"><?= campo_csrf() ?><input type="hidden" name="accion" value="pagar">
  <label>Monto<input name="monto" type="number" min="0.01" step="0.01" value="<?= number_format($saldo, 2, '.', '') ?>" required></label>
  <label>Medio de pago<select name="medio"><?php foreach (MEDIOS as $m): ?><option><?= e($m) ?></option><?php endforeach; ?></select></label>
  <label>N.º de operación<input name="referencia" placeholder="Opcional"></label><button class="btn" type="submit">Registrar pago</button></form>
<?php endif; ?></div>
<div class="card sec" style="margin-top:16px"><h3>Seguimiento</h3>
<form method="post" class="row"><?= campo_csrf() ?>
  <?php if (puede('avanzar') && $adv['ok']): ?><button class="btn primary" name="accion" value="avanzar">Pasar a «<?= e($adv['siguiente']) ?>»</button><?php endif; ?>
  <?php if (puede('avanzar') && $p['estado'] === 'En despacho'): ?><button class="btn primary" name="accion" value="entregar">Marcar como entregado</button><?php endif; ?>
  <?php if (puede('pedidos') && !$cerrado && $p['estado'] !== 'En despacho'): ?><button class="btn danger" name="accion" value="cancelar" onclick="return confirm('¿Cancelar el pedido <?= e($p['codigo']) ?>? Esta acción no se puede deshacer.')">Cancelar pedido</button><?php endif; ?>
</form>
<?php if ($adv['siguiente'] && !$adv['ok'] && $adv['motivo']): ?><div class="small muted"><?= e($adv['motivo']) ?></div><?php endif; ?>
<ul class="tl"><?php foreach ($hist as $h): ?><li><?= e($h['texto']) ?><small><?= fechahora($h['creado_en']) ?> · <?= e($h['usuario']) ?></small></li><?php endforeach; ?></ul></div>
<?php pie();
