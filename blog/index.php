<?php
/* Kosmostic — blog público: /blog/ (lista) y /blog/nombre-del-articulo (artículo) */
declare(strict_types=1);
require __DIR__ . '/../privado/lib/bootstrap.php';
require __DIR__ . '/../privado/lib/cms.php';

$slug = preg_replace('/[^a-z0-9-]/', '', (string)($_GET['slug'] ?? ''));
$sitio = kos_sitio();
$vista = false;   // vista previa de un borrador para quien tiene sesión en el panel

try {
    if ($slug !== '') {
        $st = db()->prepare('SELECT * FROM articulos WHERE slug = ?');
        $st->execute([$slug]);
        $a = $st->fetch();
        if ($a && ($a['estado'] !== 'publicado' || $a['publicado'] > ahora())) {
            $a = null;
            if (isset($_GET['vista'])) {
                define('KOS_PUBLICO', true);
                require __DIR__ . '/../privado/lib/admin.php';
                if (usuario_actual()) { $st->execute([$slug]); $a = $st->fetch(); $vista = true; }
            }
        }
        if (!$a) { http_response_code(404); pagina_blog('Artículo no encontrado', 'Este artículo no existe o ya no está publicado.', $sitio . '/blog/', '<section class="bl-vacio"><h1>No encontramos este artículo</h1><p>Puede que haya cambiado de nombre. <a href="/blog/">Ver todos los artículos</a></p></section>', '', true); exit; }
        $titulo = $a['titulo_seo'] ?: $a['titulo'];
        $url = $sitio . '/blog/' . $a['slug'];
        $img = $a['portada'] ? $sitio . '/' . ltrim($a['portada'], '/') : $sitio . '/img/team-wide.jpg';
        $ld = [
            '@context' => 'https://schema.org',
            '@graph' => [
                ['@type' => 'BlogPosting', 'headline' => $a['titulo'], 'description' => (string)$a['descripcion'], 'image' => $img, 'url' => $url,
                    'mainEntityOfPage' => $url, 'datePublished' => date('c', strtotime((string)($a['publicado'] ?: $a['creado']))), 'dateModified' => date('c', strtotime((string)($a['actualizado'] ?: $a['publicado'] ?: $a['creado']))),
                    'inLanguage' => 'es-CO', 'keywords' => (string)$a['palabra_clave'],
                    'author' => ['@type' => 'Organization', 'name' => $a['autor'] ?: 'Kosmostic', 'url' => $sitio . '/'],
                    'publisher' => ['@type' => 'Organization', 'name' => 'Kosmostic', 'logo' => ['@type' => 'ImageObject', 'url' => $sitio . '/img/favicon.png']]],
                ['@type' => 'BreadcrumbList', 'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Inicio', 'item' => $sitio . '/'],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => 'Blog', 'item' => $sitio . '/blog/'],
                    ['@type' => 'ListItem', 'position' => 3, 'name' => $a['titulo'], 'item' => $url]]],
            ],
        ];
        $otros = array_values(array_filter(blog_publicados(4), fn($x) => (int)$x['id'] !== (int)$a['id']));
        ob_start(); ?>
