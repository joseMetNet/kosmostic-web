<?php
/* Kosmostic — mapa del sitio para Google (/sitemap.xml) */
declare(strict_types=1);
require __DIR__ . '/privado/lib/bootstrap.php';
require __DIR__ . '/privado/lib/cms.php';
header('Content-Type: application/xml; charset=utf-8');
header('Cache-Control: public, max-age=3600');
$s = kos_sitio();
$urls = [[$s . '/', date('Y-m-d', (int)filemtime(__DIR__ . '/index.html')), '1.0']];
try {
    $u = db()->query('SELECT MAX(actualizado) FROM ediciones')->fetchColumn();
    if ($u && substr($u, 0, 10) > $urls[0][1]) $urls[0][1] = substr($u, 0, 10);
    $art = db()->query("SELECT slug, COALESCE(actualizado, publicado) f FROM articulos WHERE estado = 'publicado' AND publicado <= NOW() ORDER BY publicado DESC")->fetchAll();
    if ($art) {
        $urls[] = [$s . '/blog/', substr($art[0]['f'], 0, 10), '0.8'];
        foreach ($art as $a) $urls[] = [$s . '/blog/' . $a['slug'], substr($a['f'], 0, 10), '0.7'];
    }
} catch (Throwable $ex) { registrar_error('sitemap: ' . $ex->getMessage()); }
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach ($urls as [$loc, $f, $p]) echo '  <url><loc>' . htmlspecialchars($loc, ENT_XML1) . '</loc><lastmod>' . $f . '</lastmod><priority>' . $p . '</priority></url>' . "\n";
echo '</urlset>' . "\n";
