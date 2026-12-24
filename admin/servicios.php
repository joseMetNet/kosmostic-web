<?php
/* Panel Kosmostic — textos de las pestañas de servicios */
declare(strict_types=1);
require __DIR__ . '/../privado/lib/admin.php';
$u = requiere_login();
$campos = ['t' => ['Nombre de la pestaña', 60, false], 'k' => ['Antetítulo', 60, false], 'd' => ['Descripción', 600, true], 'b' => ['Texto del botón', 60, false],
    'f' => ['Características (una por renglón)', 1500, true], 'c' => ['Ideal para (uno por renglón)', 600, true]];
$sv = cms_servicios();
$en = json_decode(cms_valor('_servicios', 'en', '{}'), true) ?: [];
$enDe = fn(string $es) => $en[cms_norm($es)] ?? cms_en_de($es);
$err = []; $ok = isset($_GET['ok']) ? 'Servicios guardados y publicados.' : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) $err[] = 'La página estuvo abierta mucho tiempo. Intente de nuevo.';
    else {
        $guardar = []; $nuevoEn = [];
        foreach ($sv as $s) {
            $p = $_POST['s'][$s['id']] ?? [];
            $x = [];
            foreach ($campos as $c => [$nombre, $max, $multi]) {
                $es = marcas_limpiar((string)($p[$c] ?? ''), $max); $ing = marcas_limpiar((string)($p[$c . '_en'] ?? ''), $max);
                if (in_array($c, ['f', 'c'], true)) {
                    $lista = array_values(array_filter(array_map('trim', explode("\n", str_replace('*', '', $es))), 'strlen'));
                    $listaEn = array_values(array_filter(array_map('trim', explode("\n", str_replace('*', '', $ing))), 'strlen'));
                    if (!$lista) { $err[] = $s['t'] . ': «' . $nombre . '» no puede quedar vacío.'; continue; }
                    if ($listaEn && count($listaEn) !== count($lista)) { $err[] = $s['t'] . ': en «' . $nombre . '» el inglés debe tener los mismos renglones que el español.'; continue; }
                    $x[$c] = $lista;
                    foreach ($listaEn as $i => $l) $nuevoEn[cms_norm($lista[$i])] = $l;
                } else {
                    $es = str_replace(['*', "\n"], ['', ' '], $es); $ing = str_replace(['*', "\n"], ['', ' '], $ing);
                    if ($es === '') { $err[] = $s['t'] . ': «' . $nombre . '» no puede quedar vacío.'; continue; }
                    $x[$c] = $es;
                    if ($ing !== '') $nuevoEn[cms_norm($es)] = $ing;
                }
            }
            $guardar[$s['id']] = $x;
        }
        if (!$err) {
            cms_guardar('_servicios', 'json', json_encode($guardar, JSON_UNESCAPED_UNICODE), null, $u['usuario']);
            cms_guardar('_servicios', 'en', json_encode($nuevoEn, JSON_UNESCAPED_UNICODE), null, $u['usuario']);
            header('Location: servicios.php?ok=1'); exit;
        }
    }
}
cabecera('Servicios', 'servicios.php');
?>
<div class="det-head"><div><h1>Servicios</h1><p class="sub">Los textos de las pestañas de la sección «Servicios». Los servicios y su orden se mantienen; aquí cambia lo que dice cada uno.</p></div>
<a class="btn-sec" href="/#servicios" target="_blank" rel="noopener">Ver en la página ↗</a></div>
<?= $ok ? aviso($ok) : '' ?><?php foreach ($err as $x) echo aviso($x, 'error'); ?>
<form method="post" class="campos">
<?= csrf_campo() ?>
<?php foreach ($sv as $s): ?>
  <details class="caja plegable"<?= $s === $sv[0] ? ' open' : '' ?>><summary><b><?= e($s['t']) ?></b><small><?= e($s['k']) ?></small></summary>
  <div class="grid2 estrecho">
  <?php foreach ($campos as $c => [$nombre, $max, $multi]):
      $vEs = is_array($s[$c]) ? implode("\n", $s[$c]) : (string)$s[$c];
      $vEn = is_array($s[$c]) ? implode("\n", array_map(fn($l) => $enDe($l), $s[$c])) : $enDe((string)$s[$c]);
      if (is_array($s[$c]) && !array_filter(array_map(fn($l) => $enDe($l), $s[$c]))) $vEn = ''; ?>
    <label><?= e($nombre) ?><?= $multi ? '<textarea name="s[' . e($s['id']) . '][' . $c . ']" rows="' . (is_array($s[$c]) ? count($s[$c]) + 1 : 4) . '">' . e($vEs) . '</textarea>' : '<input type="text" name="s[' . e($s['id']) . '][' . $c . ']" value="' . e($vEs) . '">' ?></label>
    <label class="en">En inglés<?= $multi ? '<textarea name="s[' . e($s['id']) . '][' . $c . '_en]" rows="' . (is_array($s[$c]) ? count($s[$c]) + 1 : 4) . '">' . e($vEn) . '</textarea>' : '<input type="text" name="s[' . e($s['id']) . '][' . $c . '_en]" value="' . e($vEn) . '">' ?></label>
  <?php endforeach; ?>
  </div></details>
<?php endforeach; ?>
  <div class="barra-guardar"><button class="btn" type="submit">Guardar y publicar</button><span>Los cambios se ven de inmediato en la página.</span></div>
</form>
<?php pie();
