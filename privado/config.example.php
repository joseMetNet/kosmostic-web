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

    // Aviso por correo cuando alguien deja una opinión en «Recomendaciones y opiniones».
    // Sin 'host' se envía con mail() del hosting (puede caer en spam). Recomendado: un buzón de Google Workspace
    // con contraseña de aplicación (myaccount.google.com/apppasswords): host smtp.gmail.com, puerto 465, ssl.
    'correo' => [
        'para' => ['comercial@kosmostic.com'],   // a quién le llega el aviso (puede poner varios)
        'de' => '',                              // remitente; vacío = el mismo 'usuario'
        'nombre' => 'Página web Kosmostic',
        'host' => '',                            // ej. 'smtp.gmail.com'
        'puerto' => 465,
        'seguridad' => 'ssl',                    // 'ssl' (465) o 'tls' (587)
        'usuario' => '',                         // ej. 'comercial@kosmostic.com'
        'clave' => '',                           // contraseña de aplicación de 16 letras
    ],
];
