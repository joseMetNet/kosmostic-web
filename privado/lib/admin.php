<?php
/* Kosmostic — sesión, permisos, seguridad y diseño común del panel */
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/cms.php';

if (!defined('KOS_PUBLICO')) {   // la página pública en modo edición no lleva estas cabeceras del panel
    header('X-Robots-Tag: noindex, nofollow');
    header('Cache-Control: no-store, private');
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
    header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; img-src 'self' data: blob:; media-src 'self' blob:; font-src 'self' https://fonts.gstatic.com; connect-src 'self'; frame-ancestors 'none'; base-uri 'none'; form-action 'self'; object-src 'none'");
    header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()');
}

const KOS_V = '1';
const KOS_INACTIVIDAD = 3600;        // cierra la sesión tras 1 hora sin uso
const KOS_SESION_MAX = 12 * 3600;    // y siempre a las 12 horas

function es_https(): bool {
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
}

function sesion_iniciar(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    if (es_https()) header('Strict-Transport-Security: max-age=31536000');
    session_name(es_https() ? '__Host-kos_panel' : 'kos_panel');
    session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => es_https(), 'httponly' => true, 'samesite' => 'Strict']);
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.gc_maxlifetime', (string)KOS_SESION_MAX);
    session_start();
    if (!empty($_SESSION['uid'])) {
        $t = time();
        $vencida = ($t - ($_SESSION['visto'] ?? 0)) > KOS_INACTIVIDAD || ($t - ($_SESSION['inicio'] ?? 0)) > KOS_SESION_MAX
            || !hash_equals($_SESSION['huella'] ?? '', huella());
        if ($vencida) { $_SESSION = []; session_regenerate_id(true); $_SESSION['vencida'] = 1; }
    }
    $_SESSION['visto'] = time();
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

/* Ata la sesión al navegador que inició sesión */
function huella(): string { return hash('sha256', (string)($_SERVER['HTTP_USER_AGENT'] ?? '')); }

function usuario_actual(): ?array {
    static $u = false;
    if ($u !== false) return $u;
    sesion_iniciar();
    if (empty($_SESSION['uid'])) return $u = null;
    $st = db()->prepare('SELECT id, usuario, nombre, rol, activo, sesion_version FROM usuarios WHERE id = ?');
    $st->execute([$_SESSION['uid']]);
    $x = $st->fetch();
    if (!$x || !$x['activo'] || (int)$x['sesion_version'] !== (int)($_SESSION['ver'] ?? 0)) { $_SESSION = []; session_regenerate_id(true); return $u = null; }
    return $u = $x;
}

function es_super(?array $u = null): bool { $u ??= usuario_actual(); return ($u['rol'] ?? '') === 'super'; }

function requiere_login(): array {
    $u = usuario_actual();
    if (!$u) {
        $hay = (int)db()->query('SELECT COUNT(*) FROM usuarios')->fetchColumn();
        header('Location: ' . ($hay ? 'login.php' : 'instalar.php'));
        exit;
    }
    return $u;
}

function requiere_super(): array {
    $u = requiere_login();
    if (!es_super($u)) {
        http_response_code(403);
        cabecera('Sin permiso');
        echo '<section class="caja vacio"><h1>Sin permiso</h1><p>Esta opción es solo para el administrador.</p><p><a class="btn" href="index.php">Volver al inicio</a></p></section>';
        pie(); exit;
    }
    return $u;
}

/* ---------- diseño ---------- */
function menu_panel(array $u): array {
    $borr = (int)db()->query("SELECT COUNT(*) FROM articulos WHERE estado = 'borrador'")->fetchColumn();
    $sinLeer = 0; try { $sinLeer = (int)db()->query('SELECT COUNT(*) FROM opiniones WHERE leido = 0 AND archivado = 0')->fetchColumn(); } catch (Throwable $ex) {}
    $m = ['General' => ['index.php' => ['Inicio', '⌂'], 'opiniones.php' => ['Opiniones de clientes' . ($sinLeer ? ' <i class="badge">' . $sinLeer . '</i>' : ''), '★']]];
    $m['Contenido de la página'] = [
        'visual.php' => ['Editar sobre la página', '✎'],
        'contenido.php' => ['Textos, fotos y enlaces', '▤'],
        'servicios.php' => ['Servicios', '◇'],
        'faq.php' => ['Preguntas frecuentes', '?'],
        'historial.php' => ['Historial de cambios', '↺'],
    ];
    $m['Blog'] = ['blog.php' => ['Artículos' . ($borr ? ' <i class="badge">' . $borr . '</i>' : ''), '¶'], 'articulo.php' => ['Escribir artículo', '+']];
    $m['Posicionamiento'] = ['analytics.php' => ['Google Analytics', '↗'], 'palabras.php' => ['Palabras clave e ideas', '⌕']];
    if (es_super($u)) $m['Ajustes']['usuarios.php'] = ['Usuarios', '◎'];
    $m['Ajustes']['cuenta.php'] = ['Mi cuenta', '⚙'];
    return $m;
}

