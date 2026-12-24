<?php
/* Panel Kosmostic — palabras clave para aparecer en Google e ideas de artículos */
declare(strict_types=1);
require __DIR__ . '/../privado/lib/admin.php';
require __DIR__ . '/../privado/lib/ga4.php';
require __DIR__ . '/../privado/lib/palabras.php';
requiere_login();
$usadas = array_map('mb_strtolower', db()->query("SELECT palabra_clave FROM articulos WHERE palabra_clave IS NOT NULL")->fetchAll(PDO::FETCH_COLUMN));
$titulos = array_map('mb_strtolower', db()->query('SELECT titulo FROM articulos')->fetchAll(PDO::FETCH_COLUMN));
$sc = null; $scErr = '';
if (sc_configurado()) {
    try { $sc = sc_consulta(date('Y-m-d', strtotime('-90 days')), date('Y-m-d', strtotime('-2 days'))); } catch (Throwable $ex) { $scErr = $ex->getMessage(); registrar_error('Search Console: ' . $scErr); }
}
$nuevo = fn(string $titulo, string $clave, string $cat) => 'articulo.php?' . http_build_query(['titulo' => $titulo, 'clave' => $clave, 'categoria' => $cat]);
cabecera('Palabras clave e ideas', 'palabras.php');
?>
<h1>Palabras clave e ideas de artículos</h1>
<p class="sub">Las palabras que escriben en Google las empresas que necesitan lo que vende Kosmostic. Úselas en los títulos, subtítulos y primer párrafo de los artículos del blog. Publicar un artículo útil por semana, cada uno sobre una palabra, es la forma más segura de subir en Google.</p>

<section class="caja">
  <div class="caja-head"><h2>Lo que ya buscan y los lleva a su página</h2><?php if ($sc): ?><span class="peq">Últimos 90 días · Google Search Console</span><?php endif; ?></div>
<?php if (!sc_configurado()): ?>
  <p class="vacio">Cuando se conecte Google Search Console (guía de instalación, paso 8) aquí verá las búsquedas reales con las que su página aparece en Google, cuántas veces la vieron y en qué puesto sale. Es la mejor fuente para decidir sobre qué escribir.</p>
<?php elseif ($scErr): ?><p class="aviso error">No se pudieron traer los datos de Search Console: <?= e($scErr) ?></p>
<?php elseif (!$sc): ?><p class="vacio">Google todavía no tiene datos de búsquedas para su página. Suelen aparecer unos días después de publicar y conectar el dominio.</p>
<?php else:
    $oport = array_values(array_filter($sc, fn($f) => $f['pos'] > 3 && $f['pos'] <= 20 && $f['impr'] >= 20));
    usort($oport, fn($a, $b) => $b['impr'] <=> $a['impr']); ?>
  <?php if ($oport): ?><h3>Oportunidades: ya aparece, pero no en los primeros puestos</h3>
  <p class="sub peq">Un artículo dedicado a cada una de estas búsquedas puede subirla a la primera página de Google.</p>
  <ul class="chips-kw"><?php foreach (array_slice($oport, 0, 12) as $f): ?><li><b><?= e($f['q']) ?></b><small>puesto <?= num($f['pos'], 1) ?> · <?= num($f['impr']) ?> vistas</small><a href="<?= e($nuevo('', $f['q'], '')) ?>">Escribir →</a></li><?php endforeach; ?></ul><?php endif; ?>
  <div class="tabla-env"><table class="tabla"><thead><tr><th>Búsqueda en Google</th><th>Vistas</th><th>Clics</th><th>% clic</th><th>Puesto</th></tr></thead><tbody>
  <?php foreach (array_slice($sc, 0, 40) as $f): ?><tr><td><?= e($f['q']) ?></td><td><?= num($f['impr']) ?></td><td><?= num($f['clics']) ?></td><td><?= num($f['ctr'], 1) ?> %</td><td><?= num($f['pos'], 1) ?></td></tr><?php endforeach; ?>
  </tbody></table></div>
<?php endif; ?>
</section>

<h2>Palabras recomendadas para Kosmostic</h2>
<p class="sub peq">Sugerencias armadas con los servicios de Kosmostic y la forma en que se buscan en Colombia. <span class="tipo c">Quiere comprar</span> son búsquedas de alguien listo para cotizar; <span class="tipo i">Quiere aprender</span> son ideales para artículos; <span class="tipo l">Busca cerca</span> son búsquedas locales. Toque una palabra para ver qué tan buscada es en Google Trends.</p>
<div class="kw-grupos">
<?php foreach (palabras_grupos() as [$grupo, $cat, $kws, $ideas]): ?>
  <section class="caja kw-g">
    <h3><?= e($grupo) ?></h3>
    <ul class="kw-lista"><?php foreach ($kws as [$k, $t]): [$tn, $tc] = palabras_tipo($t); $ya = in_array(mb_strtolower($k), $usadas, true); ?>
      <li><a href="https://trends.google.com/trends/explore?geo=CO&amp;q=<?= rawurlencode($k) ?>" target="_blank" rel="noopener" title="Ver en Google Trends"><?= e($k) ?></a><span class="tipo <?= $tc ?>"><?= e($tn) ?></span><?= $ya ? '<i class="chip ok">ya tiene artículo</i>' : '' ?></li>
    <?php endforeach; ?></ul>
    <p class="kw-ideas-t">Ideas de artículos</p>
    <ul class="kw-ideas"><?php foreach ($ideas as $i => $titulo): $ya = in_array(mb_strtolower($titulo), $titulos, true);
        $clave = ''; foreach ($kws as [$k, $t]) if ($t !== 'c' && str_contains(slug_de($titulo), slug_de($k))) { $clave = $k; break; }
        if ($clave === '') $clave = $kws[min($i, count($kws) - 1)][0]; ?>
      <li><span><?= e($titulo) ?></span><?= $ya ? '<i class="chip ok">escrito</i>' : '<a href="' . e($nuevo($titulo, $clave, $cat)) . '">Escribir →</a>' ?></li>
    <?php endforeach; ?></ul>
  </section>
<?php endforeach; ?>
</div>
<section class="caja">
  <h3>Cómo usar una palabra clave en un artículo</h3>
  <ol class="pasos">
    <li>Escríbala en el campo «Palabra clave principal» del artículo. La revisión SEO le dice dónde falta.</li>
    <li>Póngala en el título, en la descripción para Google y en el primer párrafo, de forma natural.</li>
    <li>Use subtítulos (H2) con variaciones: «precio de la troncal SIP», «cómo contratar una troncal SIP».</li>
    <li>Responda de verdad la pregunta del cliente, con ejemplos de Colombia. Al final invite a pedir la asesoría sin costo.</li>
    <li>Enlace a otro artículo o a la página de inicio (por ejemplo /#servicios o /#contacto).</li>
  </ol>
  <p class="peq">Para ver cuántas personas buscan cada palabra al mes use el <a href="https://ads.google.com/aw/keywordplanner/home" target="_blank" rel="noopener">Planificador de palabras clave de Google Ads ↗</a> (sin costo, con una cuenta de Google Ads) o <a href="https://trends.google.com/trends/explore?geo=CO" target="_blank" rel="noopener">Google Trends ↗</a>.</p>
</section>
<?php pie();
