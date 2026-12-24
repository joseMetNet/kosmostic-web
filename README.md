# Kosmostic · kosmostic.com

Página estática (index.html, i18n.js, img/, vid/) que se ve igual en Vercel y en el hosting.

En el hosting con PHP (GoDaddy) se suma el panel administrador y el blog:
- `index.php` sirve index.html con los cambios hechos en el panel.
- `admin/` panel (textos, fotos y enlaces, servicios, preguntas, blog, Analytics, palabras clave).
- `blog/` blog público. `sitemap.php` (/sitemap.xml).
- `privado/` librerías y `campos.json` (lista de lo editable). Nunca se sirve por web.

Si cambia index.html: correr `python3 herramientas/cms_marcar.py` para marcar lo nuevo y regenerar privado/campos.json.
Instalación: GUIA-INSTALACION.md.
