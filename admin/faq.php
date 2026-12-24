<?php
/* Panel Kosmostic — preguntas frecuentes (texto de cada pregunta y respuesta) */
declare(strict_types=1);
require __DIR__ . '/../privado/lib/admin.php';
$u = requiere_login();
$faq = cms_faq();
$en = json_decode(cms_valor('_faq', 'en', '{}'), true) ?: [];
$enDe = fn(string $es) => $en[cms_norm($es)] ?? cms_en_de($es);
$err = []; $ok = isset($_GET['ok']) ? 'Preguntas guardadas y publicadas.' : '';

/* el inglés de una respuesta se arma con los trozos que traduce la página */
$respEn = function (string $html) use ($enDe): string {
    $txt = faq_texto($html); $out = $txt; $faltan = false;
    foreach (marcas_segmentos($txt) as $seg) { $t = $enDe($seg); if ($t === '') { $faltan = true; break; } $out = str_replace($seg, $t, $out); }
    return $faltan ? '' : $out;
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) $err[] = 'La página estuvo abierta mucho tiempo. Intente de nuevo.';
    else {
        $nueva = []; $nuevoEn = [];
        foreach ($faq as $i => $f) {
            $q = str_replace(["\n", '*'], [' ', ''], marcas_limpiar((string)($_POST['q'][$i] ?? ''), 300));
            $a = marcas_limpiar((string)($_POST['a'][$i] ?? ''), 4000);
            $qEn = str_replace(["\n", '*'], [' ', ''], marcas_limpiar((string)($_POST['q_en'][$i] ?? ''), 300));
            $aEn = marcas_limpiar((string)($_POST['a_en'][$i] ?? ''), 4000);
            if ($q === '' || $a === '') { $err[] = 'La pregunta ' . ($i + 1) . ' y su respuesta no pueden quedar vacías.'; continue; }
            $nueva[] = [$q, faq_html($a)];
            if ($qEn !== '') $nuevoEn[cms_norm($q)] = $qEn;
            if ($aEn !== '') {
                $p = marcas_parejas($a, $aEn);
                if ($p === null) { $err[] = 'Pregunta ' . ($i + 1) . ': la respuesta en inglés debe tener los mismos párrafos, viñetas y resaltados que la española.'; continue; }
                $nuevoEn += $p;
            }
        }
        if (!$err) {
            cms_guardar('_faq', 'json', json_encode($nueva, JSON_UNESCAPED_UNICODE), null, $u['usuario']);
            cms_guardar('_faq', 'en', json_encode($nuevoEn, JSON_UNESCAPED_UNICODE), null, $u['usuario']);
            header('Location: faq.php?ok=1'); exit;
        }
    }
}
cabecera('Preguntas frecuentes', 'faq.php');
?>
<div class="det-head"><div><h1>Preguntas frecuentes</h1><p class="sub">Cambie el texto de cada pregunta y su respuesta. En la respuesta separe los párrafos con una línea en blanco y haga viñetas empezando el renglón con «- ». Las preguntas frecuentes ayudan mucho en Google: responda con las palabras que usan sus clientes.</p></div>
<a class="btn-sec" href="/#faq" target="_blank" rel="noopener">Ver en la página ↗</a></div>
<?= $ok ? aviso($ok) : '' ?><?php foreach ($err as $x) echo aviso($x, 'error'); ?>
<form method="post" class="campos">
<?= csrf_campo() ?>
<?php foreach ($faq as $i => $f): $txt = faq_texto($f[1]); ?>
  <details class="caja plegable"<?= $i === 0 ? ' open' : '' ?>><summary><b><?= ($i + 1) . '. ' . e($f[0]) ?></b></summary>
  <div class="grid2 estrecho">
    <label>Pregunta<input type="text" name="q[<?= $i ?>]" value="<?= e($f[0]) ?>" maxlength="300"></label>
    <label class="en">En inglés<input type="text" name="q_en[<?= $i ?>]" value="<?= e($enDe($f[0])) ?>" maxlength="300"></label>
    <label>Respuesta<textarea name="a[<?= $i ?>]" rows="<?= min(14, 3 + (int)(mb_strlen($txt) / 110)) ?>"><?= e($txt) ?></textarea></label>
    <label class="en">En inglés<textarea name="a_en[<?= $i ?>]" rows="<?= min(14, 3 + (int)(mb_strlen($txt) / 110)) ?>"><?= e($respEn($f[1])) ?></textarea></label>
  </div></details>
<?php endforeach; ?>
  <div class="barra-guardar"><button class="btn" type="submit">Guardar y publicar</button><span>Los cambios se ven de inmediato en la página.</span></div>
</form>
<?php pie();
