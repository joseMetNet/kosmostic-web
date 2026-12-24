<?php
/* Configuración del panel de Kosmostic.
   Copie este archivo como /home/SU_USUARIO/kos-config.php (FUERA de public_html) y complete los datos.
   Nunca suba este archivo con contraseñas a GitHub. */
return [
    'sitio' => 'https://kosmostic.com',
    'zona_horaria' => 'America/Bogota',

    // Base de datos MySQL creada en cPanel → Bases de datos MySQL
    'db' => [
        'host' => 'localhost',
        'nombre' => 'USUARIO_kosmostic',
        'usuario' => 'USUARIO_kosweb',
        'clave' => 'CAMBIE-ESTA-CLAVE',
    ],

    // Frase que se pide una sola vez en /admin/instalar.php para crear el primer administrador
    'clave_instalacion' => 'CAMBIE-ESTA-FRASE-LARGA',

    // Google Analytics 4 y Search Console (pasos 7 y 8 de la guía). Puede dejarlo vacío hasta tenerlo.
    'ga4' => [
        'medicion' => '',             // ID de medición, empieza por G- (la página empieza a medir con solo esto)
        'property_id' => '',          // ID NUMÉRICO de la propiedad (Administrar → Detalles de la propiedad)
        'credenciales' => '/home/SU_USUARIO/ga4-kosmostic.json',   // llave JSON de la cuenta de servicio
        'search_console' => '',       // 'sc-domain:kosmostic.com' o 'https://kosmostic.com/'
    ],
];
