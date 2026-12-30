<?php
/* Kosmostic: envío de correos de aviso.
   Si kos-config.php trae 'correo' => ['host' => ...], se envía por SMTP (SSL 465 o STARTTLS 587), por ejemplo
   smtp.gmail.com con una contraseña de aplicación de Google Workspace. Si no, se usa mail() del hosting. */
declare(strict_types=1);

function correo_config(): array {
    $c = kos_config()['correo'] ?? [];
    $para = array_values(array_filter((array)($c['para'] ?? ['comercial@kosmostic.com']), fn($x) => filter_var($x, FILTER_VALIDATE_EMAIL)));
    return [
        'activo' => ($c['activo'] ?? true) !== false,
        'para' => $para ?: ['comercial@kosmostic.com'],
        'de' => filter_var($c['de'] ?? '', FILTER_VALIDATE_EMAIL) ? $c['de'] : ($c['usuario'] ?? '' ?: 'notificaciones@kosmostic.com'),
        'nombre' => (string)($c['nombre'] ?? 'Página web Kosmostic'),
        'host' => (string)($c['host'] ?? ''),
        'puerto' => (int)($c['puerto'] ?? 465),
        'seguridad' => strtolower((string)($c['seguridad'] ?? 'ssl')),
        'usuario' => (string)($c['usuario'] ?? ''),
        'clave' => (string)($c['clave'] ?? ''),
    ];
}

function correo_cabecera(string $s): string { return '=?UTF-8?B?' . base64_encode($s) . '?='; }

/* Envía un correo de texto y HTML. Devuelve 'smtp', 'mail' o 'error'. */
function correo_enviar(string $asunto, string $texto, string $html, ?string $responderA = null): string {
    $c = correo_config();
    if (!$c['activo']) return 'apagado';
    $limpio = fn(string $s) => str_replace(["\r", "\n"], '', $s);
    $de = $limpio($c['de']);
    $responderA = $responderA && filter_var($responderA, FILTER_VALIDATE_EMAIL) ? $limpio($responderA) : null;
    $limite = 'kos' . bin2hex(random_bytes(8));
    $cuerpo = "--$limite\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($texto))
        . "--$limite\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($html)) . "--$limite--\r\n";
    $cab = ['From: ' . correo_cabecera($c['nombre']) . " <$de>", 'MIME-Version: 1.0', "Content-Type: multipart/alternative; boundary=\"$limite\""];
    if ($responderA) $cab[] = "Reply-To: <$responderA>";
    if ($c['host'] !== '') {
        try { smtp_enviar($c, $de, $c['para'], correo_cabecera($asunto), $cab, $cuerpo); return 'smtp'; }
        catch (Throwable $ex) { registrar_error('SMTP: ' . $ex->getMessage()); }
    }
    $ok = @mail(implode(', ', $c['para']), correo_cabecera($asunto), $cuerpo, implode("\r\n", $cab), '-f' . $de);
    if (!$ok) registrar_error('mail() no pudo enviar el aviso');
    return $ok ? 'mail' : 'error';
}

function smtp_enviar(array $c, string $de, array $para, string $asunto, array $cab, string $cuerpo): void {
    $ssl = $c['seguridad'] === 'ssl';
    $ctx = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true, 'SNI_enabled' => true]]);
    $s = @stream_socket_client(($ssl ? 'ssl://' : 'tcp://') . $c['host'] . ':' . $c['puerto'], $en, $es, 15, STREAM_CLIENT_CONNECT, $ctx);
    if (!$s) throw new RuntimeException("no conecta con {$c['host']}:{$c['puerto']} ($es)");
    stream_set_timeout($s, 15);
    $leer = function (array $esperado) use ($s): string {
        $r = '';
        while (($l = fgets($s, 1024)) !== false) { $r .= $l; if (strlen($l) < 4 || $l[3] === ' ') break; }
        if (!in_array((int)substr($r, 0, 3), $esperado, true)) throw new RuntimeException('respuesta SMTP: ' . trim($r));
        return $r;
    };
    $dec = function (string $cmd, array $esperado) use ($s, $leer): string { fwrite($s, $cmd . "\r\n"); return $leer($esperado); };
    $leer([220]);
    $yo = preg_replace('/[^a-z0-9.-]/i', '', parse_url(kos_sitio(), PHP_URL_HOST) ?: 'localhost');
    $dec("EHLO $yo", [250]);
    if (!$ssl && $c['seguridad'] === 'tls') {
        $dec('STARTTLS', [220]);
        if (!stream_socket_enable_crypto($s, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT)) throw new RuntimeException('STARTTLS falló');
        $dec("EHLO $yo", [250]);
    }
    if ($c['usuario'] !== '') {
        $dec('AUTH LOGIN', [334]); $dec(base64_encode($c['usuario']), [334]); $dec(base64_encode($c['clave']), [235]);
    }
    $dec("MAIL FROM:<$de>", [250]);
    foreach ($para as $p) $dec('RCPT TO:<' . str_replace(["\r", "\n", '<', '>'], '', $p) . '>', [250, 251]);
    $dec('DATA', [354]);
    $msg = 'Date: ' . date('r') . "\r\nTo: " . implode(', ', array_map(fn($p) => "<$p>", $para)) . "\r\nSubject: $asunto\r\nMessage-ID: <" . bin2hex(random_bytes(12)) . "@$yo>\r\n" . implode("\r\n", $cab) . "\r\n\r\n" . $cuerpo;
    $msg = preg_replace('/^\./m', '..', str_replace(["\r\n", "\n"], ["\n", "\r\n"], $msg));
    fwrite($s, $msg . "\r\n.\r\n"); $leer([250]);
    fwrite($s, "QUIT\r\n"); fclose($s);
}
