<?php
/* Panel Kosmostic — escribir o editar un artículo del blog */
declare(strict_types=1);
require __DIR__ . '/../privado/lib/admin.php';
$u = requiere_login();
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$a = ['id' => 0, 'slug' => '', 'titulo' => '', 'titulo_seo' => '', 'descripcion' => '', 'palabra_clave' => '', 'categoria' => '', 'portada' => '', 'portada_alt' => '',
    'contenido' => '', 'estado' => 'borrador', 'publicado' => null, 'autor' => 'Equipo Kosmostic'];
if ($id) {
    $st = db()->prepare('SELECT * FROM articulos WHERE id = ?'); $st->execute([$id]);
    $a = $st->fetch() ?: $a;
    if (!$a['id']) { header('Location: blog.php'); exit; }
} else {   // idea traída desde «Palabras clave»
    $a['titulo'] = mb_substr(trim((string)($_GET['titulo'] ?? '')), 0, 160);
    $a['palabra_clave'] = mb_substr(trim((string)($_GET['clave'] ?? '')), 0, 120);
    $a['categoria'] = mb_substr(trim((string)($_GET['categoria'] ?? '')), 0, 80);
}
$err = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) $err[] = 'La página estuvo abierta mucho tiempo. Intente de nuevo (copie su texto antes, por si acaso).';
    $t = fn($k, $max) => mb_substr(trim(preg_replace('/\s+/u', ' ', strip_tags((string)($_POST[$k] ?? '')))), 0, $max);
    $a['titulo'] = $t('titulo', 160); $a['titulo_seo'] = $t('titulo_seo', 160); $a['descripcion'] = $t('descripcion', 320);
    $a['palabra_clave'] = $t('palabra_clave', 120); $a['categoria'] = $t('categoria', 80); $a['portada_alt'] = $t('portada_alt', 200); $a['autor'] = $t('autor', 120) ?: 'Equipo Kosmostic';
    $a['slug'] = slug_de($t('slug', 120) ?: $a['titulo']);
    $a['contenido'] = blog_limpiar((string)($_POST['contenido'] ?? ''));
    $publicar = ($_POST['accion'] ?? '') === 'publicar' || (($_POST['accion'] ?? '') === 'guardar' && $a['estado'] === 'publicado');
    $fecha = (string)($_POST['fecha'] ?? '');
    $fecha = preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $fecha) ? str_replace('T', ' ', $fecha) . ':00' : null;
    if (($_POST['accion'] ?? '') === 'borrador') $publicar = false;
    if ($a['titulo'] === '') $err[] = 'Escriba el título del artículo.';
    if ($a['slug'] === '') $err[] = 'La dirección del artículo no es válida.';
    if ($publicar && mb_strlen(strip_tags($a['contenido'])) < 200) $err[] = 'El artículo es muy corto para publicarlo. Escriba al menos unos párrafos.';
    if (!$err && !empty($_FILES['portada']['name'])) {
        try { $a['portada'] = subir_imagen($_FILES['portada'], 1600); } catch (RuntimeException $ex) { $err[] = 'Portada: ' . $ex->getMessage(); }
    }
    if (!empty($_POST['quitar_portada'])) $a['portada'] = '';
    if (!$err) {   // dirección única
        $base = $a['slug']; $n = 2;
        $st = db()->prepare('SELECT COUNT(*) FROM articulos WHERE slug = ? AND id <> ?');
        while (true) { $st->execute([$a['slug'], (int)$a['id']]); if (!(int)$st->fetchColumn()) break; $a['slug'] = $base . '-' . $n++; }
        $a['estado'] = $publicar ? 'publicado' : 'borrador';
        $a['publicado'] = $publicar ? ($fecha ?: ($a['publicado'] ?: ahora())) : ($fecha ?: $a['publicado']);
        $vals = [$a['slug'], $a['titulo'], $a['titulo_seo'] ?: null, $a['descripcion'] ?: null, $a['palabra_clave'] ?: null, $a['categoria'] ?: null, $a['portada'] ?: null, $a['portada_alt'] ?: null, $a['contenido'], $a['estado'], $a['publicado'], $a['autor'], ahora(), $u['usuario']];
        if ($a['id']) {
            db()->prepare('UPDATE articulos SET slug=?, titulo=?, titulo_seo=?, descripcion=?, palabra_clave=?, categoria=?, portada=?, portada_alt=?, contenido=?, estado=?, publicado=?, autor=?, actualizado=?, actualizado_por=? WHERE id=?')
                ->execute([...$vals, (int)$a['id']]);
        } else {
            db()->prepare('INSERT INTO articulos (slug, titulo, titulo_seo, descripcion, palabra_clave, categoria, portada, portada_alt, contenido, estado, publicado, autor, actualizado, actualizado_por, creado) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)')
                ->execute([...$vals, ahora()]);
            $a['id'] = (int)db()->lastInsertId();
        }
        pagina_cambiada();
        header('Location: articulo.php?id=' . $a['id'] . '&ok=' . ($publicar ? 'p' : 'b')); exit;
    }
}
$cats = array_values(array_unique(array_merge(['Telefonía IP', 'Troncales SIP', 'PBX virtual', 'Call center', 'Mensajería masiva', 'Omnicanalidad', 'CRM y servicio al cliente', 'Guías', 'Noticias Kosmostic'],
    db()->query('SELECT DISTINCT categoria FROM articulos WHERE categoria IS NOT NULL')->fetchAll(PDO::FETCH_COLUMN))));