function cabecera(string $titulo, string $activo = ''): void {
    $u = usuario_actual();
    echo '<!doctype html><html lang="es-CO"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<meta name="robots" content="noindex, nofollow"><title>' . e($titulo) . ' · Panel Kosmostic</title>'
        . '<link rel="icon" href="/img/favicon.png"><link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&amp;family=Space+Grotesk:wght@500;600;700&amp;display=swap" rel="stylesheet"><link rel="stylesheet" href="admin.css?v=' . KOS_V . '"><script src="admin.js?v=' . KOS_V . '" defer></script></head><body class="' . ($u ? 'con-menu' : 'sin-menu') . '">';
    if ($u) {
        echo '<aside class="lado" id="lado"><a href="index.php" class="marca"><img src="/img/blanco_lado.png" alt="Kosmostic" width="150" height="40"><span>Panel administrador</span></a><nav aria-label="Menú del panel">';
        foreach (menu_panel($u) as $grupo => $items) {
            echo '<p class="grupo">' . e($grupo) . '</p>';
            foreach ($items as $href => [$txt, $ico]) echo '<a href="' . e($href) . '"' . ($activo === $href ? ' class="on" aria-current="page"' : '') . '><span class="ico" aria-hidden="true">' . $ico . '</span><span>' . $txt . '</span></a>';
        }
        echo '</nav><div class="quien"><a href="cuenta.php"><b>' . e($u['nombre'] ?: $u['usuario']) . '</b><small>' . e(roles()[$u['rol']] ?? '') . '</small></a>'
            . '<a class="ver-sitio" href="/" target="_blank" rel="noopener">Ver la página ↗</a>'
            . '<form method="post" action="salir.php" class="salir">' . csrf_campo() . '<button type="submit">Cerrar sesión</button></form></div></aside>'
            . '<button class="abrir-menu" type="button" aria-controls="lado" aria-expanded="false">☰ Menú</button>';
    }
    echo '<main class="wrap">';
}
function pie(): void { echo '</main></body></html>'; }

function aviso(string $txt, string $tipo = 'ok'): string { return '<p class="aviso ' . $tipo . '" role="status">' . e($txt) . '</p>'; }

function csrf_campo(): string { sesion_iniciar(); return '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">'; }
function csrf_ok(): bool {
    sesion_iniciar();
    return isset($_POST['csrf']) && is_string($_POST['csrf']) && hash_equals($_SESSION['csrf'], $_POST['csrf']);
}

/* ---------- filtro de fechas común ---------- */
function rango_fechas(int|string $diasDefecto = 30): array {
    $hoy = date('Y-m-d');
    $p = (string)($_GET['periodo'] ?? '');
    $presets = [
        'hoy' => [$hoy, $hoy],
        '7' => [date('Y-m-d', strtotime('-6 days')), $hoy],
        '30' => [date('Y-m-d', strtotime('-29 days')), $hoy],
        '90' => [date('Y-m-d', strtotime('-89 days')), $hoy],
        'mes' => [date('Y-m-01'), $hoy],
        'mes_ant' => [date('Y-m-01', strtotime('first day of last month')), date('Y-m-t', strtotime('last day of last month'))],
        'anio' => [date('Y-01-01'), $hoy],
        'todo' => ['2026-01-01', $hoy],
    ];
    $ok = fn($v) => is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) && checkdate((int)substr($v, 5, 2), (int)substr($v, 8, 2), (int)substr($v, 0, 4));
    if (isset($presets[$p])) [$d, $h] = $presets[$p];
    elseif ($ok($_GET['desde'] ?? null) || $ok($_GET['hasta'] ?? null)) {
        $d = $ok($_GET['desde'] ?? null) ? $_GET['desde'] : '2026-01-01';
        $h = $ok($_GET['hasta'] ?? null) ? $_GET['hasta'] : $hoy;
        $p = 'rango';
    } else { [$d, $h] = $presets[(string)$diasDefecto] ?? $presets['30']; $p = (string)$diasDefecto; }
    if ($d > $h) [$d, $h] = [$h, $d];
    return ['desde' => $d, 'hasta' => $h, 'periodo' => $p];
}

function presets_periodo(): array {
    return ['hoy' => 'Hoy', '7' => '7 días', '30' => '30 días', '90' => '90 días', 'mes' => 'Este mes', 'mes_ant' => 'Mes pasado', 'anio' => 'Este año', 'todo' => 'Todo'];
}

