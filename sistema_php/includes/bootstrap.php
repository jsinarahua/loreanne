<?php
declare(strict_types=1);
session_start();
date_default_timezone_set('America/Lima');
require __DIR__ . '/../config/PDO_loreanne.php';

const ZONAS = ['Los Olivos', 'Comas', 'San Martín de Porres', 'Independencia', 'Puente Piedra', 'Carabayllo', 'Callao', 'Lima Centro', 'Otra zona'];
const ORIGENES = ['TikTok Live', 'WhatsApp', 'Otro'];
const MEDIOS = ['Yape', 'Plin', 'Transferencia bancaria', 'Efectivo'];
const ESTADOS = ['Pendiente de pago', 'Confirmado', 'En preparación', 'En despacho', 'Entregado'];
const ROLES = ['admin' => 'Administrador', 'atencion' => 'Atención de pedidos', 'logistica' => 'Logística y despacho'];
const PERMISOS = [
    'admin'     => ['pedidos', 'pagos', 'clientes', 'despachos', 'usuarios', 'avanzar'],
    'atencion'  => ['pedidos', 'pagos', 'clientes', 'avanzar'],
    'logistica' => ['despachos', 'avanzar'],
];

function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function dinero($n): string { return 'S/ ' . number_format((float)$n, 2, '.', ','); }
function fecha(?string $s): string { return $s ? date('d/m/Y', strtotime($s)) : ''; }
function fechahora(?string $s): string { return $s ? date('d/m H:i', strtotime($s)) : ''; }
function redirigir(string $url): void { header('Location: ' . $url); exit; }
function avisar(string $msg, string $tipo = 'ok'): void { $_SESSION['aviso'] = [$msg, $tipo]; }

function usuario_actual(): ?array
{
    static $u = false;
    if ($u === false) {
        $u = null;
        if (!empty($_SESSION['uid'])) {
            $st = db()->prepare('SELECT * FROM usuarios WHERE id = ? AND activo = 1');
            $st->execute([$_SESSION['uid']]);
            $u = $st->fetch() ?: null;
        }
    }
    return $u;
}
function exigir_sesion(): array
{
    $u = usuario_actual();
    if (!$u) redirigir('login.php');
    return $u;
}
function puede(string $accion): bool
{
    $u = usuario_actual();
    return $u && in_array($accion, PERMISOS[$u['rol']] ?? [], true);
}
function exigir(string $accion): void
{
    if (!puede($accion)) { http_response_code(403); exit('No tienes permiso para realizar esta acción.'); }
}
function csrf(): string
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}
function campo_csrf(): string { return '<input type="hidden" name="csrf" value="' . e(csrf()) . '">'; }
function validar_csrf(): void
{
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(400);
        exit('Solicitud no válida. Vuelve a cargar la página e inténtalo de nuevo.');
    }
}
function solo_digitos(string $s): string { return preg_replace('/\D/', '', $s) ?? ''; }

function chip(string $texto, string $clase): string { return '<span class="chip ' . $clase . '">' . e($texto) . '</span>'; }
function chip_estado(string $e): string
{
    $m = ['Pendiente de pago' => 'warn', 'Confirmado' => 'info', 'En preparación' => 'teal', 'En despacho' => 'acc', 'Entregado' => 'good', 'Cancelado' => 'mute'];
    return chip($e, $m[$e] ?? 'mute');
}
function chip_pago(string $e): string
{
    $m = ['Pendiente' => 'mute', 'En verificación' => 'warn', 'Confirmado' => 'good', 'Observado' => 'bad'];
    return chip($e, $m[$e] ?? 'mute');
}
function chip_despacho(string $e): string
{
    $m = ['Programado' => 'mute', 'En ruta' => 'acc', 'Completado' => 'good'];
    return chip($e, $m[$e] ?? 'mute');
}

require __DIR__ . '/logica.php';
require __DIR__ . '/layout.php';