[$puntaje, $puntos] = seo_revision($a);
cabecera($a['id'] ? 'Editar artículo' : 'Escribir artículo', $a['id'] ? 'blog.php' : 'articulo.php');
$ok = ['p' => 'Artículo publicado. Ya está en el blog y en el mapa del sitio para Google.', 'b' => 'Borrador guardado. Solo se ve en el panel hasta que lo publique.'][$_GET['ok'] ?? ''] ?? '';
?>
<p class="migas"><a href="blog.php">Blog</a> /</p>
<div class="det-head"><h1><?= $a['id'] ? 'Editar artículo' : 'Escribir artículo' ?></h1>
<?php if ($a['id']): ?><a class="btn-sec" href="/blog/<?= e($a['slug']) ?><?= $a['estado'] !== 'publicado' ? '?vista=1' : '' ?>" target="_blank" rel="noopener"><?= $a['estado'] === 'publicado' ? 'Ver en el blog ↗' : 'Vista previa ↗' ?></a><?php endif; ?></div>
<?= $ok ? aviso($ok) : '' ?><?php foreach ($err as $x) echo aviso($x, 'error'); ?>
<form method="post" enctype="multipart/form-data" class="art-form" id="artform">
<?= csrf_campo() ?><input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
<div class="art-cols">
<div class="art-main">
  <label class="titulo-art">Título del artículo<input type="text" name="titulo" required maxlength="160" value="<?= e($a['titulo']) ?>" placeholder="Ej.: Qué es una troncal SIP y cuánto puede ahorrar tu empresa" data-seo="titulo"></label>
  <div class="editor-env">
    <div class="ed-barra" role="toolbar" aria-label="Formato">
      <button type="button" data-cmd="formatBlock" data-v="P" title="Párrafo">¶</button>
      <button type="button" data-cmd="formatBlock" data-v="H2" title="Subtítulo">H2</button>
      <button type="button" data-cmd="formatBlock" data-v="H3" title="Subtítulo menor">H3</button>
      <span></span>
      <button type="button" data-cmd="bold" title="Negrita"><b>N</b></button>
      <button type="button" data-cmd="italic" title="Cursiva"><i>C</i></button>
      <button type="button" data-cmd="insertUnorderedList" title="Viñetas">• Lista</button>
      <button type="button" data-cmd="insertOrderedList" title="Lista numerada">1. Lista</button>
      <button type="button" data-cmd="formatBlock" data-v="BLOCKQUOTE" title="Cita destacada">“ ”</button>
      <span></span>
      <button type="button" data-cmd="link" title="Enlace">Enlace</button>
      <button type="button" data-cmd="unlink" title="Quitar enlace">Quitar enlace</button>
      <button type="button" data-cmd="imagen" title="Insertar foto">Foto</button>
      <button type="button" data-cmd="removeFormat" title="Quitar formato">Limpiar</button>
    </div>
    <div class="editor" id="editor" contenteditable="true" aria-label="Contenido del artículo" data-placeholder="Escriba aquí. Use H2 para los subtítulos: ayudan a leer y a Google."><?= $a['contenido'] ?: '<p></p>' ?></div>
    <input type="file" id="ed-foto" accept="image/jpeg,image/png,image/webp" hidden>
  </div>
  <textarea name="contenido" id="contenido" hidden><?= e($a['contenido']) ?></textarea>
  <p class="sub peq" id="ed-cuenta"></p>
