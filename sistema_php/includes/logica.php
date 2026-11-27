<?php
/** Reglas de negocio del sistema (pagos, estados y despachos). */

function pedido_por_id(int $id): ?array
{
    $st = db()->prepare('SELECT p.*, c.nombre AS cliente, c.telefono FROM pedidos p JOIN clientes c ON c.id = p.cliente_id WHERE p.id = ?');
    $st->execute([$id]);
    return $st->fetch() ?: null;
}

function total_confirmado(int $pedidoId): float
{
    $st = db()->prepare("SELECT COALESCE(SUM(monto), 0) FROM pagos WHERE pedido_id = ? AND estado = 'Confirmado'");
    $st->execute([$pedidoId]);
    return (float)$st->fetchColumn();
}

/** Estado del pago: Pendiente, En verificación, Confirmado u Observado. */
function estado_pago(array $pedido): string
{
    $total = (float)$pedido['total'];
    if ($total > 0 && total_confirmado((int)$pedido['id']) >= $total - 0.001) return 'Confirmado';
    $st = db()->prepare('SELECT estado FROM pagos WHERE pedido_id = ?');
    $st->execute([$pedido['id']]);
    $estados = $st->fetchAll(PDO::FETCH_COLUMN);
    if (in_array('En verificación', $estados, true)) return 'En verificación';
    if (in_array('Observado', $estados, true)) return 'Observado';
    return 'Pendiente';
}

function historial(int $pedidoId, string $texto): void
{
    $u = usuario_actual();
    $st = db()->prepare('INSERT INTO historial (pedido_id, texto, usuario, creado_en) VALUES (?, ?, ?, ?)');
    $st->execute([$pedidoId, $texto, $u['nombre'] ?? 'Sistema', date('Y-m-d H:i:s')]);
}

/** @return array{ok:bool,siguiente:?string,motivo:string} */
function puede_avanzar(array $pedido): array
{
    $i = array_search($pedido['estado'], ESTADOS, true);
    if ($i === false || $i >= count(ESTADOS) - 1) return ['ok' => false, 'siguiente' => null, 'motivo' => ''];
    $sig = ESTADOS[$i + 1];
    if ($pedido['estado'] === 'Pendiente de pago' && estado_pago($pedido) !== 'Confirmado')
        return ['ok' => false, 'siguiente' => $sig, 'motivo' => 'Falta confirmar el pago completo.'];
    if ($sig === 'En despacho')
        return ['ok' => false, 'siguiente' => $sig, 'motivo' => 'Pasa a «En despacho» cuando se inicia la ruta de su despacho.'];
    if ($sig === 'Entregado')
        return ['ok' => false, 'siguiente' => $sig, 'motivo' => ''];
    return ['ok' => true, 'siguiente' => $sig, 'motivo' => ''];
}

function sincronizar_despacho(?int $despachoId): void
{
    if (!$despachoId) return;
    $st = db()->prepare("SELECT estado FROM pedidos WHERE despacho_id = ? AND estado <> 'Cancelado'");
    $st->execute([$despachoId]);
    $estados = $st->fetchAll(PDO::FETCH_COLUMN);
    if ($estados && count(array_unique($estados)) === 1 && $estados[0] === 'Entregado') {
        db()->prepare("UPDATE despachos SET estado = 'Completado' WHERE id = ? AND estado = 'En ruta'")->execute([$despachoId]);
    }
}

function entregar_pedido(array $pedido): void
{
    db()->prepare("UPDATE pedidos SET estado = 'Entregado' WHERE id = ?")->execute([$pedido['id']]);
    historial((int)$pedido['id'], 'Pedido entregado');
    sincronizar_despacho($pedido['despacho_id'] ? (int)$pedido['despacho_id'] : null);
}

function pedidos_listos(): array
{
    return db()->query("SELECT p.*, c.nombre AS cliente FROM pedidos p JOIN clientes c ON c.id = p.cliente_id
        WHERE p.estado IN ('Confirmado','En preparación') AND p.despacho_id IS NULL ORDER BY p.zona, p.id")->fetchAll();
}
