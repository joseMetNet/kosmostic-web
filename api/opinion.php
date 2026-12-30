<?php
/* Kosmostic: recibe las opiniones del formulario «Recomendaciones y opiniones», las guarda y avisa por correo. */
declare(strict_types=1);
require __DIR__ . '/../privado/lib/bootstrap.php';
require __DIR__ . '/../privado/lib/correo.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
$responder = function (int $cod, array $d): never { http_response_code($cod); echo json_encode($d, JSON_UNESCAPED_UNICODE); exit; };
if ($_SERVER['REQUEST_METHOD'] !== 'POST') $responder(405, ['ok' => false]);

$d = json_decode((string)file_get_contents('php://input', false, null, 0, 20000), true);
if (!is_array($d)) $d = $_POST;
if (!empty($d['web'])) $responder(200, ['ok' => true]);   // campo trampa: lo llenan los robots

$tipos = ['Recomendación', 'Felicitación', 'Sugerencia', 'Queja o reclamo', 'Otro'];
$tipo = texto_limpio($d, 'tipo', 40) ?? '';
$mensaje = texto_limpio($d, 'mensaje', 3000) ?? '';
$estrellas = isset($d['estrellas']) && $d['estrellas'] !== '' ? (int)$d['estrellas'] : null;
$nps = isset($d['nps']) && $d['nps'] !== '' ? (int)$d['nps'] : null;
$correo = texto_limpio($d, 'correo', 160) ?? '';
$idioma = ($d['idioma'] ?? '') === 'en' ? 'en' : 'es';
$nombre = texto_limpio($d, 'nombre', 80) ?? '';
$cargo = texto_limpio($d, 'cargo', 120) ?? '';
$permiso = !empty($d['publicar']) ? 1 : 0;

if (!in_array($tipo, $tipos, true)) $responder(422, ['ok' => false, 'error' => 'tipo']);
if (mb_strlen($mensaje) < 2) $responder(422, ['ok' => false, 'error' => 'mensaje']);
if ($estrellas !== null && ($estrellas < 1 || $estrellas > 5)) $estrellas = null;
if ($nps !== null && ($nps < 0 || $nps > 10)) $nps = null;
if ($correo !== '' && !filter_var($correo, FILTER_VALIDATE_EMAIL)) $responder(422, ['ok' => false, 'error' => 'correo']);
if (empty($d['autoriza'])) $responder(422, ['ok' => false, 'error' => 'autoriza']);
if ($permiso && mb_strlen($nombre) < 2) $responder(422, ['ok' => false, 'error' => 'nombre']);

try {
    if (!limite_ok('opinion', 6, 3600)) $responder(429, ['ok' => false, 'error' => 'limite']);
    limite_registrar('opinion');
    db()->prepare('INSERT INTO opiniones (creado, tipo, mensaje, estrellas, nps, correo, idioma, nombre, cargo, permiso) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
        ->execute([ahora(), $tipo, $mensaje, $estrellas, $nps, $correo ?: null, $idioma, $nombre ?: null, $cargo ?: null, $permiso]);
    $id = (int)db()->lastInsertId();
} catch (Throwable $ex) {
    registrar_error('opinion: ' . $ex->getMessage());
    $responder(500, ['ok' => false]);
}

// Aviso por correo (si falla, la opinión ya quedó guardada en el panel)
$panel = kos_sitio() . '/admin/opiniones.php?ver=' . $id;
$est = $estrellas ? str_repeat('★', $estrellas) . str_repeat('☆', 5 - $estrellas) . " ($estrellas/5)" : 'Sin calificar';
$filas = [['Nombre', $nombre ? $nombre . ($cargo ? ' · ' . $cargo : '') : 'No lo dejó'], ['¿Se puede publicar?', $permiso ? 'Sí, autorizó mostrarla en la página' : 'No'], ['Tipo', $tipo], ['Calificación', $est], ['Probabilidad de recomendarlos', $nps !== null ? "$nps/10" : '—'], ['Correo', $correo ?: 'No lo dejó'], ['Idioma', $idioma === 'en' ? 'Inglés' : 'Español']];
$texto = "Nueva opinión en kosmostic.com\n\n" . implode("\n", array_map(fn($f) => $f[0] . ': ' . $f[1], $filas)) . "\n\nMensaje:\n$mensaje\n\nVerla en el panel: $panel\n";
$html = '<div style="font-family:Arial,sans-serif;font-size:15px;color:#0e1630;max-width:560px">'
    . '<h2 style="margin:0 0 12px;font-size:20px">Nueva opinión en kosmostic.com</h2>'
    . '<table style="border-collapse:collapse;width:100%">' . implode('', array_map(fn($f) => '<tr><td style="padding:6px 10px 6px 0;color:#4a5578;white-space:nowrap">' . e($f[0]) . '</td><td style="padding:6px 0"><b>' . e($f[1]) . '</b></td></tr>', $filas)) . '</table>'
    . '<p style="margin:16px 0 6px;color:#4a5578">Mensaje</p><div style="background:#f2f6fb;border-radius:10px;padding:12px 14px;white-space:pre-wrap">' . e($mensaje) . '</div>'
    . '<p style="margin:20px 0"><a href="' . e($panel) . '" style="background:#00cdec;color:#03101f;text-decoration:none;font-weight:bold;padding:10px 18px;border-radius:999px">Ver en el panel</a></p>'
    . ($correo ? '<p style="color:#4a5578;font-size:13px">Si responde este correo, la respuesta le llega a ' . e($correo) . '.</p>' : '') . '</div>';
$via = correo_enviar('Nueva opinión en la página: ' . $tipo, $texto, $html, $correo ?: null);
try { db()->prepare('UPDATE opiniones SET aviso = ? WHERE id = ?')->execute([$via, $id]); } catch (Throwable $ex) {}

$responder(200, ['ok' => true]);
