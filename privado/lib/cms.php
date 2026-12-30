<?php
/* Kosmostic — contenido editable: textos, fotos y enlaces de la página, servicios, preguntas y blog.
   La página es index.html (la misma que está en Vercel). Cada texto, foto o enlace editable lleva
   data-k="kN" y su lista está en privado/campos.json (la genera herramientas/cms_marcar.py).
   index.php toma index.html y le aplica lo que se cambió en el panel. */
declare(strict_types=1);

/* ---------- lista de campos editables ---------- */
function cms_manifiesto(): array {
    static $m = null;
    if ($m === null) $m = json_decode((string)file_get_contents(dirname(__DIR__) . '/campos.json'), true) ?: ['secciones' => [], 'campos' => []];
    return $m;
}
function cms_campo(string $clave): ?array { return cms_manifiesto()['campos'][$clave] ?? null; }

/* Diccionario español → inglés de i18n.js (para mostrar el inglés actual en el panel) */
function cms_dic_en(): array {
    static $d = null;
    if ($d !== null) return $d;
    $s = (string)@file_get_contents(kos_raiz() . '/i18n.js');
    $i = strpos($s, 'var EN=');
    $d = [];
    if ($i !== false) { $j = strpos($s, '};', $i); $d = json_decode(substr($s, $i + 7, $j - $i - 6), true) ?: []; }
    return $d;
}
function cms_norm(string $s): string { return trim(preg_replace('/\s+/u', ' ', $s)); }
function cms_en_de(string $es): string { return cms_dic_en()[cms_norm($es)] ?? ''; }

/* Todo lo guardado: [clave][campo] => ['valor' => ..., 'valor_en' => ...] */
function cms_ediciones(): array {
    static $e = null;
    if ($e !== null) return $e;
    $e = [];
    foreach (db()->query('SELECT clave, campo, valor, valor_en, actualizado, actualizado_por FROM ediciones') as $f) $e[$f['clave']][$f['campo']] = $f;
    return $e;
}
function cms_valor(string $clave, string $campo, string $defecto = ''): string { return (string)(cms_ediciones()[$clave][$campo]['valor'] ?? $defecto); }

/* Valor actual de cada campo (lo editado o el original), en español e inglés */
function cms_valores_actuales(): array {
    $ed = cms_ediciones(); $r = [];
    foreach (cms_manifiesto()['campos'] as $k => $m) {
        foreach ($m['campos'] as $campo => $o) {
            if ($campo === 'aria') continue;
            $g = $ed[$k][$campo] ?? null;
            $r[$k][$campo] = ['es' => $g ? (string)$g['valor'] : (string)$o['es'], 'en' => $g ? (string)($g['valor_en'] ?? '') : (string)($o['en'] ?? ''), 'editado' => (bool)$g];
        }
    }
    return $r;
}

/* Guarda un campo (y deja rastro en el historial) */
function cms_guardar(string $clave, string $campo, string $valor, ?string $en, string $usuario): void {
    $antes = cms_ediciones()[$clave][$campo] ?? null;
    if ($antes && $antes['valor'] === $valor && (string)$antes['valor_en'] === (string)$en) return;
    db()->prepare('REPLACE INTO ediciones (clave, campo, valor, valor_en, actualizado, actualizado_por) VALUES (?,?,?,?,?,?)')
        ->execute([$clave, $campo, $valor, $en, ahora(), $usuario]);
    db()->prepare('INSERT INTO historial (creado, usuario, clave, campo, antes, antes_en, despues) VALUES (?,?,?,?,?,?,?)')
        ->execute([ahora(), $usuario, $clave, $campo, $antes['valor'] ?? null, $antes['valor_en'] ?? null, $valor]);
    pagina_cambiada();
}
/* Vuelve al texto original de la página */
function cms_restaurar(string $clave, string $campo, string $usuario): void {
    $antes = cms_ediciones()[$clave][$campo] ?? null;
    if (!$antes) return;
    db()->prepare('DELETE FROM ediciones WHERE clave = ? AND campo = ?')->execute([$clave, $campo]);
    db()->prepare('INSERT INTO historial (creado, usuario, clave, campo, antes, antes_en, despues) VALUES (?,?,?,?,?,?,NULL)')
        ->execute([ahora(), $usuario, $clave, $campo, $antes['valor'], $antes['valor_en']]);
    pagina_cambiada();
}
function pagina_cambiada(): void { cache_borrar('pagina_'); }

