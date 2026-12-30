<?php
/* Panel Kosmostic — opiniones y recomendaciones que dejan los visitantes en la página */
declare(strict_types=1);
require __DIR__ . '/../privado/lib/admin.php';
$u = requiere_login();
$ok = '';
$vista = in_array($_GET['f'] ?? '', ['sinleer', 'publicadas', 'archivadas'], true) ? $_GET['f'] : 'bandeja';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_ok() && ($id = (int)($_POST['id'] ?? 0))) {
    $acc = (string)($_POST['accion'] ?? '');
    if ($acc === 'publicar') {
        $st = db()->prepare('UPDATE opiniones SET publicada = 1, archivado = 0 WHERE id = ? AND permiso = 1'); $st->execute([$id]);
        $ok = $st->rowCount() ? 'Listo: la opinión ya se muestra en la página, en «Lo que dicen de nosotros».' : 'Esta persona no autorizó publicar su opinión.';
    }
    elseif ($acc === 'ocultar') { db()->prepare('UPDATE opiniones SET publicada = 0 WHERE id = ?')->execute([$id]); $ok = 'La opinión ya no se muestra en la página.'; }
    elseif ($acc === 'archivar') { db()->prepare('UPDATE opiniones SET archivado = 1, leido = 1, publicada = 0 WHERE id = ?')->execute([$id]); $ok = 'Opinión archivada.'; }
    elseif ($acc === 'recuperar') { db()->prepare('UPDATE opiniones SET archivado = 0 WHERE id = ?')->execute([$id]); $ok = 'La opinión volvió a la bandeja.'; }
    elseif ($acc === 'noleida') { db()->prepare('UPDATE opiniones SET leido = 0 WHERE id = ?')->execute([$id]); $ok = 'Marcada como no leída.'; }
    elseif ($acc === 'nota') { db()->prepare('UPDATE opiniones SET nota = ? WHERE id = ?')->execute([mb_substr(trim((string)($_POST['nota'] ?? '')), 0, 500) ?: null, $id]); $ok = 'Nota guardada.'; }
    elseif ($acc === 'borrar' && es_super($u)) { db()->prepare('DELETE FROM opiniones WHERE id = ?')->execute([$id]); $ok = 'Opinión eliminada.'; $id = 0; }
    if (in_array($acc, ['publicar', 'ocultar', 'archivar', 'borrar'], true)) cache_borrar('pagina_inicio');
    header('Location: opiniones.php?f=' . $vista . ($acc === 'nota' && $id ? '&ver=' . $id : '') . '&ok=' . rawurlencode($ok)); exit;
}
if (isset($_GET['ok'])) $ok = mb_substr((string)$_GET['ok'], 0, 80);

$where = ['bandeja' => 'archivado = 0', 'sinleer' => 'archivado = 0 AND leido = 0', 'publicadas' => 'publicada = 1', 'archivadas' => 'archivado = 1'][$vista];
$q = trim((string)($_GET['q'] ?? ''));
$params = [];
if ($q !== '') { $where .= ' AND (mensaje LIKE ? OR correo LIKE ? OR tipo LIKE ?)'; $params = array_fill(0, 3, '%' . $q . '%'); }

if (isset($_GET['csv'])) {
    $st = db()->prepare("SELECT creado, nombre, cargo, tipo, estrellas, nps, correo, idioma, permiso, publicada, mensaje, nota FROM opiniones WHERE $where ORDER BY id DESC"); $st->execute($params);
    exportar_csv('opiniones-kosmostic', ['Fecha', 'Nombre', 'Cargo o empresa', 'Tipo', 'Estrellas', 'Recomendación 0-10', 'Correo', 'Idioma', 'Autorizó publicar', 'En la página', 'Mensaje', 'Nota interna'],
        array_map(fn($r) => [date('d/m/Y H:i', strtotime($r['creado'])), $r['nombre'], $r['cargo'], $r['tipo'], $r['estrellas'], $r['nps'], $r['correo'], $r['idioma'], $r['permiso'] ? 'Sí' : 'No', $r['publicada'] ? 'Sí' : 'No', $r['mensaje'], $r['nota']], $st->fetchAll()));
}

