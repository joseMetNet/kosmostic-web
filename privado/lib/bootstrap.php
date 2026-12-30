<?php
/* Kosmostic — arranque común: configuración, base de datos y utilidades */
declare(strict_types=1);
ini_set('display_errors', '0');   // los errores van al registro del servidor, nunca a la pantalla
ini_set('log_errors', '1');

function kos_config(): array {
    static $cfg = null;
    if ($cfg !== null) return $cfg;
    // Busca kos-config.php en las carpetas de arriba (en GoDaddy el dominio puede estar en public_html/kosmostic.com):
    // lo recomendado es /home/USUARIO/kos-config.php, fuera de public_html
    $candidatos = array_filter([getenv('KOS_CONFIG') ?: null]);
    for ($d = dirname(__DIR__, 2), $i = 0; $i < 5 && $d !== dirname($d); $i++) { $d = dirname($d); $candidatos[] = $d . '/kos-config.php'; }
    $candidatos[] = dirname(__DIR__) . '/config.php';   // privado/config.php (protegido por .htaccess)
    foreach ($candidatos as $ruta) {
        if (is_file($ruta)) { $cfg = require $ruta; break; }
    }
    if (!is_array($cfg)) {
        http_response_code(500);
        exit('Falta el archivo de configuración kos-config.php. Revise la guía de instalación.');
    }
    date_default_timezone_set($cfg['zona_horaria'] ?? 'America/Bogota');
    return $cfg;
}

function db(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;
    $c = kos_config()['db'];
    $pdo = new PDO(
        'mysql:host=' . $c['host'] . ';dbname=' . $c['nombre'] . ';charset=utf8mb4',
        $c['usuario'], $c['clave'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]
    );
    $pdo->exec("SET time_zone = '" . (new DateTime())->format('P') . "'");
    kos_migrar($pdo);
    return $pdo;
}

/* Crea las tablas si no existen (no hace falta importar nada en phpMyAdmin) */
function kos_migrar(PDO $pdo): void {
    $o = ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
    // Cambios hechos desde el panel a los textos, fotos y enlaces de la página (uno por campo)
    $pdo->exec("CREATE TABLE IF NOT EXISTS ediciones (
        clave VARCHAR(40) NOT NULL,
        campo VARCHAR(20) NOT NULL,
        valor MEDIUMTEXT NOT NULL,
        valor_en MEDIUMTEXT NULL,
        actualizado DATETIME NOT NULL,
        actualizado_por VARCHAR(60) NULL,
        PRIMARY KEY (clave, campo)
    )$o");
    // Historial de cambios para poder ver y deshacer
    $pdo->exec("CREATE TABLE IF NOT EXISTS historial (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        creado DATETIME NOT NULL,
        usuario VARCHAR(60) NULL,
        clave VARCHAR(40) NOT NULL,
        campo VARCHAR(20) NOT NULL,
        antes MEDIUMTEXT NULL,
        antes_en MEDIUMTEXT NULL,
        despues MEDIUMTEXT NULL,
        INDEX (creado), INDEX (clave)
    )$o");
    $pdo->exec("CREATE TABLE IF NOT EXISTS articulos (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        slug VARCHAR(120) NOT NULL UNIQUE,
        titulo VARCHAR(160) NOT NULL,
        titulo_seo VARCHAR(160) NULL,
        descripcion VARCHAR(320) NULL,
        palabra_clave VARCHAR(120) NULL,
        categoria VARCHAR(80) NULL,
        portada VARCHAR(255) NULL,
        portada_alt VARCHAR(200) NULL,
        contenido MEDIUMTEXT NOT NULL,
        estado VARCHAR(12) NOT NULL DEFAULT 'borrador',
        publicado DATETIME NULL,
        creado DATETIME NOT NULL,
        actualizado DATETIME NULL,
        autor VARCHAR(120) NULL,
        actualizado_por VARCHAR(60) NULL,
        INDEX (estado, publicado)
    )$o");
    $pdo->exec("CREATE TABLE IF NOT EXISTS usuarios (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        usuario VARCHAR(60) NOT NULL UNIQUE,
        nombre VARCHAR(120) NULL,
        rol VARCHAR(10) NOT NULL DEFAULT 'editor',
        activo TINYINT(1) NOT NULL DEFAULT 1,
        clave_hash VARCHAR(255) NOT NULL,
        sesion_version INT UNSIGNED NOT NULL DEFAULT 1,
        creado DATETIME NOT NULL,
        ultimo_acceso DATETIME NULL
    )$o");
    $pdo->exec("CREATE TABLE IF NOT EXISTS accesos (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        creado DATETIME NOT NULL,
        usuario VARCHAR(60) NOT NULL,
        exito TINYINT(1) NOT NULL,
        ip_hash CHAR(64) NOT NULL,
        navegador VARCHAR(160) NULL,
        INDEX (creado), INDEX (usuario)
    )$o");
    $pdo->exec("CREATE TABLE IF NOT EXISTS intentos (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        tipo VARCHAR(20) NOT NULL,
        clave CHAR(64) NOT NULL,
        creado DATETIME NOT NULL,
        INDEX (tipo, clave, creado)
    )$o");
    // Opiniones y recomendaciones que dejan los visitantes en la página
    $pdo->exec("CREATE TABLE IF NOT EXISTS opiniones (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        creado DATETIME NOT NULL,
        tipo VARCHAR(40) NOT NULL,
        mensaje TEXT NOT NULL,
        estrellas TINYINT NULL,
        nps TINYINT NULL,
        correo VARCHAR(160) NULL,
        idioma CHAR(2) NOT NULL DEFAULT 'es',
        leido TINYINT(1) NOT NULL DEFAULT 0,
        archivado TINYINT(1) NOT NULL DEFAULT 0,
        nota VARCHAR(500) NULL,
        aviso VARCHAR(20) NULL,
        INDEX (creado), INDEX (leido, archivado)
    )$o");
    // 30-dic: nombre para mostrar, permiso del visitante para publicarla y si el equipo decidió mostrarla en la página
    $hay = $pdo->query("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'opiniones'")->fetchAll(PDO::FETCH_COLUMN);
    foreach (['nombre' => 'VARCHAR(80) NULL', 'cargo' => 'VARCHAR(120) NULL', 'permiso' => 'TINYINT(1) NOT NULL DEFAULT 0', 'publicada' => 'TINYINT(1) NOT NULL DEFAULT 0'] as $col => $def)
        if (!in_array($col, $hay, true)) $pdo->exec("ALTER TABLE opiniones ADD COLUMN $col $def");
    $pdo->exec("CREATE TABLE IF NOT EXISTS cache (
        clave VARCHAR(120) PRIMARY KEY,
        valor MEDIUMTEXT NOT NULL,
        expira DATETIME NOT NULL
    )$o");
}