</div>
<aside class="art-lado">
  <section class="caja">
    <h3>Publicación</h3>
    <p class="estado-art"><?= $a['estado'] === 'publicado' ? '<i class="chip ok">Publicado</i>' : '<i class="chip">Borrador</i>' ?></p>
    <label>Fecha de publicación<input type="datetime-local" name="fecha" value="<?= $a['publicado'] ? date('Y-m-d\TH:i', strtotime($a['publicado'])) : '' ?>"><small>Vacío = ahora. Una fecha futura lo programa.</small></label>
    <label>Autor<input type="text" name="autor" maxlength="120" value="<?= e($a['autor']) ?>"></label>
    <label>Categoría<input type="text" name="categoria" list="cats" maxlength="80" value="<?= e($a['categoria']) ?>"></label>
    <datalist id="cats"><?php foreach ($cats as $c) echo '<option value="' . e($c) . '">'; ?></datalist>
    <div class="botones-art">
      <?php if ($a['estado'] === 'publicado'): ?><button class="btn" type="submit" name="accion" value="guardar">Guardar cambios</button><button class="btn-sec" type="submit" name="accion" value="borrador">Pasar a borrador</button>
      <?php else: ?><button class="btn" type="submit" name="accion" value="publicar">Publicar</button><button class="btn-sec" type="submit" name="accion" value="borrador">Guardar borrador</button><?php endif; ?>
    </div>
  </section>
  <section class="caja">
    <h3>Foto de portada</h3>
    <div class="campo-archivo"><?php if ($a['portada']): ?><img class="prev" src="/<?= e(ltrim($a['portada'], '/')) ?>" alt=""><?php endif; ?>
      <input type="file" name="portada" accept="image/jpeg,image/png,image/webp"><small>Horizontal, idealmente 1600 × 900.</small></div>
    <?php if ($a['portada']): ?><label class="check"><input type="checkbox" name="quitar_portada" value="1"> Quitar la portada</label><?php endif; ?>
    <label>Descripción de la foto<input type="text" name="portada_alt" maxlength="200" value="<?= e($a['portada_alt']) ?>" placeholder="Qué se ve en la foto" data-seo="alt"></label>
  </section>
  <section class="caja" id="seo">
    <h3>Para Google</h3>
    <label>Palabra clave principal<input type="text" name="palabra_clave" maxlength="120" value="<?= e($a['palabra_clave']) ?>" placeholder="Ej.: troncal SIP" data-seo="kw"><small>Lo que escribiría su cliente en Google. <a href="palabras.php" target="_blank">Ver ideas</a></small></label>
    <label>Título para Google <small class="cont" data-cuenta="titulo_seo" data-max="60"></small><input type="text" name="titulo_seo" maxlength="160" value="<?= e($a['titulo_seo']) ?>" placeholder="Opcional: si lo deja vacío se usa el título" data-seo="tseo"></label>
    <label>Descripción para Google <small class="cont" data-cuenta="descripcion" data-max="160"></small><textarea name="descripcion" rows="3" maxlength="320" data-seo="desc" placeholder="Resumen de 1 o 2 frases que invite a leer"><?= e($a['descripcion']) ?></textarea></label>
    <label>Dirección<span class="slug-env"><span>kosmostic.com/blog/</span><input type="text" name="slug" maxlength="120" value="<?= e($a['slug']) ?>" data-seo="slug" spellcheck="false"></span></label>
    <div class="gprev" aria-label="Vista previa en Google"><small>kosmostic.com › blog › <span data-gv="s"><?= e($a['slug']) ?></span></small><b data-gv="t"><?= e(($a['titulo_seo'] ?: $a['titulo']) ?: 'Título del artículo') ?></b><span data-gv="d"><?= e($a['descripcion'] ?: 'Aquí va la descripción que verán en Google.') ?></span></div>
    <div class="seo-nota"><b id="seo-total"><?= $puntaje ?></b><span>/100 en la revisión</span></div>
    <ul class="seo-lista" id="seo-lista"><?php foreach ($puntos as [$t, $bien]) echo '<li class="' . ($bien ? 'si' : 'no') . '">' . e($t) . '</li>'; ?></ul>
  </section>
</aside>
</div>
</form>
<script src="editor.js?v=<?= KOS_V ?>" defer></script>
<?php pie();