$ver = null;
if ($idv = (int)($_GET['ver'] ?? 0)) {
    $st = db()->prepare('SELECT * FROM opiniones WHERE id = ?'); $st->execute([$idv]); $ver = $st->fetch() ?: null;
    if ($ver && !$ver['leido']) { db()->prepare('UPDATE opiniones SET leido = 1 WHERE id = ?')->execute([$idv]); $ver['leido'] = 1; }
}
$st = db()->prepare("SELECT id, creado, tipo, mensaje, estrellas, nps, correo, leido, archivado, nombre, permiso, publicada FROM opiniones WHERE $where ORDER BY id DESC LIMIT 300"); $st->execute($params);
$filas = $st->fetchAll();
$res = db()->query('SELECT COUNT(*) n, AVG(estrellas) prom, SUM(nps >= 9) prom9, SUM(nps <= 6) det, COUNT(nps) nn, SUM(leido = 0 AND archivado = 0) sinleer, SUM(publicada = 1) pub FROM opiniones')->fetch();
$npsVal = $res['nn'] ? (int)round(((int)$res['prom9'] - (int)$res['det']) * 100 / (int)$res['nn']) : null;
$estr = fn($n) => $n ? '<span class="estr" aria-label="' . (int)$n . ' de 5">' . str_repeat('★', (int)$n) . '<span>' . str_repeat('★', 5 - (int)$n) . '</span></span>' : '<small class="peq">Sin calificar</small>';
$fecha = fn($f) => date('d/m/Y H:i', strtotime($f));
cabecera('Opiniones de clientes', 'opiniones.php');
?>
<div class="det-head"><div><h1>Opiniones de clientes</h1><p class="sub">Lo que dejan los visitantes en «Recomendaciones y opiniones» de la página. Cada opinión nueva también llega por correo.</p></div>
<a class="btn-sec" href="opiniones.php?f=<?= e($vista) ?>&amp;csv=1<?= $q !== '' ? '&amp;q=' . e(rawurlencode($q)) : '' ?>">Descargar en Excel (CSV)</a></div>
<?= $ok ? aviso($ok) : '' ?>

<div class="kpis">
  <div><b><?= num((int)$res['n']) ?></b><span>Opiniones recibidas</span></div>
  <div><b><?= num((int)$res['sinleer']) ?></b><span>Sin leer</span></div>
  <div><b><?= num((int)$res['pub']) ?></b><span>Mostradas en la página</span></div>
  <div><b><?= $res['prom'] !== null ? num((float)$res['prom'], 1) . ' ★' : '—' ?></b><span>Calificación promedio</span></div>
  <div><b><?= $npsVal !== null ? $npsVal : '—' ?></b><span>NPS (de -100 a 100)</span></div>
</div>

<?php if ($ver): ?>
<section class="caja op-det" id="detalle">
  <div class="caja-head"><h2><?= e($ver['tipo']) ?> · <?= e($fecha($ver['creado'])) ?></h2><a href="opiniones.php?f=<?= e($vista) ?>">Cerrar</a></div>
  <p><?= $estr($ver['estrellas']) ?> <?= $ver['nps'] !== null ? ' · Recomendación: <b>' . (int)$ver['nps'] . '/10</b>' : '' ?> · Idioma: <?= $ver['idioma'] === 'en' ? 'inglés' : 'español' ?></p>
  <p>De: <b><?= $ver['nombre'] ? e($ver['nombre']) : 'sin nombre' ?></b><?= $ver['cargo'] ? ' · ' . e($ver['cargo']) : '' ?></p>
  <div class="op-msg"><?= nl2br(e($ver['mensaje'])) ?></div>
  <div class="op-pub <?= $ver['publicada'] ? 'si' : ($ver['permiso'] ? 'puede' : 'no') ?>">
  <?php if ($ver['publicada']): ?><p><b>Se está mostrando en la página</b>, en «Lo que dicen de nosotros».</p>
    <form method="post"><?= csrf_campo() ?><input type="hidden" name="id" value="<?= (int)$ver['id'] ?>"><input type="hidden" name="accion" value="ocultar"><button class="btn-sec peq" type="submit">Quitar de la página</button></form>
  <?php elseif ($ver['permiso']): ?><p><b>Autorizó publicarla.</b> Si les gusta, pueden mostrarla en «Lo que dicen de nosotros» con su nombre y su calificación.</p>
    <form method="post"><?= csrf_campo() ?><input type="hidden" name="id" value="<?= (int)$ver['id'] ?>"><input type="hidden" name="accion" value="publicar"><button class="btn" type="submit">Mostrar en la página</button></form>
  <?php else: ?><p><b>No autorizó publicarla</b>, así que no se puede mostrar en la página.</p><?php endif; ?>
  </div>
  <p><?= $ver['correo'] ? 'Correo: <a href="mailto:' . e($ver['correo']) . '?subject=' . e(rawurlencode('Gracias por su opinión sobre Kosmostic')) . '">' . e($ver['correo']) . '</a> (toque para responder)' : '<small class="peq">No dejó correo.</small>' ?></p>
  <form method="post" class="op-nota"><?= csrf_campo() ?><input type="hidden" name="id" value="<?= (int)$ver['id'] ?>"><input type="hidden" name="accion" value="nota">
    <label for="nota">Nota interna (solo la ve el equipo en el panel)</label><textarea id="nota" name="nota" rows="2" maxlength="500" placeholder="Ej.: lo llamamos el 3 de enero"><?= e($ver['nota']) ?></textarea>
    <button class="btn-sec peq" type="submit">Guardar nota</button></form>
  <div class="acciones">
    <form method="post"><?= csrf_campo() ?><input type="hidden" name="id" value="<?= (int)$ver['id'] ?>"><input type="hidden" name="accion" value="<?= $ver['archivado'] ? 'recuperar' : 'archivar' ?>"><button class="btn-sec peq" type="submit"><?= $ver['archivado'] ? 'Volver a la bandeja' : 'Archivar' ?></button></form>
    <form method="post"><?= csrf_campo() ?><input type="hidden" name="id" value="<?= (int)$ver['id'] ?>"><input type="hidden" name="accion" value="noleida"><button class="btn-sec peq" type="submit">Marcar como no leída</button></form>
    <?php if (es_super($u)): ?><form method="post" class="js-confirmar" data-confirmar="¿Eliminar esta opinión? No se puede deshacer."><?= csrf_campo() ?><input type="hidden" name="id" value="<?= (int)$ver['id'] ?>"><input type="hidden" name="accion" value="borrar"><button class="btn-sec peq rojo" type="submit">Eliminar</button></form><?php endif; ?>
  </div>
