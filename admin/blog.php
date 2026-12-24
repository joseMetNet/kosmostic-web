<?php
/* Panel Kosmostic — lista de artículos del blog */
declare(strict_types=1);
require __DIR__ . '/../privado/lib/admin.php';
$u = requiere_login();
$ok = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_ok() && ($id = (int)($_POST['borrar'] ?? 0))) {
    db()->prepare('DELETE FROM articulos WHERE id = ?')->execute([$id]);
    pagina_cambiada(); $ok = 'Artículo eliminado.';
}
if (isset($_GET['ok'])) $ok = 'Artículo guardado.';
$filas = db()->query('SELECT id, slug, titulo, palabra_clave, estado, publicado, actualizado, creado, contenido, descripcion, portada FROM articulos ORDER BY COALESCE(publicado, creado) DESC')->fetchAll();
cabecera('Blog', 'blog.php');
?>
<div class="det-head"><div><h1>Blog</h1><p class="sub">Cada artículo es una página nueva que Google puede mostrar. Publicar seguido, sobre lo que sus clientes buscan, es lo que más ayuda a aparecer en Google.</p></div>
<a class="btn" href="articulo.php">+ Escribir artículo</a></div>
<?= $ok ? aviso($ok) : '' ?>
<?php if (!$filas): ?>
<section class="caja vacio"><h2>Aún no hay artículos</h2><p>Empiece con una de las ideas de <a href="palabras.php">Palabras clave e ideas</a>: cada una trae un título sugerido y la palabra que conviene usar.</p><p><a class="btn" href="articulo.php">Escribir el primer artículo</a></p></section>
<?php else: ?>
<div class="tabla-env"><table class="tabla">
<thead><tr><th>Artículo</th><th>Palabra clave</th><th>Estado</th><th>Revisión SEO</th><th></th></tr></thead><tbody>
<?php foreach ($filas as $a): $p = seo_puntaje($a); ?>
<tr><td><a href="articulo.php?id=<?= (int)$a['id'] ?>"><b><?= e($a['titulo']) ?></b></a><br><small class="peq">/blog/<?= e($a['slug']) ?></small></td>
<td><?= e($a['palabra_clave'] ?: '—') ?></td>
<td><?= $a['estado'] === 'publicado' ? ($a['publicado'] > ahora() ? '<i class="chip">Programado ' . date('d/m/Y', strtotime($a['publicado'])) . '</i>' : '<i class="chip ok">Publicado ' . date('d/m/Y', strtotime($a['publicado'])) . '</i>') : '<i class="chip">Borrador</i>' ?></td>
<td><span class="nota-seo n<?= $p >= 80 ? 'a' : ($p >= 50 ? 'b' : 'c') ?>"><?= $p ?>/100</span></td>
<td class="acciones"><a class="btn-sec peq" href="articulo.php?id=<?= (int)$a['id'] ?>">Editar</a>
<a class="btn-sec peq" href="/blog/<?= e($a['slug']) ?><?= $a['estado'] !== 'publicado' ? '?vista=1' : '' ?>" target="_blank" rel="noopener">Ver ↗</a>
<form method="post" class="js-confirmar" data-confirmar="¿Eliminar «<?= e($a['titulo']) ?>»? No se puede deshacer."><?= csrf_campo() ?><input type="hidden" name="borrar" value="<?= (int)$a['id'] ?>"><button class="btn-sec peq rojo" type="submit">Eliminar</button></form></td></tr>
<?php endforeach; ?>
</tbody></table></div>
<?php endif; ?>
<?php pie();