<article class="bl-art">
  <?php if ($vista): ?><p class="bl-aviso">Vista previa: este artículo todavía no está publicado. Solo usted lo ve.</p><?php endif; ?>
  <nav class="bl-migas" aria-label="Ruta"><a href="/">Inicio</a> <span>/</span> <a href="/blog/">Blog</a></nav>
  <header class="bl-cab">
    <p class="bl-meta"><?= e($a['categoria'] ?: 'Artículo') ?> · <?= e(blog_fecha((string)($a['publicado'] ?: $a['creado']))) ?> · <?= blog_minutos((string)$a['contenido']) ?> min de lectura</p>
    <h1><?= e($a['titulo']) ?></h1>
    <?php if ($a['descripcion']): ?><p class="bl-lead"><?= e($a['descripcion']) ?></p><?php endif; ?>
  </header>
  <?php if ($a['portada']): ?><figure class="bl-portada"><img src="/<?= e(ltrim($a['portada'], '/')) ?>" alt="<?= e($a['portada_alt'] ?: $a['titulo']) ?>" width="1200" height="675"></figure><?php endif; ?>
  <div class="bl-cuerpo"><?= $a['contenido'] ?></div>
  <aside class="bl-cta">
    <div><b>¿Quieres llevar esto a tu empresa?</b><span>Te asesoramos sin costo y te proponemos la solución ideal para tu operación.</span></div>
    <div class="bl-cta-b"><a class="bl-btn" href="/#contacto">Agenda tu asesoría sin costo</a><a class="bl-btn bl-btn2" href="https://wa.me/573218517170?text=<?= rawurlencode('Hola Kosmostic, leí el artículo «' . $a['titulo'] . '» y quiero una asesoría') ?>" target="_blank" rel="noopener">Escríbenos por WhatsApp</a></div>
  </aside>
</article>
<?php if ($otros): ?><section class="bl-otros"><h2>Sigue leyendo</h2><div class="bl-grid"><?php foreach (array_slice($otros, 0, 3) as $o) echo tarjeta($o); ?></div></section><?php endif;
        pagina_blog($titulo . ' · Kosmostic', (string)$a['descripcion'], $url, (string)ob_get_clean(), json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $vista, $img, 'article');
        exit;
    }

    // lista
    $pag = max(1, (int)($_GET['p'] ?? 1)); $porPag = 12;
    $total = (int)db()->query("SELECT COUNT(*) FROM articulos WHERE estado = 'publicado' AND publicado <= NOW()")->fetchColumn();
    $lista = blog_publicados($porPag, ($pag - 1) * $porPag);
    ob_start(); ?>
<section class="bl-hero">
  <nav class="bl-migas" aria-label="Ruta"><a href="/">Inicio</a> <span>/</span> Blog</nav>
  <h1>Blog de Kosmostic</h1>
  <p>Guías claras sobre telefonía IP, troncales SIP, call centers, mensajería masiva y omnicanalidad para que tu empresa nunca deje de comunicarse.</p>
</section>
<?php if (!$lista): ?><section class="bl-vacio"><p>Muy pronto publicaremos los primeros artículos.</p></section>
<?php else: ?><div class="bl-grid bl-lista"><?php foreach ($lista as $o) echo tarjeta($o); ?></div>
<?php if ($total > $porPag): ?><nav class="bl-pags" aria-label="Páginas"><?php for ($i = 1; $i <= (int)ceil($total / $porPag); $i++): ?><a href="/blog/<?= $i > 1 ? '?p=' . $i : '' ?>"<?= $i === $pag ? ' aria-current="page"' : '' ?>><?= $i ?></a><?php endfor; ?></nav><?php endif; ?>
<?php endif;
    $ld = ['@context' => 'https://schema.org', '@type' => 'Blog', 'name' => 'Blog de Kosmostic', 'url' => $sitio . '/blog/', 'inLanguage' => 'es-CO',
        'publisher' => ['@type' => 'Organization', 'name' => 'Kosmostic', 'url' => $sitio . '/']];
    pagina_blog('Blog · Telefonía IP y comunicaciones para empresas · Kosmostic', 'Guías y consejos sobre telefonía IP, troncales SIP, PBX virtual, call centers, SMS masivos y omnicanalidad para empresas en Colombia y Latinoamérica.',
        $sitio . '/blog/' . ($pag > 1 ? '?p=' . $pag : ''), (string)ob_get_clean(), json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
} catch (Throwable $ex) {
    registrar_error('blog: ' . $ex->getMessage());
    http_response_code(503);
    pagina_blog('Blog · Kosmostic', '', $sitio . '/blog/', '<section class="bl-vacio"><h1>El blog no está disponible en este momento</h1><p>Intenta de nuevo en unos minutos. <a href="/">Volver al inicio</a></p></section>', '', true);
}