</section>
<?php endif; ?>

<div class="op-filtros">
  <nav aria-label="Filtro"><?php foreach (['bandeja' => 'Bandeja', 'sinleer' => 'Sin leer', 'publicadas' => 'En la página', 'archivadas' => 'Archivadas'] as $k => $t): ?><a href="opiniones.php?f=<?= $k ?>"<?= $vista === $k ? ' class="on" aria-current="page"' : '' ?>><?= $t ?></a><?php endforeach; ?></nav>
  <form method="get" class="op-buscar"><input type="hidden" name="f" value="<?= e($vista) ?>"><input type="search" name="q" value="<?= e($q) ?>" placeholder="Buscar en mensajes o correos" aria-label="Buscar"><button class="btn-sec peq" type="submit">Buscar</button></form>
</div>
<?php if (!$filas): ?>
<section class="caja vacio"><h2><?= $q !== '' ? 'Nada coincide con la búsqueda' : ($vista === 'archivadas' ? 'No hay opiniones archivadas' : 'Todavía no hay opiniones') ?></h2><p>Cuando alguien envíe el formulario «Recomendaciones y opiniones» de la página, aparecerá aquí y le llegará un correo de aviso.</p></section>
<?php else: ?>
<div class="tabla-env"><table class="tabla op-tabla">
<thead><tr><th>Fecha</th><th>Nombre</th><th>Tipo</th><th>Opinión</th><th>Calificación</th><th>Correo</th></tr></thead><tbody>
<?php foreach ($filas as $r): ?>
<tr class="<?= $r['leido'] ? '' : 'nueva' ?>"><td><a href="opiniones.php?f=<?= e($vista) ?>&amp;ver=<?= (int)$r['id'] ?>#detalle"><?= e($fecha($r['creado'])) ?></a><?= $r['leido'] ? '' : ' <i class="chip ok">Nueva</i>' ?></td>
<td><?= $r['nombre'] ? e($r['nombre']) : '—' ?></td>
<td><?= e($r['tipo']) ?><?= $r['publicada'] ? '<br><i class="chip ok">En la página</i>' : ($r['permiso'] ? '<br><i class="chip">Se puede publicar</i>' : '') ?></td>
<td><a href="opiniones.php?f=<?= e($vista) ?>&amp;ver=<?= (int)$r['id'] ?>#detalle"><?= e(mb_strimwidth($r['mensaje'], 0, 110, '…')) ?></a></td>
<td><?= $estr($r['estrellas']) ?><?= $r['nps'] !== null ? '<br><small class="peq">' . (int)$r['nps'] . '/10</small>' : '' ?></td>
<td><?= $r['correo'] ? e($r['correo']) : '—' ?></td></tr>
<?php endforeach; ?>
</tbody></table></div>
<?php endif; ?>
<?php pie();
