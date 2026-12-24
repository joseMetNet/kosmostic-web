<?php
/* Panel Kosmostic — abre la página en modo edición */
declare(strict_types=1);
require __DIR__ . '/../privado/lib/admin.php';
requiere_login();
cabecera('Editar sobre la página', 'visual.php');
?>
<h1>Editar sobre la página</h1>
<p class="sub">Se abre su página tal como la ven los visitantes. Pase el mouse por encima: lo que se puede cambiar se marca en azul. Toque un texto, una foto o un botón y cámbielo en el recuadro que aparece.</p>
<div class="pasos-vis">
  <div><b>1</b><span>Toque el texto, la foto o el botón que quiere cambiar.</span></div>
  <div><b>2</b><span>Escriba el texto nuevo (y su versión en inglés), elija otra foto o cambie a dónde lleva el botón.</span></div>
  <div><b>3</b><span>Toque <b>Guardar</b>. El cambio se publica de inmediato.</span></div>
</div>
<p><a class="btn" href="/?editar=1" target="_blank" rel="noopener">Abrir la página en modo edición ↗</a></p>
<p class="sub peq">Solo se pueden cambiar textos, fotos y enlaces, así el diseño se mantiene. Los servicios y las preguntas frecuentes se cambian en su menú. Si se equivoca, en <a href="historial.php">Historial de cambios</a> puede deshacer.</p>
<?php pie();