function tarjeta(array $o): string {
    $img = $o['portada'] ? '<img src="/' . e(ltrim($o['portada'], '/')) . '" alt="' . e($o['portada_alt'] ?: $o['titulo']) . '" loading="lazy" width="640" height="360">' : '<span class="bl-sinimg" aria-hidden="true"></span>';
    return '<a class="bl-card" href="/blog/' . e($o['slug']) . '">' . $img . '<span class="bl-card-t"><small>' . e($o['categoria'] ?: 'Artículo') . ' · ' . e(blog_fecha((string)$o['publicado'])) . '</small><b>' . e($o['titulo']) . '</b><span>' . e(mb_strimwidth((string)$o['descripcion'], 0, 160, '…')) . '</span><em>Leer artículo →</em></span></a>';
}

function pagina_blog(string $titulo, string $desc, string $url, string $cuerpo, string $ld = '', bool $noindex = false, string $img = '', string $tipo = 'website'): void {
    header('Content-Type: text/html; charset=utf-8');
    if ($noindex) header('X-Robots-Tag: noindex'); else header('Cache-Control: no-cache');
    $img = $img ?: kos_sitio() . '/img/team-wide.jpg';
    echo '<!DOCTYPE html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<title>' . e($titulo) . '</title>' . ($desc ? '<meta name="description" content="' . e($desc) . '">' : '')
        . ($noindex ? '<meta name="robots" content="noindex">' : '<link rel="canonical" href="' . e($url) . '">')
        . '<meta property="og:type" content="' . $tipo . '"><meta property="og:site_name" content="Kosmostic"><meta property="og:locale" content="es_CO"><meta property="og:title" content="' . e($titulo) . '">'
        . ($desc ? '<meta property="og:description" content="' . e($desc) . '">' : '') . '<meta property="og:url" content="' . e($url) . '"><meta property="og:image" content="' . e($img) . '"><meta name="twitter:card" content="summary_large_image">'
        . '<link rel="icon" href="/img/favicon.png" type="image/png"><link rel="apple-touch-icon" href="/img/apple-touch-icon.png"><meta name="theme-color" content="#030a16">'
        . '<link rel="preconnect" href="https://fonts.googleapis.com"><link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">'
        . '<link rel="stylesheet" href="/blog/blog.css?v=1">' . ($ld ? '<script type="application/ld+json">' . str_replace('</', '<\/', $ld) . '</script>' : '') . ga_etiqueta() . '</head><body>'
        . '<header class="bl-hdr"><div class="bl-bar"><a href="/" class="bl-logo"><img src="/img/blanco_lado.png" alt="Kosmostic" width="150" height="36"></a>'
        . '<nav aria-label="Principal"><a href="/#servicios">Servicios</a><a href="/#nosotros">Nosotros</a><a href="/blog/">Blog</a><a href="/#contacto">Contacto</a></nav>'
        . '<a class="bl-btn" href="/#contacto">Asesoría sin costo</a></div></header><main class="bl-main">' . $cuerpo . '</main>'
        . '<footer class="bl-pie"><div><img src="/img/blanco_lado.png" alt="Kosmostic" width="140" height="34"><span>Telefonía IP y comunicaciones en la nube · Hecho en Manizales · +57 333 602 5041</span><span>© ' . date('Y') . ' Kosmos TIC S.A.S.</span></div></footer>'
        . '<a class="bl-wa" href="https://wa.me/573218517170?text=Hola%20Kosmostic%2C%20quiero%20una%20asesor%C3%ADa" target="_blank" rel="noopener" aria-label="Escríbenos por WhatsApp"><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12a8 8 0 0 1-11.6 7.1L4 20l1-4.6A8 8 0 1 1 21 12z"/></svg></a>'
        . '</body></html>';
}
