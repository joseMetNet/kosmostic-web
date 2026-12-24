<?php
/* Kosmostic — Google Analytics 4 (Data API) y Search Console con una cuenta de servicio.
   Sin librerías externas: firma el JWT con OpenSSL y llama la API con cURL. */
declare(strict_types=1);

function ga4_configurado(): bool {
    $g = kos_config()['ga4'] ?? [];
    return !empty($g['property_id']) && !empty($g['credenciales']);
}
function sc_configurado(): bool {
    $g = kos_config()['ga4'] ?? [];
    return !empty($g['search_console']) && !empty($g['credenciales']);
}

function ga4_http(string $url, string $cuerpo, array $cabeceras): array {
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $cuerpo, CURLOPT_HTTPHEADER => $cabeceras,
        CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20, CURLOPT_CONNECTTIMEOUT => 8]);
    $r = curl_exec($ch); $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); $err = curl_error($ch);
    curl_close($ch);
    if ($r === false) throw new RuntimeException('No se pudo conectar con Google: ' . $err);
    $j = json_decode((string)$r, true);
    if ($code >= 400) throw new RuntimeException('Google respondió ' . $code . ': ' . ($j['error']['message'] ?? $j['error_description'] ?? substr((string)$r, 0, 200)));
    return is_array($j) ? $j : [];
}

function ga4_token(): string {
    $t = cache_get('ga4_token2');
    if ($t) return $t;
    $ruta = kos_config()['ga4']['credenciales'];
    $cred = is_file($ruta) ? json_decode((string)file_get_contents($ruta), true) : null;
    if (empty($cred['client_email']) || empty($cred['private_key'])) throw new RuntimeException('No se encontró la llave JSON de la cuenta de servicio');
    $b64 = fn($s) => rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
    $ahora = time();
    $jwt = $b64(json_encode(['alg' => 'RS256', 'typ' => 'JWT'])) . '.' . $b64(json_encode([
        'iss' => $cred['client_email'], 'scope' => 'https://www.googleapis.com/auth/analytics.readonly https://www.googleapis.com/auth/webmasters.readonly',
        'aud' => 'https://oauth2.googleapis.com/token', 'iat' => $ahora, 'exp' => $ahora + 3600,
    ]));
    if (!openssl_sign($jwt, $firma, $cred['private_key'], OPENSSL_ALGO_SHA256)) throw new RuntimeException('No se pudo firmar con la llave de la cuenta de servicio');
    $jwt .= '.' . $b64($firma);
    $r = ga4_http('https://oauth2.googleapis.com/token', http_build_query(['grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer', 'assertion' => $jwt]), ['Content-Type: application/x-www-form-urlencoded']);
    if (empty($r['access_token'])) throw new RuntimeException('Google no entregó el permiso de acceso');
    cache_set('ga4_token2', $r['access_token'], 3000);
    return $r['access_token'];
}

function ga4_lote(array $reportes): array {
    $id = preg_replace('/\D/', '', (string)kos_config()['ga4']['property_id']);
    $r = ga4_http('https://analyticsdata.googleapis.com/v1beta/properties/' . $id . ':batchRunReports',
        json_encode(['requests' => $reportes]), ['Content-Type: application/json', 'Authorization: Bearer ' . ga4_token()]);
    $res = [];
    foreach ($r['reports'] ?? [] as $rep) {
        $filas = [];
        foreach ($rep['rows'] ?? [] as $f) $filas[] = [
            'd' => array_map(fn($x) => $x['value'] ?? '', $f['dimensionValues'] ?? []),
            'm' => array_map(fn($x) => (float)($x['value'] ?? 0), $f['metricValues'] ?? []),
        ];
        $res[] = $filas;
    }
    return $res;
}