/* Barra de filtros con periodos rápidos, rango libre y campos extra */
function filtro_fechas(array $r, string $extra = '', array $ocultos = []): string {
    $q = $_GET; unset($q['periodo'], $q['desde'], $q['hasta'], $q['p']);
    $h = '<form class="filtros" method="get">';
    foreach ($ocultos as $k => $v) $h .= '<input type="hidden" name="' . e($k) . '" value="' . e((string)$v) . '">';
    $h .= '<div class="periodos" role="group" aria-label="Periodo">';
    foreach (presets_periodo() as $k => $t) {
        $h .= '<a href="?' . e(http_build_query(array_merge($q, ['periodo' => $k]))) . '"' . ($r['periodo'] === (string)$k ? ' class="on" aria-current="true"' : '') . '>' . $t . '</a>';
    }
    $h .= '</div><label>Desde<input type="date" name="desde" value="' . e($r['desde']) . '"></label>'
        . '<label>Hasta<input type="date" name="hasta" value="' . e($r['hasta']) . '"></label>' . $extra
        . '<button class="btn" type="submit">Filtrar</button></form>';
    return $h;
}

/* ---------- gráficos en SVG (sin librerías ni scripts) ---------- */
function barras_svg(array $datos, string $etiqueta = '', int $alto = 190, string $clase = '', int $ancho = 760): string {
    if (!$datos || !array_sum($datos)) return '<p class="vacio">Sin datos en este periodo.</p>';
    $max = max(1, max($datos)); $n = count($datos); $paso = $ancho / $n; $bw = max(3, min(56, $paso * 0.68));
    $svg = '<svg class="graf ' . e($clase) . '" viewBox="0 0 ' . $ancho . ' ' . ($alto + 26) . '" role="img" aria-label="' . e($etiqueta) . '">';
    for ($g = 1; $g <= 3; $g++) { $y = round($alto - $alto * $g / 3, 1); $svg .= '<line x1="0" x2="' . $ancho . '" y1="' . $y . '" y2="' . $y . '" class="guia"/>'; }
    $i = 0; $cada = (int)ceil($n / 12);
    foreach ($datos as $k => $v) {
        $h = $v / $max * ($alto - 14); $x = $i * $paso + ($paso - $bw) / 2;
        $svg .= '<rect x="' . round($x, 1) . '" y="' . round($alto - $h, 1) . '" width="' . round($bw, 1) . '" height="' . round(max($h, $v ? 2 : 0), 1) . '" rx="3"><title>' . e((string)$k) . ': ' . e(num($v)) . '</title></rect>';
        if ($v && $n <= 16) $svg .= '<text class="val" x="' . round($x + $bw / 2, 1) . '" y="' . round($alto - $h - 4, 1) . '" text-anchor="middle">' . e(num($v)) . '</text>';
        if ($n <= 16 || $i % $cada === 0) $svg .= '<text x="' . round($x + $bw / 2, 1) . '" y="' . ($alto + 18) . '" text-anchor="middle">' . e((string)$k) . '</text>';
        $i++;
    }
    return $svg . '</svg>';
}

/* Lista con barra de fondo proporcional; cada fila puede llevar enlace al detalle */
function ranking(array $filas, string $vacio = 'Sin datos en este periodo.', int $dec = 0, string $sufijo = '', ?float $tope = null): string {
    if (!$filas) return '<p class="vacio">' . e($vacio) . '</p>';
    $max = $tope ?: (max(array_map(fn($f) => $f[1], $filas)) ?: 1);
    $h = '<ul class="ranking">';
    foreach ($filas as $f) {
        $txt = '<span>' . e((string)$f[0]) . '</span><b>' . num($f[1], $dec) . $sufijo . '</b>';
        $h .= '<li><i style="width:' . round($f[1] / $max * 100) . '%"></i>' . (!empty($f[2]) ? '<a class="fila" href="' . e($f[2]) . '">' . $txt . '</a>' : '<div class="fila">' . $txt . '</div>') . '</li>';
    }
    return $h . '</ul>';
}

function exportar_csv(string $nombre, array $titulos, iterable $filas): never {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $nombre . '-' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");   // para que Excel reconozca las tildes
    $limpio = fn($v) => is_string($v) && $v !== '' && in_array($v[0], ['=', '+', '-', '@', "\t", "\r"], true) ? "'" . $v : $v;
    fputcsv($out, $titulos, ';');
    foreach ($filas as $f) fputcsv($out, array_map($limpio, $f), ';');
    fclose($out);
    exit;
}

/* Reglas mínimas de contraseña; devuelve el error o '' si está bien */
function clave_debil(string $c, string $usuario = ''): string {
    if (mb_strlen($c) < 10) return 'La contraseña debe tener al menos 10 caracteres.';
    if (!preg_match('/\pL/u', $c) || !preg_match('/\d/', $c)) return 'La contraseña debe tener letras y números.';
    if ($usuario !== '' && stripos($c, $usuario) !== false) return 'La contraseña no puede contener el nombre de usuario.';
    if (preg_match('/^(kosmos|kosmostic|12345|password|contraseña|qwerty)/i', $c)) return 'Esa contraseña es muy fácil de adivinar.';
    return '';
}
