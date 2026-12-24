<?php
/* Panel Kosmostic — acciones rápidas en JSON (editor sobre la página y fotos del blog) */
declare(strict_types=1);
require __DIR__ . '/../privado/lib/admin.php';
header('Content-Type: application/json; charset=utf-8');
$responder = function (int $c, array $d): never { http_response_code($c); echo json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); exit; };
$u = usuario_actual();
if (!$u) $responder(401, ['ok' => false, 'error' => 'Su sesión se cerró. Ingrese de nuevo al panel.']);
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_ok()) $responder(403, ['ok' => false, 'error' => 'La página estuvo abierta mucho tiempo. Recárguela e intente de nuevo.']);
$accion = (string)($_POST['accion'] ?? '');
try {
    if ($accion === 'guardar') {
        $k = (string)($_POST['clave'] ?? '');
        $m = cms_campo($k);
        if (!$m) $responder(400, ['ok' => false, 'error' => 'No se encontró ese elemento.']);
        $errores = [];
        foreach (['texto', 'href', 'alt'] as $campo) {
            if (!isset($m['campos'][$campo]) || !isset($_POST[$campo . '_es'])) continue;
            if ($err = cms_guardar_campo($k, $campo, (string)$_POST[$campo . '_es'], (string)($_POST[$campo . '_en'] ?? ''), $u['usuario'])) $errores[] = $err;
        }
        if (isset($m['campos']['src']) && !empty($_FILES['archivo']['name'])) {
            if ($err = cms_guardar_campo($k, 'src', '', '', $u['usuario'], $_FILES['archivo'])) $errores[] = $err;
        }
        if ($errores) $responder(422, ['ok' => false, 'error' => implode(' ', $errores)]);
        $responder(200, ['ok' => true]);
    }
    if ($accion === 'restaurar') {
        $k = (string)($_POST['clave'] ?? '');
        if (!cms_campo($k)) $responder(400, ['ok' => false, 'error' => 'No se encontró ese elemento.']);
        foreach (['texto', 'href', 'alt', 'src'] as $campo) cms_restaurar($k, $campo, $u['usuario']);
        $responder(200, ['ok' => true]);
    }
    if ($accion === 'subir') {   // imagen dentro de un artículo del blog
        $ruta = subir_imagen($_FILES['archivo'] ?? [], 1600);
        $responder(200, ['ok' => true, 'url' => '/' . $ruta]);
    }
    $responder(400, ['ok' => false, 'error' => 'Acción no válida.']);
} catch (Throwable $ex) {
    registrar_error('api: ' . $ex->getMessage());
    $responder(500, ['ok' => false, 'error' => $ex instanceof RuntimeException ? $ex->getMessage() : 'No se pudo guardar. Intente de nuevo.']);
}
