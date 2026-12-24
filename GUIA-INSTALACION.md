# Kosmostic · Instalación de la página, el panel y el blog en GoDaddy

Plan: **Web Hosting Ultimate (cPanel)** de GoDaddy, el mismo de recargavoip.com.co. Allí se agrega kosmostic.com como un dominio más.
Tiempo aproximado: 40 minutos. No hace falta saber programar.

> Importante: **no cambie los registros MX ni TXT** del dominio (son los del correo). Solo se cambian los registros A y www del paso 9.

---

## 1. Entrar al cPanel
GoDaddy → **Mis productos** → **Web Hosting** (el de recargavoip.com.co) → **Administrar** → **cPanel Admin**.
En la columna derecha del cPanel anote la **Dirección IP compartida** (Shared IP Address). Se usa en el paso 9.

## 2. Agregar el dominio kosmostic.com
cPanel → **Dominios** → **Crear un dominio nuevo**.
- Dominio: `kosmostic.com`
- **Desmarque** «Compartir la raíz del documento» y deje como carpeta `public_html/kosmostic.com` (o la que proponga).
- Guardar.

## 3. Revisar la versión de PHP
cPanel → **Seleccionar versión de PHP** (o «MultiPHP Manager»).
- Para kosmostic.com elija **PHP 8.1 o superior** (ideal 8.2 / 8.3).
- Si aparece la lista de extensiones, deben estar activas: `pdo_mysql`, `gd`, `curl`, `mbstring`, `dom`, `exif`, `openssl` (normalmente ya lo están).

## 4. Crear la base de datos
cPanel → **Asistente de bases de datos MySQL**.
1. Nombre de la base: `kosmostic` (cPanel le pone un prefijo, por ejemplo `abc123_kosmostic`).
2. Usuario: `kosweb` con una contraseña fuerte (use el generador). **Anótela.**
3. Privilegios: marque **TODOS LOS PRIVILEGIOS**.

No hay que importar nada: el panel crea sus tablas solo la primera vez.

## 5. Subir los archivos
cPanel → **Administrador de archivos** → abra la carpeta del paso 2 (`public_html/kosmostic.com`).
1. Si hay archivos de prueba (`index.html` de bienvenida, `cgi-bin`), puede borrarlos.
2. **Cargar** → suba `kosmostic-sitio.zip`.
3. Clic derecho en el zip → **Extraer**. Deben quedar las carpetas `admin`, `blog`, `img`, `privado`, `subidas`, `vid` y los archivos `index.php`, `index.html`, `.htaccess`…
   (Para ver `.htaccess` y `.user.ini`: Configuración → «Mostrar archivos ocultos».)
4. Borre el zip.
5. Verifique que la carpeta `subidas` tenga permisos **755** (clic derecho → Cambiar permisos).

## 6. El archivo de configuración (fuera de public_html)
En el Administrador de archivos vaya a la carpeta de inicio (`/home/SU_USUARIO`, la que está **encima** de `public_html`).
1. Suba allí el archivo **`kos-config.php`** que viene junto a esta guía.
2. Clic derecho → **Editar** y complete:
   - `nombre`: el nombre completo de la base (con prefijo, ej. `abc123_kosmostic`)
   - `usuario`: el usuario completo (ej. `abc123_kosweb`)
   - `clave`: la contraseña del paso 4
   - `clave_instalacion`: ya viene con una frase segura generada; **anótela**, se usa en el paso 10.
3. Guardar.

## 7. Google Analytics (visitas y contactos)
**a) Que la página mida (5 minutos):**
1. Entre a https://analytics.google.com con la cuenta de Google de Kosmostic → **Administrar** → **Crear propiedad** «Kosmostic» (zona horaria Colombia, moneda COP).
2. Flujo de datos **Web** → `https://kosmostic.com`. Copie el **ID de medición** (empieza por `G-`).
3. En `kos-config.php` póngalo en `'medicion' => 'G-XXXXXXX'`.

La página ya envía estos eventos: solicitud de asesoría (formulario), clics a WhatsApp, llamadas, correo, pagos (Wompi / Stripe), zona de clientes, video institucional, redes sociales, blog y cambio de idioma.
Recomendado: en Analytics → Administrar → Eventos, marque `solicitud_asesoria` y `clic_whatsapp` como **eventos clave**.

