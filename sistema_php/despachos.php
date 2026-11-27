<?php
require __DIR__ . '/includes/bootstrap.php';
exigir_sesion();
$db = db(); $error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validar_csrf(); exigir('despachos');
    $accion = $_POST['accion'] ?? ''; $did = (int)($_POST['despacho'] ?? 0);
    $st = $db->prepare('SELECT * FROM despachos WHERE id = ?'); $st->execute([$did]); $d = $st->fetch();
    $pedidosDe = function (int $did) use ($db) { $s = $db->prepare('SELECT * FROM pedidos WHERE despacho_id = ?'); $s->execute([$did]); return $s->fetchAll(); };
    if ($accion === 'crear') {
        $zona = $_POST['zona'] ?? ''; $ids = array_map('intval', $_POST['pedidos'] ?? []);
        $costo = $_POST['costo'] ?? '';
        if (!$ids) $error = 'Selecciona al menos un pedido.';
        elseif (!is_numeric($costo) || (float)$costo < 0) $error = 'Indica el costo del delivery.';
        else {
            $db->beginTransaction();
            try {
                $db->prepare("INSERT INTO despachos (codigo, zona, motorizado_id, fecha, costo, estado, creado_en) VALUES (?,?,?,?,?, 'Programado', ?)")
                   ->execute(['TMP' . uniqid(), $zona, (int)($_POST['motorizado'] ?? 0) ?: null, $_POST['fecha'] ?: date('Y-m-d'), round((float)$costo, 2), date('Y-m-d H:i:s')]);
                $nid = (int)$db->lastInsertId(); $cod = 'DSP-' . str_pad((string)$nid, 3, '0', STR_PAD_LEFT);
                $db->prepare('UPDATE despachos SET codigo = ? WHERE id = ?')->execute([$cod, $nid]);
                $up = $db->prepare("UPDATE pedidos SET despacho_id = ? WHERE id = ? AND zona = ? AND despacho_id IS NULL AND estado IN ('Confirmado','En preparación')");
                foreach ($ids as $pid) { $up->execute([$nid, $pid, $zona]); if ($up->rowCount()) historial($pid, 'Asignado al despacho ' . $cod); }
                $db->commit(); avisar("Despacho $cod creado."); redirigir('despachos.php');
            } catch (Throwable $ex) { $db->rollBack(); $error = 'No se pudo crear el despacho.'; }
        }
    } elseif ($accion === 'iniciar' && $d && $d['estado'] === 'Programado') {
        $db->prepare("UPDATE despachos SET estado = 'En ruta' WHERE id = ?")->execute([$did]);
        foreach ($pedidosDe($did) as $p) { $db->prepare("UPDATE pedidos SET estado = 'En despacho' WHERE id = ?")->execute([$p['id']]); historial((int)$p['id'], 'En despacho (' . $d['codigo'] . ')'); }
        avisar('Ruta iniciada.'); redirigir('despachos.php');
    } elseif ($accion === 'completar' && $d && $d['estado'] === 'En ruta') {
        foreach ($pedidosDe($did) as $p) if ($p['estado'] === 'En despacho') { $db->prepare("UPDATE pedidos SET estado = 'Entregado' WHERE id = ?")->execute([$p['id']]); historial((int)$p['id'], 'Pedido entregado'); }
        $db->prepare("UPDATE despachos SET estado = 'Completado' WHERE id = ?")->execute([$did]);
        avisar('Despacho completado.'); redirigir('despachos.php');
    } elseif ($accion === 'cancelar' && $d && $d['estado'] === 'Programado') {
        foreach ($pedidosDe($did) as $p) historial((int)$p['id'], 'Despacho ' . $d['codigo'] . ' cancelado');
        $db->prepare('UPDATE pedidos SET despacho_id = NULL WHERE despacho_id = ?')->execute([$did]);
        $db->prepare('DELETE FROM despachos WHERE id = ?')->execute([$did]);
        avisar('Despacho cancelado.'); redirigir('despachos.php');
    } elseif ($accion === 'motorizado') {
        $n = trim($_POST['nombre'] ?? ''); $t = solo_digitos($_POST['telefono'] ?? '');
        if ($n === '' || strlen($t) < 9) { avisar('Escribe el nombre y un teléfono de 9 dígitos.', 'err'); }
        else { $db->prepare('INSERT INTO motorizados (nombre, telefono) VALUES (?,?)')->execute([$n, $t]); avisar('Motorizado agregado.'); }
        redirigir('despachos.php');
    }
}
$listos = pedidos_listos(); $grupos = [];
foreach ($listos as $p) $grupos[$p['zona']][] = $p;
$motor = $db->query('SELECT * FROM motorizados ORDER BY nombre')->fetchAll();
$despachos = $db->query('SELECT d.*, m.nombre AS motorizado FROM despachos d LEFT JOIN motorizados m ON m.id = d.motorizado_id ORDER BY d.id DESC')->fetchAll();
$zonaSel = $_GET['zona'] ?? '';
$puedeDesp = puede('despachos');
cabecera('Despachos', 'despachos', 'Agrupa pedidos por zona, asigna un motorizado y sigue cada entrega.');
if ($puedeDesp && $zonaSel && isset($grupos[$zonaSel])): ?>
<form method="post" class="card form" style="max-width:720px;margin-bottom:20px"><?= campo_csrf() ?><input type="hidden" name="accion" value="crear"><input type="hidden" name="zona" value="<?= e($zonaSel) ?>">
  <h2>Nuevo despacho · <?= e($zonaSel) ?></h2>
  <div class="f2"><label>Motorizado<select name="motorizado"><?php foreach ($motor as $m): ?><option value="<?= $m['id'] ?>"><?= e($m['nombre']) ?></option><?php endforeach; ?></select></label>
  <label>Fecha de entrega<input type="date" name="fecha" value="<?= date('Y-m-d') ?>" required></label></div>
  <label>Costo del delivery (S/)<input type="number" name="costo" min="0" step="0.01" placeholder="0.00" required></label>
  <div class="sec"><h3>Pedidos a incluir</h3><?php foreach ($grupos[$zonaSel] as $p): ?>
    <label class="check"><input type="checkbox" name="pedidos[]" value="<?= $p['id'] ?>" checked> <span><?= e($p['codigo']) ?> · <?= e($p['cliente']) ?> <span class="muted">· <?= e($p['direccion']) ?> · <?= dinero($p['total']) ?></span></span></label><?php endforeach; ?></div>
  <?php if ($error): ?><p class="err" role="alert"><?= e($error) ?></p><?php endif; ?>
  <div class="acts"><a class="btn" href="despachos.php">Cancelar</a><button class="btn primary" type="submit">Crear despacho</button></div></form>