/* Valida y guarda lo que llega del panel para un campo. Devuelve '' si salió bien o el error. */
function cms_guardar_campo(string $k, string $campo, string $es, string $en, string $usuario, ?array $archivo = null): string {
    $m = cms_campo($k);
    if (!$m || !isset($m['campos'][$campo]) || $campo === 'aria') return 'Ese campo no se puede editar.';
    $o = $m['campos'][$campo];
    if ($campo === 'texto') {
        $es = marcas_limpiar($es); $en = marcas_limpiar($en);
        if ($es === '') return 'El texto no puede quedar vacío.';
        if ($en !== '' && marcas_parejas($es, $en) === null) return 'El texto en inglés debe tener los mismos renglones y resaltados (** y *) que el español.';
    } elseif ($campo === 'href') {
        $es = url_valida($es); $en = '';
        if ($es === '') return 'El enlace no es válido. Escriba una dirección que empiece por https://, un correo o un teléfono.';
    } elseif ($campo === 'alt') {
        $es = mb_substr(trim(strip_tags($es)), 0, 200); $en = mb_substr(trim(strip_tags($en)), 0, 200);
    } elseif ($campo === 'src') {
        if (!$archivo) return '';
        try { $es = subir_imagen($archivo, ($m['etiqueta'] ?? '') === 'Logo' ? 700 : 1800); } catch (RuntimeException $ex) { return $ex->getMessage(); }
        $en = '';
    }
    $orig = (string)$o['es']; $origEn = (string)($o['en'] ?? '');
    if ($es === $orig && ($en === $origEn || $en === '')) cms_restaurar($k, $campo, $usuario);
    else cms_guardar($k, $campo, $es, $en === '' ? null : $en, $usuario);
    return '';
}

/* ---------- texto con marcas sencillas ----------
   **negrita**, *cursiva* y saltos de línea. Nada más: así el cliente no puede romper el diseño. */
function marcas_limpiar(string $s, int $max = 4000): string {
    $s = str_replace(["\r\n", "\r"], "\n", $s);
    $s = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $s) ?? '';
    $s = strip_tags($s);
    $s = preg_replace("/[ \t]+/u", ' ', $s) ?? '';
    $s = preg_replace("/ *\n */u", "\n", $s) ?? '';
    return trim(mb_substr($s, 0, $max));
}
function marcas_html(string $s, string $negrita = 'b'): string {
    $h = htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $h = preg_replace('/\*\*(.+?)\*\*/su', "<$negrita>$1</$negrita>", $h);
    $h = preg_replace('/\*(.+?)\*/su', '<em>$1</em>', $h);
    return str_replace("\n", '<br>', $h);
}
/* Trozos de texto que el traductor de la página ve por separado */
function marcas_segmentos(string $s): array {
    $p = preg_split('/\*\*|\*|\n|^\s*-\s+/mu', $s) ?: [];
    return array_values(array_filter(array_map('cms_norm', $p), fn($x) => $x !== ''));
}
/* Parejas español → inglés; null si no tienen la misma forma */
function marcas_parejas(string $es, string $en): ?array {
    $a = marcas_segmentos($es); $b = marcas_segmentos($en);
    if (count($a) !== count($b)) return null;
    return $a ? array_combine($a, $b) : [];
}