**b) Ver las cifras dentro del panel (15 minutos, se puede hacer después):**
1. https://console.cloud.google.com → cree un proyecto «Kosmostic web».
2. **APIs y servicios → Biblioteca**: active **Google Analytics Data API** y **Google Search Console API**.
3. **IAM → Cuentas de servicio → Crear**: nombre «panel-kosmostic». Entre a ella → **Claves → Agregar clave → JSON**. Se descarga un archivo `.json`.
4. Copie el correo de la cuenta de servicio (termina en `iam.gserviceaccount.com`).
5. En Analytics → **Administrar → Administración de acceso a la propiedad → +** → pegue ese correo con rol **Lector**.
6. Suba el `.json` a `/home/SU_USUARIO/ga4-kosmostic.json` (fuera de public_html, igual que kos-config.php).
7. En `kos-config.php`: `'property_id' => '123456789'` (Administrar → Detalles de la propiedad → ID de la propiedad, solo números).

## 8. Google Search Console (qué buscan en Google)
1. https://search.google.com/search-console → **Agregar propiedad** → **Dominio** → `kosmostic.com`.
2. Google le da un registro **TXT**: agréguelo en GoDaddy → Dominios → kosmostic.com → **DNS → Agregar registro TXT** (nombre `@`). Este TXT es nuevo; no borre los demás.
3. Ya verificado: **Configuración → Usuarios y permisos → Agregar usuario** → el correo de la cuenta de servicio del paso 7b, permiso **Restringido**.
4. **Sitemaps** → envíe `https://kosmostic.com/sitemap.xml`.
5. En `kos-config.php`: `'search_console' => 'sc-domain:kosmostic.com'`.

## 9. Apuntar el dominio al hosting (cuando todo lo anterior esté listo)
Hoy kosmostic.com apunta al creador de sitios de GoDaddy (A `208.109.22.19`).
1. Si GoDaddy tiene el dominio conectado a **Websites + Marketing / Creador de sitios web**, desconéctelo primero (en ese producto → Configuración → Dominio).
2. GoDaddy → Dominios → kosmostic.com → **DNS**:
   - Registro **A**, nombre `@` → la **IP compartida** del paso 1.
   - Registro **CNAME**, nombre `www` → `@` (o `kosmostic.com`).
   - Si quedan registros A o CNAME de Vercel (`216.198.79.1`, `…vercel-dns…`), bórrelos.
   - **No toque MX ni TXT.**
3. Espere de 15 minutos a 2 horas.
4. cPanel → **SSL/TLS Status** → kosmostic.com y www → **Run AutoSSL** (el plan Ultimate incluye el certificado). La página siempre abre con https y sin www.

## 10. Crear el usuario administrador
Abra **https://kosmostic.com/admin/** → le pide la **clave de instalación** (la de `kos-config.php`), su nombre, usuario y contraseña (mínimo 10 caracteres con letras y números).
Este paso se hace una sola vez. Después, en **Usuarios**, puede crear un usuario «Editor de contenido» para cada persona del equipo.

## 11. Probar
- https://kosmostic.com se ve igual que antes.
- Panel → **Editar sobre la página** → cambie un texto → se ve al instante.
- Panel → **Escribir artículo** → publique uno de prueba → aparece en https://kosmostic.com/blog/ y en el inicio.
- https://kosmostic.com/sitemap.xml muestra la lista de páginas.

---

## Qué puede hacer el cliente en el panel
- **Editar sobre la página**: tocar un texto, una foto o un botón y cambiarlo (con su versión en inglés).
- **Textos, fotos y enlaces**: lo mismo, ordenado por secciones. Incluye «Datos para Google» (título y descripción del inicio).
- **Servicios** y **Preguntas frecuentes**: los textos de cada pestaña y de cada pregunta.
- **Historial de cambios**: todo queda registrado y se puede deshacer.
- **Blog**: escribir, programar y publicar artículos, con portada, revisión SEO y vista previa en Google.
- **Google Analytics**: visitas, de dónde llegan, qué hacen y cuántos contactos.
- **Palabras clave e ideas**: palabras recomendadas para el sector, ideas de artículos y, con Search Console, las búsquedas reales.

El panel **no** permite cambiar el diseño, mover o borrar secciones ni tocar el código: solo textos, fotos, enlaces y el blog.

## Problemas comunes
- **«Falta el archivo de configuración kos-config.php»**: el archivo no está en `/home/SU_USUARIO/` o tiene otro nombre.
- **Error 500 al abrir /admin/**: revise los datos de la base en `kos-config.php` y que el usuario tenga todos los privilegios.
- **No deja subir una foto grande**: el archivo `.user.ini` sube el límite a 16 MB; si el hosting no lo toma, en «Seleccionar versión de PHP → Opciones» ponga `upload_max_filesize = 16M` y `post_max_size = 24M`.
- **Si la base de datos falla**, la página igual se ve con su contenido original; solo el panel y el blog dejan de funcionar.
- **El formulario de contacto** sigue enviando directo al CRM de BU-TIC, igual que hoy.