function roles(): array { return ['super' => 'Administrador', 'editor' => 'Editor de contenido']; }
function kos_raiz(): string { return dirname(__DIR__, 2); }   // carpeta pública del sitio

/* ---------- utilidades ---------- */
function e(?string $s): string { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function num(int|float $v, int $dec = 0): string { return number_format((float)$v, $dec, ',', '.'); }
function ahora(): string { return date('Y-m-d H:i:s'); }
function ip_hash(): string {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    return hash('sha256', $ip . '|' . (kos_config()['clave_instalacion'] ?? 'kos'));
}
function kos_sitio(): string { return rtrim((string)(kos_config()['sitio'] ?? 'https://kosmostic.com'), '/'); }

/* Límite de intentos: true si aún se permite */
function limite_ok(string $tipo, int $max, int $segundos, ?string $clave = null): bool {
    $st = db()->prepare('SELECT COUNT(*) FROM intentos WHERE tipo = ? AND clave = ? AND creado > ?');
    $st->execute([$tipo, $clave ?? ip_hash(), date('Y-m-d H:i:s', time() - $segundos)]);
    return (int)$st->fetchColumn() < $max;
}
function limite_registrar(string $tipo, ?string $clave = null): void {
    db()->prepare('INSERT INTO intentos (tipo, clave, creado) VALUES (?, ?, ?)')->execute([$tipo, $clave ?? ip_hash(), ahora()]);
    if (random_int(1, 50) === 1) db()->prepare('DELETE FROM intentos WHERE creado < ?')->execute([date('Y-m-d H:i:s', time() - 2 * 86400)]);
}

/* Caché simple en la base de datos */
function cache_get(string $clave): mixed {
    $st = db()->prepare('SELECT valor FROM cache WHERE clave = ? AND expira > ?');
    $st->execute([$clave, ahora()]);
    $v = $st->fetchColumn();
    return $v === false ? null : json_decode($v, true);
}
function cache_set(string $clave, mixed $valor, int $segundos): void {
    db()->prepare('REPLACE INTO cache (clave, valor, expira) VALUES (?, ?, ?)')
        ->execute([$clave, json_encode($valor, JSON_UNESCAPED_UNICODE), date('Y-m-d H:i:s', time() + $segundos)]);
}
function cache_borrar(string $prefijo): void { db()->prepare('DELETE FROM cache WHERE clave LIKE ?')->execute([$prefijo . '%']); }

function registrar_error(string $msg): void { @error_log('[Kosmostic] ' . $msg); }

function texto_limpio(array $d, string $k, int $max): ?string {
    $v = isset($d[$k]) && is_scalar($d[$k]) ? trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', (string)$d[$k]) ?? '') : '';
    $v = mb_substr($v, 0, $max);
    return $v === '' ? null : $v;
}
