<?php
/* Kosmostic — página de inicio servida desde el hosting.
   Toma index.html (la misma de Vercel) y le pone lo que se cambió en el panel. */
declare(strict_types=1);
require __DIR__ . '/privado/lib/bootstrap.php';
require __DIR__ . '/privado/lib/cms.php';

try {
    $editar = false;
    if (isset($_GET['editar']) && isset($_COOKIE[session_name_panel()])) {
        define('KOS_PUBLICO', true);
        require __DIR__ . '/privado/lib/admin.php';   // solo para quien tiene sesión en el panel
        $editar = (bool)usuario_actual();
    }
    $h = pagina_render($editar);
    if ($editar) {
        header('Cache-Control: no-store, private');
        header('X-Robots-Tag: noindex');
        $datos = ['csrf' => $_SESSION['csrf'], 'campos' => cms_manifiesto()['campos'], 'valores' => cms_valores_actuales()];
        $h = str_replace('</body>', '<link rel="stylesheet" href="/admin/visual.css?v=' . KOS_V . '"><script>window.KOS_EDIT=' . json_en_script($datos) . ';</script><script src="/admin/visual.js?v=' . KOS_V . '"></script></body>', $h);
    } else {
        header('Cache-Control: no-cache');
    }
    header('Content-Type: text/html; charset=utf-8');
    echo $h;
} catch (Throwable $ex) {
    // Si la base de datos falla, la página se sigue viendo con su contenido original
    registrar_error('inicio: ' . $ex->getMessage());
    header('Content-Type: text/html; charset=utf-8');
    readfile(__DIR__ . '/index.html');
}

function session_name_panel(): string { return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? '__Host-kos_panel' : 'kos_panel'; }
