<?php
/* Crea el primer usuario (administrador). Se desactiva solo cuando ya existe uno. */
declare(strict_types=1);
require __DIR__ . '/../privado/lib/admin.php';
sesion_iniciar();
if ((int)db()->query('SELECT COUNT(*) FROM usuarios')->fetchColumn()) { header('Location: login.php'); exit; }
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $frase = (string)($_POST['frase'] ?? ''); $u = trim((string)($_POST['usuario'] ?? '')); $c = (string)($_POST['clave'] ?? ''); $c2 = (string)($_POST['clave2'] ?? '');
    $cfgFrase = (string)(kos_config()['clave_instalacion'] ?? '');
    if (!csrf_ok()) $err = 'La página estuvo abierta mucho tiempo. Intente de nuevo.';
    elseif (!limite_ok('instalar', 8, 900)) $err = 'Demasiados intentos. Espere 15 minutos.';
    elseif ($cfgFrase === '' || str_starts_with($cfgFrase, 'CAMBIE') || !hash_equals($cfgFrase, $frase)) { limite_registrar('instalar'); $err = 'La clave de instalación no coincide con la del archivo de configuración.'; }
    elseif (!preg_match('/^[a-zA-Z0-9._-]{3,60}$/', $u)) $err = 'El usuario debe tener entre 3 y 60 letras, números, punto o guion.';
    elseif ($m = clave_debil($c, $u)) $err = $m;
    elseif ($c !== $c2) $err = 'Las contraseñas no coinciden.';
    else {
        db()->prepare('INSERT INTO usuarios (usuario, nombre, rol, clave_hash, creado) VALUES (?, ?, ?, ?, ?)')
            ->execute([$u, mb_substr(trim((string)($_POST['nombre'] ?? '')), 0, 120) ?: null, 'super', password_hash($c, PASSWORD_DEFAULT), ahora()]);
        session_regenerate_id(true);
        $_SESSION = ['uid' => (int)db()->lastInsertId(), 'ver' => 1, 'inicio' => time(), 'visto' => time(), 'huella' => huella(), 'csrf' => bin2hex(random_bytes(32))];
        header('Location: index.php'); exit;
    }
}
cabecera('Instalación');
?>
<section class="caja login-caja solo">
  <h1>Crear el administrador</h1>
  <p class="sub">Este paso se hace una sola vez. Escriba la clave de instalación que puso en <code>kos-config.php</code>.</p>
  <?= $err ? aviso($err, 'error') : '' ?>
  <form method="post" class="form">
    <?= csrf_campo() ?>
    <label>Clave de instalación<input type="password" name="frase" required autocomplete="off"></label>
    <label>Nombre<input type="text" name="nombre" autocomplete="name" value="<?= e($_POST['nombre'] ?? '') ?>"></label>
    <label>Usuario<input type="text" name="usuario" required autocomplete="username" value="<?= e($_POST['usuario'] ?? 'admin') ?>"></label>
    <label>Contraseña (mínimo 10 caracteres, con letras y números)<input type="password" name="clave" required minlength="10" autocomplete="new-password"></label>
    <label>Repetir contraseña<input type="password" name="clave2" required minlength="10" autocomplete="new-password"></label>
    <button type="submit" class="btn">Crear usuario</button>
  </form>
</section>
<?php pie();