<?php endif; ?>
<div class="card" style="margin-bottom:16px"><h2>Listos para despachar</h2>
<?php if ($grupos): ?><div class="grid g2" style="gap:12px"><?php foreach ($grupos as $z => $ps): ?>
  <div class="card dcard" style="padding:12px"><header><h3><?= e($z) ?></h3><?= chip(count($ps) . (count($ps) === 1 ? ' pedido' : ' pedidos'), 'info') ?></header>
  <div class="list"><?php foreach ($ps as $p): ?><div class="it"><span><a class="link" href="pedido_ver.php?id=<?= $p['id'] ?>"><?= e($p['codigo']) ?></a> <span class="muted"><?= e($p['cliente']) ?></span></span><span class="small"><?= dinero($p['total']) ?></span></div><?php endforeach; ?></div>
  <?php if ($puedeDesp): ?><a class="btn sm" href="despachos.php?zona=<?= urlencode($z) ?>">Crear despacho para esta zona</a><?php endif; ?></div>
<?php endforeach; ?></div><?php else: ?><div class="empty">No hay pedidos confirmados esperando despacho.</div><?php endif; ?></div>
<h2 style="margin:20px 0 12px;font-size:20px">Despachos registrados</h2>
<div class="grid g2"><?php foreach ($despachos as $d):
    $s = $db->prepare('SELECT p.*, c.nombre AS cliente FROM pedidos p JOIN clientes c ON c.id = p.cliente_id WHERE p.despacho_id = ? ORDER BY p.id'); $s->execute([$d['id']]); $ps = $s->fetchAll(); ?>
  <div class="card dcard"><header><div><h3><?= e($d['codigo']) ?> · <?= e($d['zona']) ?></h3>
    <div class="kv"><span>Motorizado <b><?= e($d['motorizado'] ?? 'Sin asignar') ?></b></span><span>Fecha <b><?= fecha($d['fecha']) ?></b></span><span>Costo <b><?= dinero($d['costo']) ?></b></span><span>Por pedido <b><?= $ps ? dinero($d['costo'] / count($ps)) : '—' ?></b></span></div></div><?= chip_despacho($d['estado']) ?></header>
  <div class="list"><?php foreach ($ps as $p): ?><div class="it"><span><a class="link" href="pedido_ver.php?id=<?= $p['id'] ?>"><?= e($p['codigo']) ?></a> <span class="muted"><?= e($p['cliente']) ?></span></span><?= chip_estado($p['estado']) ?></div><?php endforeach; if (!$ps): ?><div class="empty">Sin pedidos.</div><?php endif; ?></div>
  <?php if ($puedeDesp && $d['estado'] === 'Programado'): ?><form method="post" class="acts"><?= campo_csrf() ?><input type="hidden" name="despacho" value="<?= $d['id'] ?>"><button class="btn sm danger" name="accion" value="cancelar">Cancelar despacho</button><button class="btn sm primary" name="accion" value="iniciar">Iniciar ruta</button></form><?php endif; ?>
  <?php if ($puedeDesp && $d['estado'] === 'En ruta'): ?><form method="post" class="acts"><?= campo_csrf() ?><input type="hidden" name="despacho" value="<?= $d['id'] ?>"><button class="btn sm primary" name="accion" value="completar">Completar despacho</button></form><?php endif; ?></div>
<?php endforeach; if (!$despachos): ?><div class="card empty">Aún no hay despachos.</div><?php endif; ?></div>
<div class="card" style="margin-top:16px"><h2>Motorizados</h2><div class="list"><?php foreach ($motor as $m): ?><div class="it"><b><?= e($m['nombre']) ?></b><span class="muted"><?= e($m['telefono']) ?></span></div><?php endforeach; ?></div>
<?php if ($puedeDesp): ?><form method="post" class="f2" style="margin-top:12px;align-items:end"><?= campo_csrf() ?><input type="hidden" name="accion" value="motorizado"><label>Nombre<input name="nombre" required></label><label>Teléfono<input name="telefono" inputmode="numeric" required></label><button class="btn" type="submit">Agregar motorizado</button></form><?php endif; ?></div>
<?php pie();