/* Eventos que manda la página (privado/lib/cms.php, ga_etiqueta) */
function ga4_eventos(): array {
    return [
        'solicitud_asesoria' => 'Solicitudes de asesoría (formulario)',
        'clic_whatsapp' => 'Clics a WhatsApp',
        'clic_llamada' => 'Clics para llamar',
        'clic_correo' => 'Clics al correo',
        'clic_pago' => 'Clics a pagar (Wompi o Stripe)',
        'clic_zona_clientes' => 'Ingresos a la zona de clientes',
        'video_institucional' => 'Videos institucionales vistos',
        'clic_redes' => 'Clics a redes sociales',
        'clic_blog' => 'Clics a artículos del blog',
        'cambio_idioma' => 'Cambios a inglés o español',
    ];
}

/* Todas las cifras del tablero entre dos fechas (con caché de 1 hora) */
function ga4_tablero(string $desde, string $hasta): array {
    $clave = 'ga4b_' . $desde . '_' . $hasta;
    if ($c = cache_get($clave)) return $c;
    $rango = [['startDate' => $desde, 'endDate' => $hasta]];
    $dias = (int)((strtotime($hasta) - strtotime($desde)) / 86400) + 1;
    $rangoAnt = [['startDate' => date('Y-m-d', strtotime("$desde -$dias days")), 'endDate' => date('Y-m-d', strtotime("$desde -1 day"))]];
    $m = fn(...$n) => array_map(fn($x) => ['name' => $x], $n);
    $orden = fn($met) => [['metric' => ['metricName' => $met], 'desc' => true]];
    $totales = $m('activeUsers', 'newUsers', 'sessions', 'screenPageViews', 'engagementRate', 'averageSessionDuration');
    [$tot, $ant, $dia, $canal, $disp] = ga4_lote([
        ['dateRanges' => $rango, 'metrics' => $totales],
        ['dateRanges' => $rangoAnt, 'metrics' => $totales],
        ['dateRanges' => $rango, 'dimensions' => $m('date'), 'metrics' => $m('activeUsers'), 'orderBys' => [['dimension' => ['dimensionName' => 'date']]], 'limit' => 400],
        ['dateRanges' => $rango, 'dimensions' => $m('sessionDefaultChannelGroup'), 'metrics' => $m('sessions'), 'orderBys' => $orden('sessions'), 'limit' => 8],
        ['dateRanges' => $rango, 'dimensions' => $m('deviceCategory'), 'metrics' => $m('activeUsers'), 'orderBys' => $orden('activeUsers')],
    ]);
    [$ev, $ciudad, $fuente, $hora, $diaSem] = ga4_lote([
        ['dateRanges' => $rango, 'dimensions' => $m('eventName'), 'metrics' => $m('eventCount'),
         'dimensionFilter' => ['filter' => ['fieldName' => 'eventName', 'inListFilter' => ['values' => array_keys(ga4_eventos())]]]],
        ['dateRanges' => $rango, 'dimensions' => $m('city'), 'metrics' => $m('activeUsers'), 'orderBys' => $orden('activeUsers'), 'limit' => 8],
        ['dateRanges' => $rango, 'dimensions' => $m('sessionSource'), 'metrics' => $m('sessions'), 'orderBys' => $orden('sessions'), 'limit' => 8],
        ['dateRanges' => $rango, 'dimensions' => $m('hour'), 'metrics' => $m('activeUsers'), 'orderBys' => [['dimension' => ['dimensionName' => 'hour']]], 'limit' => 24],
        ['dateRanges' => $rango, 'dimensions' => $m('dayOfWeek'), 'metrics' => $m('activeUsers'), 'orderBys' => [['dimension' => ['dimensionName' => 'dayOfWeek']]], 'limit' => 7],
    ]);
    [$pais, $todosEv, $nuevosVs, $paginas] = ga4_lote([
        ['dateRanges' => $rango, 'dimensions' => $m('country'), 'metrics' => $m('activeUsers'), 'orderBys' => $orden('activeUsers'), 'limit' => 8],
        ['dateRanges' => $rango, 'dimensions' => $m('eventName'), 'metrics' => $m('eventCount'), 'orderBys' => $orden('eventCount'), 'limit' => 12],
        ['dateRanges' => $rango, 'dimensions' => $m('newVsReturning'), 'metrics' => $m('activeUsers')],
        ['dateRanges' => $rango, 'dimensions' => $m('pagePath'), 'metrics' => $m('screenPageViews'), 'orderBys' => $orden('screenPageViews'), 'limit' => 12],
    ]);
    $t = $tot[0]['m'] ?? [0, 0, 0, 0, 0, 0]; $ta = $ant[0]['m'] ?? [0, 0, 0, 0, 0, 0];
    $eventos = []; foreach ($ev as $f) $eventos[$f['d'][0]] = (int)$f['m'][0];
    $porDia = []; foreach ($dia as $f) $porDia[substr($f['d'][0], 6, 2) . '/' . substr($f['d'][0], 4, 2)] = (int)$f['m'][0];
    $porHora = array_fill_keys(array_map(fn($h) => ($h % 12 ?: 12) . ($h >= 12 ? 'pm' : 'am'), range(0, 23)), 0);
    foreach ($hora as $f) { $h = (int)$f['d'][0]; $porHora[($h % 12 ?: 12) . ($h >= 12 ? 'pm' : 'am')] = (int)$f['m'][0]; }
    $porDiaSem = array_fill_keys(['Dom', 'Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb'], 0);
    foreach ($diaSem as $f) $porDiaSem[['Dom', 'Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb'][(int)$f['d'][0]]] = (int)$f['m'][0];
    $lista = fn($filas) => array_map(fn($f) => [$f['d'][0], (int)$f['m'][0]], $filas);
    $res = [
        'usuarios' => (int)$t[0], 'nuevos' => (int)$t[1], 'sesiones' => (int)$t[2], 'vistas' => (int)$t[3],
        'interaccion' => round($t[4] * 100), 'duracion' => (int)$t[5],
        'ant' => ['usuarios' => (int)$ta[0], 'sesiones' => (int)$ta[2], 'vistas' => (int)$ta[3]],
        'eventos' => $eventos, 'por_dia' => $porDia, 'por_hora' => $porHora, 'por_dia_sem' => $porDiaSem,
        'canales' => $lista($canal), 'paises' => $lista($pais), 'todos_eventos' => $lista($todosEv), 'nuevos_vs' => $lista($nuevosVs), 'dispositivos' => $lista($disp), 'ciudades' => $lista($ciudad), 'fuentes' => $lista($fuente), 'paginas' => $lista($paginas),
        'actualizado' => ahora(),
    ];
    cache_set($clave, $res, 3600);
    return $res;
}

/* Search Console: qué buscan en Google las personas que ven o entran a la página */
function sc_consulta(string $desde, string $hasta, string $dimension = 'query', int $filas = 100): array {
    $clave = 'sc_' . $dimension . '_' . $desde . '_' . $hasta;
    if (($c = cache_get($clave)) !== null) return $c;
    $sitio = (string)kos_config()['ga4']['search_console'];
    $r = ga4_http('https://www.googleapis.com/webmasters/v3/sites/' . rawurlencode($sitio) . '/searchAnalytics/query',
        json_encode(['startDate' => $desde, 'endDate' => $hasta, 'dimensions' => [$dimension], 'rowLimit' => $filas]),
        ['Content-Type: application/json', 'Authorization: Bearer ' . ga4_token()]);
    $res = array_map(fn($f) => ['q' => $f['keys'][0] ?? '', 'clics' => (int)$f['clicks'], 'impr' => (int)$f['impressions'], 'ctr' => round($f['ctr'] * 100, 1), 'pos' => round($f['position'], 1)], $r['rows'] ?? []);
    cache_set($clave, $res, 6 * 3600);
    return $res;
}
