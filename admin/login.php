<?php
/* Panel Kosmostic — ingreso */
declare(strict_types=1);
require __DIR__ . '/../privado/lib/admin.php';
sesion_iniciar();
if (usuario_actual()) { header('Location: index.php'); exit; }
if (!(int)db()->query('SELECT COUNT(*) FROM usuarios')->fetchColumn()) { header('Location: instalar.php'); exit; }
$err = '';
if (!empty($_SESSION['vencida'])) { unset($_SESSION['vencida']); $err = 'Su sesión se cerró por seguridad. Ingrese de nuevo.'; }
$usuario = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario = mb_substr(trim((string)($_POST['usuario'] ?? '')), 0, 60);
    $claveUsuario = hash('sha256', 'u|' . mb_strtolower($usuario));
    if (!csrf_ok()) $err = 'La página estuvo abierta mucho tiempo. Intente de nuevo.';
    elseif (!limite_ok('login', 5, 900) || !limite_ok('login_u', 8, 1800, $claveUsuario)) $err = 'Demasiados intentos fallidos. Espere 15 minutos e intente de nuevo.';
    else {
        $st = db()->prepare('SELECT id, usuario, clave_hash, activo, sesion_version FROM usuarios WHERE usuario = ?');
        $st->execute([$usuario]);
        $u = $st->fetch();
        // Se verifica siempre una contraseña para no revelar si el usuario existe
        $hash = $u['clave_hash'] ?? '$2y$10$1tq7OXX9BH1RWlpAYqcgAOos2.EzfJ1du0h5//K6NUxQIzeJTyP4u';
        $bien = password_verify((string)($_POST['clave'] ?? ''), $hash) && $u && $u['activo'];
        db()->prepare('INSERT INTO accesos (creado, usuario, exito, ip_hash, navegador) VALUES (?,?,?,?,?)')
            ->execute([ahora(), $usuario, $bien ? 1 : 0, ip_hash(), mb_substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 160)]);
        if ($bien) {
            if (password_needs_rehash($u['clave_hash'], PASSWORD_DEFAULT))
                db()->prepare('UPDATE usuarios SET clave_hash = ? WHERE id = ?')->execute([password_hash((string)$_POST['clave'], PASSWORD_DEFAULT), $u['id']]);
            session_regenerate_id(true);
            $_SESSION = ['uid' => (int)$u['id'], 'ver' => (int)$u['sesion_version'], 'inicio' => time(), 'visto' => time(), 'huella' => huella(), 'csrf' => bin2hex(random_bytes(32))];
            db()->prepare('UPDATE usuarios SET ultimo_acceso = ? WHERE id = ?')->execute([ahora(), $u['id']]);
            header('Location: index.php'); exit;
        }
        limite_registrar('login');
        limite_registrar('login_u', $claveUsuario);
        usleep(random_int(200000, 500000));
        $err = 'Usuario o contraseña incorrectos.';
    }
}
cabecera('Ingresar');
?>
<section class="login">
  <div class="login-arte" aria-hidden="true"><img src="/img/blanco_lado.png" alt="" width="280" height="68"><p>Te atiendo ya · Te soluciono ya</p></div>
  <div class="caja login-caja">
    <h1>Panel administrador</h1>
    <p class="sub">Ingrese con su usuario y contraseña.</p>
    <?= $err ? aviso($err, 'error') : '' ?>
    <form method="post" class="form" autocomplete="on">
      <?= csrf_campo() ?>
      <label>Usuario<input type="text" name="usuario" required autocomplete="username" autocapitalize="none" spellcheck="false" value="<?= e($usuario) ?>" autofocus></label>
      <label>Contraseña<input type="password" name="clave" required autocomplete="current-password"></label>
      <button type="submit" class="btn">Ingresar</button>
    </form>
    <p class="nota-seg">Conexión cifrada · La sesión se cierra sola tras 1 hora sin uso.</p>
  </div>
</section>
<?php pie();