/* ---------- enlaces y fotos ---------- */
function url_valida(string $u): string {
    $u = trim($u);
    if ($u === '') return '';
    if (preg_match('#^(https?://|mailto:|tel:|/|\#|img/|subidas/)[^\s<>"\']*$#i', $u)) return $u;
    if (preg_match('/^\+?[\d\s().-]{7,}$/', $u)) return 'tel:' . preg_replace('/[^\d+]/', '', $u);   // escribieron solo un teléfono
    if (preg_match('/^[^@\s]+@[^@\s]+\.[a-z]{2,}$/i', $u)) return 'mailto:' . $u;                      // escribieron solo un correo
    if (preg_match('/^[a-z0-9.-]+\.[a-z]{2,}(\/[^\s<>"\']*)?$/i', $u)) return 'https://' . $u;          // sin https://
    return '';
}

/* Guarda una imagen subida: la gira si viene de celular, la achica y la guarda en webp (o jpg/png).
   Devuelve la ruta pública (sin barra inicial, como las fotos de la página). */
function subir_imagen(array $f, int $anchoMax = 1600): string {
    if (($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) throw new RuntimeException(error_subida((int)($f['error'] ?? 4)));
    if ($f['size'] > 12 * 1024 * 1024) throw new RuntimeException('La imagen pesa más de 12 MB.');
    $info = @getimagesize($f['tmp_name']);
    $tipos = [IMAGETYPE_JPEG => 'imagecreatefromjpeg', IMAGETYPE_PNG => 'imagecreatefrompng', IMAGETYPE_WEBP => 'imagecreatefromwebp'];
    if (!$info || !isset($tipos[$info[2]]) || !function_exists($tipos[$info[2]])) throw new RuntimeException('La imagen debe ser JPG, PNG o WEBP.');
    if ($info[0] * $info[1] > 40000000) throw new RuntimeException('La imagen es demasiado grande en píxeles.');
    $img = @$tipos[$info[2]]($f['tmp_name']);
    if (!$img) throw new RuntimeException('No se pudo leer la imagen.');
    $alfa = $info[2] !== IMAGETYPE_JPEG;
    if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
        $o = (int)(@exif_read_data($f['tmp_name'])['Orientation'] ?? 1);
        $giro = [3 => 180, 6 => -90, 8 => 90][$o] ?? 0;
        if ($giro) $img = imagerotate($img, $giro, 0);
    }
    $w = imagesx($img); $h = imagesy($img);
    if ($w > $anchoMax) {
        $nh = (int)round($h * $anchoMax / $w);
        $n = imagecreatetruecolor($anchoMax, $nh);
        if ($alfa) { imagealphablending($n, false); imagesavealpha($n, true); imagefill($n, 0, 0, imagecolorallocatealpha($n, 0, 0, 0, 127)); }
        imagecopyresampled($n, $img, 0, 0, 0, 0, $anchoMax, $nh, $w, $h);
        $img = $n;
    }
    if ($alfa) { imagealphablending($img, false); imagesavealpha($img, true); }
    $dir = 'subidas/' . date('Y-m');
    if (!is_dir(kos_raiz() . '/' . $dir) && !mkdir(kos_raiz() . '/' . $dir, 0755, true)) throw new RuntimeException('No se pudo crear la carpeta de subidas.');
    $base = $dir . '/' . date('d-His') . '-' . bin2hex(random_bytes(3));
    if (function_exists('imagewebp')) { imagewebp($img, kos_raiz() . '/' . $base . '.webp', 82); return $base . '.webp'; }
    if ($alfa) { imagepng($img, kos_raiz() . '/' . $base . '.png', 8); return $base . '.png'; }
    imagejpeg($img, kos_raiz() . '/' . $base . '.jpg', 84);
    return $base . '.jpg';
}
function error_subida(int $c): string {
    return [UPLOAD_ERR_INI_SIZE => 'La imagen supera el límite de subida del hosting (vea la guía).',
        UPLOAD_ERR_FORM_SIZE => 'La imagen es demasiado grande.', UPLOAD_ERR_PARTIAL => 'La imagen se subió a medias. Intente de nuevo.',
        UPLOAD_ERR_NO_FILE => 'No se eligió ninguna imagen.'][$c] ?? 'No se pudo subir la imagen (código ' . $c . ').';
}

