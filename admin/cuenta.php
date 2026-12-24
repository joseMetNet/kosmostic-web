<?php
/* Panel Kosmostic — mi cuenta: cambiar contraseña y cerrar otras sesiones */
declare(strict_types=1);
require __DIR__ . '/../privado/lib/admin.php';
$u = requiere_login();
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $st = db()->prepare('SELECT clave_hash FROM usuarios WHERE id = ?'); $st->execute([$u['id']]);
    $n = (string)($_POST['nueva'] ?? '');
    if (!csrf_ok()) $msg = aviso('La página estuvo abierta mucho tiempo. Intente de nuevo.', 'error');
    elseif (!limite_ok('clave', 6, 900)) $msg = aviso('Demasiados intentos. Espere 15 minutos.', 'error');
    elseif (!password_verify((string)($_POST['actual'] ?? ''), (string)$st->fetchColumn())) { limite_registrar('clave'); $msg = aviso('La contraseña actual no es correcta.', 'error'); }
    elseif ($m = clave_debil($n, $u['usuario'])) $msg = aviso($m, 'error');
    elseif ($n !== ($_POST['nueva2'] ?? '')) $msg = aviso('Las contraseñas no coinciden.', 'error');
    else {
        // Cambiar la contraseña cierra las sesiones abiertas en otros equipos
        db()->prepare('UPDATE usuarios SET clave_hash = ?, sesion_version = sesion_version + 1 WHERE id = ?')->execute([password_hash($n, PASSWORD_DEFAULT), $u['id']]);
        session_regenerate_id(true);
        $_SESSION['ver'] = (int)$u['sesion_version'] + 1;
        $msg = aviso('Contraseña actualizada. Las sesiones abiertas en otros equipos se cerraron.');
    }
}
cabecera('Mi cuenta', 'cuenta.php');
?>
<h1>Mi cuenta</h1>
<p class="sub"><?= e($u['nombre'] ?: $u['usuario']) ?> · @<?= e($u['usuario']) ?> · <?= e(roles()[$u['rol']] ?? '') ?></p>
<?= $msg ?>
<section class="caja angosta">
  <h2>Cambiar contraseña</h2>
  <form method="post" class="form"><?= csrf_campo() ?>
    <input type="text" name="usuario" value="<?= e($u['usuario']) ?>" autocomplete="username" hidden>
    <label>Contraseña actual<input type="password" name="actual" required autocomplete="current-password"></label>
    <label>Nueva contraseña (mínimo 10, letras y números)<input type="password" name="nueva" required minlength="10" autocomplete="new-password"></label>
    <label>Repetir nueva contraseña<input type="password" name="nueva2" required minlength="10" autocomplete="new-password"></label>
    <button class="btn" type="submit">Cambiar contraseña</button>
  </form>
</section>
<?php pie();
