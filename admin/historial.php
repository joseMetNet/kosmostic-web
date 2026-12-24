<?php
/* Panel Kosmostic — historial de cambios a la página, con opción de deshacer */
declare(strict_types=1);
require __DIR__ . '/../privado/lib/admin.php';
$u = requiere_login();
$ok = $err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $st = db()->prepare('SELECT * FROM historial WHERE id = ?'); $st->execute([(int)($_POST['id'] ?? 0)]); $h = $st->fetch();
    if (!csrf_ok() || !$h) $err = 'No se pudo deshacer. Intente de nuevo.';
    elseif ($h['antes'] === null) { cms_restaurar($h['clave'], $h['campo'], $u['usuario']); if ($h['campo'] === 'json') cms_restaurar($h['clave'], 'en', $u['usuario']); $ok = 'Listo: ese elemento volvió a como estaba antes.'; }
    else { cms_guardar($h['clave'], $h['campo'], $h['antes'], $h['antes_en'], $u['usuario']); $ok = 'Listo: ese elemento volvió a como estaba antes.'; }
}
$filas = db()->query("SELECT * FROM historial WHERE campo <> 'en' ORDER BY id DESC LIMIT 200")->fetchAll();
$man = cms_manifiesto();
$secNom = []; foreach ($man['secciones'] as $s) $secNom[$s['id']] = $s['nombre'];
$nombre = function (string $k, string $campo) use ($man, $secNom): string {
    if ($k === '_servicios') return 'Servicios';
    if ($k === '_faq') return 'Preguntas frecuentes';
    if ($k === '_seo') return 'Datos para Google · ' . ($campo === 'titulo' ? 'título' : 'descripción');
    $m = $man['campos'][$k] ?? null;
    if (!$m) return $k;
    return ($secNom[$m['sec']] ?? '') . ' · ' . $m['etiqueta'] . ' · ' . ['texto' => 'texto', 'href' => 'enlace', 'src' => 'foto', 'alt' => 'descripción de la foto'][$campo];
};
$corto = fn(?string $v, string $campo) => $v === null ? '(original de la página)' : ($campo === 'json' || $campo === 'en' ? '(varios textos)' : mb_strimwidth($v, 0, 120, '…'));
cabecera('Historial de cambios', 'historial.php');
?>
<h1>Historial de cambios</h1>
<p class="sub">Los últimos 200 cambios hechos desde el panel. Si algo quedó mal, toque «Deshacer» y ese elemento vuelve a como estaba antes de ese cambio.</p>
<?= $ok ? aviso($ok) : '' ?><?= $err ? aviso($err, 'error') : '' ?>
<?php if (!$filas): ?><section class="caja vacio"><p>Aún no hay cambios.</p></section><?php else: ?>
<div class="tabla-env"><table class="tabla">
<thead><tr><th>Fecha</th><th>Quién</th><th>Qué</th><th>Antes</th><th>Después</th><th></th></tr></thead><tbody>
<?php foreach ($filas as $h): ?>
<tr><td><?= date('d/m/Y g:i a', strtotime($h['creado'])) ?></td><td>@<?= e($h['usuario']) ?></td><td><?= e($nombre($h['clave'], $h['campo'])) ?></td>
<td class="peq"><?= e($corto($h['antes'], $h['campo'])) ?></td><td class="peq"><?= e($corto($h['despues'], $h['campo'])) ?></td>
<td><?php if (!in_array($h['campo'], ['en'], true)): ?><form method="post"><?= csrf_campo() ?><input type="hidden" name="id" value="<?= (int)$h['id'] ?>"><button class="btn-sec peq" type="submit">Deshacer</button></form><?php endif; ?></td></tr>
<?php endforeach; ?>
</tbody></table></div>
<?php endif; ?>
<?php pie();