/* ---------- servicios y preguntas (vienen en bloques JSON dentro de index.html) ---------- */
function cms_bloque_original(string $id): array {
    $h = (string)file_get_contents(kos_raiz() . '/index.html');
    if (!preg_match('#<script type="application/json" id="' . preg_quote($id, '#') . '">(.*?)</script>#s', $h, $m)) return [];
    return json_decode($m[1], true) ?: [];
}
function cms_servicios(): array {
    $orig = cms_bloque_original('cms-servicios');
    $g = json_decode(cms_valor('_servicios', 'json', ''), true);
    $out = [];
    foreach ($orig as $i => $s) {
        $s['b'] = $s['b'] ?? ('Quiero ' . $s['sh']);
        $x = is_array($g[$s['id']] ?? null) ? $g[$s['id']] : [];
        foreach (['t', 'k', 'd', 'b', 'f', 'c'] as $c) if (isset($x[$c])) $s[$c] = $x[$c];
        $out[] = $s;
    }
    return $out;
}
function cms_faq(): array {
    $orig = cms_bloque_original('cms-faq');
    $g = json_decode(cms_valor('_faq', 'json', ''), true);
    return is_array($g) && count($g) === count($orig) ? $g : $orig;
}
/* Respuesta de una pregunta: párrafos separados por línea en blanco y viñetas con "- " */
function faq_html(string $t): string {
    $h = '';
    foreach (preg_split("/\n\s*\n/u", trim($t)) as $bloque) {
        $lineas = array_values(array_filter(array_map('trim', explode("\n", $bloque)), 'strlen'));
        if (!$lineas) continue;
        if (count(array_filter($lineas, fn($l) => str_starts_with($l, '- '))) === count($lineas)) {
            $h .= '<ul>' . implode('', array_map(fn($l) => '<li>' . marcas_html(substr($l, 2)) . '</li>', $lineas)) . '</ul>';
        } else $h .= '<p>' . marcas_html(implode("\n", $lineas)) . '</p>';
    }
    return $h;
}
function faq_texto(string $html): string {
    $s = preg_replace('#</p>\s*<p>|</p>\s*<ul>|</ul>\s*<p>#', "\n\n", $html);
    $s = preg_replace('#<li>#', "- ", $s);
    $s = preg_replace('#</li>\s*#', "\n", $s);
    $s = preg_replace('#</?(b|strong)>#', '**', $s);
    $s = preg_replace('#</?em>#', '*', $s);
    $s = preg_replace('#<br\s*/?>#', "\n", $s);
    return trim(html_entity_decode(strip_tags($s), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
}
function json_en_script(mixed $v): string {
    return str_replace('</', '<\/', json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
}

/* ---------- la página con los cambios ---------- */
function pagina_render(bool $editar = false): string {
    // la clave cambia si se sube un index.html o i18n.js nuevo, así no queda la versión vieja en caché
    $clave = 'pagina_inicio_' . @filemtime(kos_raiz() . '/index.html') . '_' . @filemtime(kos_raiz() . '/i18n.js');
    if (!$editar && ($c = cache_get($clave))) return $c;
    $h = (string)file_get_contents(kos_raiz() . '/index.html');
    $man = cms_manifiesto()['campos'];
    $extra = [];   // traducciones de lo editado: español => inglés
    foreach (cms_ediciones() as $k => $campos) {
        $m = $man[$k] ?? null;
        if (!$m) continue;
        $tag = $m['tag'];
        foreach ($campos as $campo => $f) {
            $v = (string)$f['valor']; $en = (string)($f['valor_en'] ?? '');
            if ($campo === 'texto') {
                $neg = $m['campos']['texto']['negrita'] ?? 'b';
                $h = preg_replace_callback('#(<' . $tag . '\b[^>]*\bdata-k="' . $k . '"[^>]*>)(.*?)(</' . $tag . '>)#s',
                    fn($x) => $x[1] . marcas_html($v, $neg) . $x[3], $h, 1);
                if ($en !== '' && ($p = marcas_parejas($v, $en))) $extra += $p;
            } elseif (in_array($campo, ['href', 'src', 'alt'], true)) {
                $h = preg_replace_callback('#<' . $tag . '\b[^>]*\bdata-k="' . $k . '"[^>]*>#',
                    fn($x) => atributo_poner($x[0], $campo, $v), $h);
                if ($campo === 'alt' && $en !== '') $extra[cms_norm($v)] = $en;
            }
        }
    }
    // servicios y preguntas editados
    $sv = cms_servicios();
    $h = preg_replace_callback('#(<script type="application/json" id="cms-servicios">).*?(</script>)#s', fn($x) => $x[1] . json_en_script($sv) . $x[2], $h, 1);
    $h = preg_replace_callback('#(<script type="application/json" id="cms-faq">).*?(</script>)#s', fn($x) => $x[1] . json_en_script(cms_faq()) . $x[2], $h, 1);
    $extra += json_decode(cms_valor('_servicios', 'en', '{}'), true) ?: [];
    $extra += json_decode(cms_valor('_faq', 'en', '{}'), true) ?: [];

    // datos para Google
    $tit = cms_valor('_seo', 'titulo'); $des = cms_valor('_seo', 'descripcion');
    if ($tit !== '') $h = preg_replace('#<title>.*?</title>#s', '<title>' . e($tit) . '</title>', $h, 1);
    if ($des !== '') {
        $h = preg_replace('#(<meta name="description" content=")[^"]*(")#', '${1}' . str_replace(['\\', '$'], ['\\\\', '\$'], e($des)) . '$2', $h, 1);
        $h = preg_replace('#(<meta property="og:description" content=")[^"]*(")#', '${1}' . str_replace(['\\', '$'], ['\\\\', '\$'], e($des)) . '$2', $h, 1);
    }
    if ($tit !== '') $h = preg_replace('#(<meta property="og:title" content=")[^"]*(")#', '${1}' . str_replace(['\\', '$'], ['\\\\', '\$'], e($tit)) . '$2', $h, 1);

    // blog: enlace en el menú y últimos artículos antes de las preguntas
    $art = blog_publicados(3);
    if ($art) {
        $h = preg_replace('#(<a href="\#faq"[^>]*>Preguntas</a>)#', '$1<a href="/blog/">Blog</a>', $h, 1);
        $h = str_replace('<section class="band faqsec" id="faq">', blog_bloque_inicio($art) . "\n" . '<section class="band faqsec" id="faq">', $h);
    }
    // opiniones de visitantes que autorizaron publicarlas y que el equipo eligió mostrar
    $h = str_replace("</div>\n<div class=\"gwidget rv\" id=\"greviews\"", opiniones_publicadas_html() . "</div>\n<div class=\"gwidget rv\" id=\"greviews\"", $h);
    // traducciones de lo editado y medición de Google Analytics
    $inyectar = $extra ? '<script>window.__I18N_EXTRA=' . json_en_script($extra) . ';</script>' . "\n" : '';
    $h = str_replace('<script src="i18n.js">', $inyectar . '<script src="i18n.js">', $h);
    $h = str_replace('</head>', ga_etiqueta() . '<meta name="kos-api" content="/api/opinion.php">' . "\n" . '</head>', $h);
    if (!$editar) cache_set($clave, $h, 86400);
    return $h;
}
function atributo_poner(string $tagHtml, string $attr, string $valor): string {
    $v = htmlspecialchars($valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    if (preg_match('#\s' . $attr . '="[^"]*"#', $tagHtml)) return preg_replace_callback('#\s' . $attr . '="[^"]*"#', fn() => ' ' . $attr . '="' . $v . '"', $tagHtml, 1);
    return preg_replace('#\s*/?>$#', ' ' . $attr . '="' . $v . '"$0', $tagHtml, 1);
}

/* Etiqueta de Google Analytics con los eventos que interesan a Kosmostic */
function ga_etiqueta(): string {
    $id = (string)(kos_config()['ga4']['medicion'] ?? '');
    if (!preg_match('/^G-[A-Z0-9]{4,}$/', $id)) return '';
    return '<script async src="https://www.googletagmanager.com/gtag/js?id=' . $id . '"></script>'
        . '<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments)}gtag("js",new Date());gtag("config","' . $id . '");'
        . '(function(){var ev=function(n,p){try{gtag("event",n,p||{})}catch(e){}};'
        . 'document.addEventListener("click",function(e){var a=e.target.closest&&e.target.closest("a,button");if(!a)return;var h=a.getAttribute("href")||"";'
        . 'if(/wa\.me|whatsapp/i.test(h))ev("clic_whatsapp");else if(/^tel:/i.test(h))ev("clic_llamada");else if(/^mailto:/i.test(h))ev("clic_correo");'
        . 'else if(/wompi|stripe/i.test(h))ev("clic_pago",{medio:/wompi/i.test(h)?"wompi":"stripe"});else if(/recargavoip|bu\.?-?tic/i.test(h))ev("clic_zona_clientes");'
        . 'else if(/instagram|facebook|tiktok|youtube/i.test(h))ev("clic_redes");else if(a.id==="vopen")ev("video_institucional");else if(a.id==="langsw")ev("cambio_idioma");'
        . 'else if(/^\/blog\//.test(h))ev("clic_blog")},true);'
        . 'addEventListener("kos:lead",function(){ev("solicitud_asesoria");ev("generate_lead")})})();</script>' . "\n";
}

/* ---------- blog ---------- */
function blog_publicados(int $limite = 50, int $saltar = 0): array {
    $st = db()->prepare("SELECT id, slug, titulo, descripcion, categoria, portada, portada_alt, publicado, autor, contenido FROM articulos WHERE estado = 'publicado' AND publicado <= ? ORDER BY publicado DESC LIMIT " . (int)$limite . ' OFFSET ' . (int)$saltar);
    $st->execute([ahora()]);
    return $st->fetchAll();
}
function blog_fecha(string $f): string {
    $m = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
    $t = strtotime($f);
    return date('j', $t) . ' de ' . $m[(int)date('n', $t) - 1] . ' de ' . date('Y', $t);
}
function blog_minutos(string $html): int { return max(1, (int)round(str_word_count(strip_tags($html)) / 200)); }
function blog_bloque_inicio(array $art): string {
    $h = '<section class="band light" id="blog-inicio" style="padding-top:72px;padding-bottom:72px"><div class="wrap">'
        . '<div class="head rv"><div><span class="kick">BLOG</span><h2>Guías para comunicar mejor tu empresa</h2></div><p><a class="btn ghost" style="color:#0e1630;border-color:#cfd6e6" href="/blog/">Ver todos los artículos</a></p></div>'
        . '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,300px),1fr));gap:20px">';
    foreach ($art as $a) {
        $img = $a['portada'] ? '<img src="/' . e(ltrim($a['portada'], '/')) . '" alt="' . e($a['portada_alt'] ?: $a['titulo']) . '" loading="lazy" style="width:100%;aspect-ratio:16/9;object-fit:cover;border-radius:14px 14px 0 0">' : '';
        $h .= '<a class="rv" href="/blog/' . e($a['slug']) . '" style="display:flex;flex-direction:column;background:#fff;border:1px solid #e6e9f2;border-radius:16px;color:#0e1630;overflow:hidden">'
            . $img . '<span style="display:flex;flex-direction:column;gap:8px;padding:18px 20px 22px"><small style="color:#00a5d2;font-weight:700;letter-spacing:1px;text-transform:uppercase;font-size:12px">' . e($a['categoria'] ?: 'Artículo') . ' · ' . e(blog_fecha($a['publicado'])) . '</small>'
            . '<b style="font-family:\'Space Grotesk\',sans-serif;font-size:19px;line-height:1.25">' . e($a['titulo']) . '</b>'
            . '<span style="color:#4a5578;font-size:15px;line-height:1.5">' . e(mb_strimwidth((string)$a['descripcion'], 0, 150, '…')) . '</span></span></a>';
    }
    return $h . '</div></div></section>';
}
function slug_de(string $t): string {
    $t = mb_strtolower(trim($t));
    $t = strtr($t, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n', 'à' => 'a', 'è' => 'e', 'ì' => 'i', 'ò' => 'o', 'ù' => 'u']);
    $t = preg_replace('/[^a-z0-9]+/', '-', $t);
    return trim(substr(trim($t, '-'), 0, 90), '-');
}

/* Limpia el HTML del editor del blog: solo deja etiquetas de texto, enlaces e imágenes */
function blog_limpiar(string $html): string {
    $permitidas = ['p' => [], 'h2' => [], 'h3' => [], 'strong' => [], 'b' => [], 'em' => [], 'i' => [], 'u' => [], 'ul' => [], 'ol' => [], 'li' => [],
        'blockquote' => [], 'a' => ['href'], 'img' => ['src', 'alt'], 'br' => [], 'figure' => [], 'figcaption' => [], 'table' => [], 'thead' => [], 'tbody' => [], 'tr' => [], 'th' => [], 'td' => []];
    $doc = new DOMDocument();
    libxml_use_internal_errors(true);
    $doc->loadHTML('<?xml encoding="utf-8"?><div id="r">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET);
    libxml_clear_errors();
    $raiz = $doc->getElementById('r') ?? $doc->documentElement;
    $limpiar = function (DOMNode $n) use (&$limpiar, $permitidas, $doc) {
        foreach (iterator_to_array($n->childNodes) as $c) {
            if ($c instanceof DOMText) continue;
            if (!$c instanceof DOMElement) { $n->removeChild($c); continue; }
            $tag = strtolower($c->tagName);
            if (in_array($tag, ['script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'button', 'svg', 'math', 'noscript', 'template'], true)) { $n->removeChild($c); continue; }
            $limpiar($c);
            if ($tag === 'h1') $tag = 'h2';
            if (in_array($tag, ['h4', 'h5', 'h6'], true)) $tag = 'h3';
            if ($tag === 'div' || $tag === 'section' || $tag === 'article') $tag = 'p';
            if (!isset($permitidas[$tag])) {   // etiqueta no permitida: se queda solo el texto
                while ($c->firstChild) $n->insertBefore($c->firstChild, $c);
                $n->removeChild($c); continue;
            }
            $nuevo = $doc->createElement($tag);
            foreach ($permitidas[$tag] as $at) {
                $v = trim((string)$c->getAttribute($at));
                if ($at === 'href') { $v = url_valida($v); if ($v === '') continue; }
                if ($at === 'src' && !preg_match('#^(/?subidas/|/?img/|https://)#', $v)) continue;
                if ($v !== '' || $at === 'alt') $nuevo->setAttribute($at, mb_substr($v, 0, 500));
            }
            if ($tag === 'a' && preg_match('#^https?://#', $nuevo->getAttribute('href')) && !str_contains($nuevo->getAttribute('href'), parse_url(kos_sitio(), PHP_URL_HOST) ?: 'kosmostic.com')) {
                $nuevo->setAttribute('target', '_blank'); $nuevo->setAttribute('rel', 'noopener');
            }
            if ($tag === 'img') { if (!$nuevo->hasAttribute('src')) { $n->removeChild($c); continue; } $nuevo->setAttribute('loading', 'lazy'); }
            while ($c->firstChild) $nuevo->appendChild($c->firstChild);
            $n->replaceChild($nuevo, $c);
        }
    };
    $limpiar($raiz);
    $out = '';
    foreach ($raiz->childNodes as $c) $out .= $doc->saveHTML($c);
    $out = preg_replace('#<p>(\s|&nbsp;|<br>)*</p>#u', '', $out);
    return trim(mb_substr($out, 0, 400000));
}

/* Revisión SEO de un artículo (la misma que muestra el editor). Devuelve [puntaje, lista de puntos] */
function seo_revision(array $a): array {
    $kw = mb_strtolower(trim((string)($a['palabra_clave'] ?? '')));
    $tit = (string)(($a['titulo_seo'] ?? '') ?: ($a['titulo'] ?? ''));
    $des = (string)($a['descripcion'] ?? ''); $html = (string)($a['contenido'] ?? '');
    $txt = trim(preg_replace('/\s+/u', ' ', strip_tags(str_replace('<', ' <', $html))));
    $pal = $txt === '' ? 0 : count(preg_split('/\s+/u', $txt));
    preg_match('#<p[^>]*>(.*?)</p>#s', $html, $p1);
    $tiene = fn(string $t) => $kw !== '' && str_contains(slug_de($t), slug_de($kw));
    $pts = [
        ['Tiene palabra clave principal', $kw !== '', 10],
        ['La palabra clave está en el título', $tiene($tit), 15],
        ['La palabra clave está en la descripción', $tiene($des), 10],
        ['La palabra clave está en la dirección (URL)', $tiene((string)($a['slug'] ?? '')), 10],
        ['La palabra clave está en el primer párrafo', $tiene(strip_tags($p1[1] ?? '')), 10],
        ['La palabra clave está en un subtítulo', (bool)preg_match_all('#<h[23][^>]*>(.*?)</h[23]>#s', $html, $hs) && array_filter($hs[1], fn($h) => $tiene(strip_tags($h))), 10],
        ['Título de 30 a 60 caracteres', mb_strlen($tit) >= 30 && mb_strlen($tit) <= 60, 5],
        ['Descripción de 120 a 160 caracteres', mb_strlen($des) >= 120 && mb_strlen($des) <= 160, 5],
        ['Al menos 600 palabras (' . $pal . ')', $pal >= 600, 10],
        ['Tiene subtítulos para ordenar el texto', (bool)preg_match('#<h2#', $html), 5],
        ['Tiene foto de portada con descripción', !empty($a['portada']) && !empty($a['portada_alt']), 5],
        ['Enlaza a otra página de Kosmostic', (bool)preg_match('#href="(/|https?://(www\.)?kosmostic\.com)#', $html), 5],
    ];
    $total = 0; foreach ($pts as $x) if ($x[1]) $total += $x[2];
    return [$total, $pts];
}
function seo_puntaje(array $a): int { return seo_revision($a)[0]; }

/* Tarjetas de las opiniones publicadas, con el mismo diseño de «Lo que dicen de nosotros» */
function opiniones_publicadas_html(): string {
    try { $filas = db()->query('SELECT nombre, cargo, mensaje, estrellas FROM opiniones WHERE publicada = 1 AND permiso = 1 AND archivado = 0 ORDER BY id DESC LIMIT 6')->fetchAll(); }
    catch (Throwable $ex) { return ''; }
    $h = '';
    foreach ($filas as $r) {
        $n = trim((string)$r['nombre']) ?: 'Cliente Kosmostic';
        $pal = preg_split('/\s+/u', $n) ?: [$n];
        $ini = mb_strtoupper(mb_substr($pal[0], 0, 1) . (isset($pal[1]) ? mb_substr($pal[1], 0, 1) : ''));
        $est = (int)$r['estrellas'];
        $h .= '<figure class="quote rv" style="margin:0" data-noi18n>' . ($est ? '<div class="stars" role="img" aria-label="' . $est . ' de 5 estrellas">' . str_repeat('★', $est) . '</div>' : '')
            . '<blockquote>“' . e(trim((string)$r['mensaje'])) . '”</blockquote><figcaption><span class="ini">' . e($ini) . '</span><span><b>' . e($n) . '</b>' . e((string)$r['cargo']) . '</span></figcaption></figure>' . "\n";
    }
    return $h;
}
