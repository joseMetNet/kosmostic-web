<?php
/* Kosmostic — palabras clave sugeridas para el sector de telefonía IP y comunicaciones en la nube.
   Son sugerencias de partida armadas con lo que vende Kosmostic y cómo busca la gente estos servicios.
   El volumen real de búsquedas se confirma en Google Search Console (cuando esté conectado) o en el
   Planificador de palabras clave de Google Ads. */
declare(strict_types=1);

function palabras_grupos(): array {
    // tipo: c = quiere comprar o cotizar · i = quiere aprender · l = busca cerca
    return [
        ['Telefonía IP para empresas', 'Telefonía IP', [
            ['telefonía IP para empresas', 'c'], ['telefonía VoIP Colombia', 'c'], ['proveedor de telefonía IP', 'c'], ['telefonía en la nube', 'c'],
            ['qué es VoIP', 'i'], ['cómo funciona la telefonía IP', 'i'], ['ventajas de la telefonía IP', 'i'], ['portabilidad numérica fija', 'i'],
        ], [
            '¿Qué es la telefonía IP y por qué tu empresa debería migrar en 2027?',
            'Telefonía IP vs. telefonía tradicional: costos reales para una pyme en Colombia',
            '¿Puedo conservar mi número fijo al pasarme a telefonía IP? Guía de portabilidad',
            'Cuánto internet necesita tu empresa para usar telefonía IP sin cortes',
        ]],
        ['PBX virtual y conmutador', 'PBX virtual', [
            ['PBX virtual', 'c'], ['central telefónica virtual', 'c'], ['conmutador virtual', 'c'], ['PBX en la nube', 'c'], ['IVR para empresas', 'c'],
            ['qué es una PBX', 'i'], ['cómo configurar un IVR', 'i'], ['extensiones telefónicas para trabajo remoto', 'i'],
        ], [
            'PBX virtual: qué es, cómo funciona y cuánto cuesta en Colombia',
            'Conmutador tradicional o PBX en la nube: cuál conviene a tu empresa',
            'Cómo diseñar un IVR (menú de opciones) que no aburra a tus clientes',
            'Telefonía para equipos remotos: extensiones en el celular y el computador',
        ]],
        ['Troncal SIP y llamadas internacionales', 'Troncales SIP', [
            ['troncal SIP', 'c'], ['troncal SIP Colombia', 'c'], ['SIP trunk precio', 'c'], ['minutos para call center', 'c'], ['tarifas de llamadas internacionales empresas', 'c'],
            ['qué es una troncal SIP', 'i'], ['canales SIP simultáneos', 'i'], ['codec G.729 vs G.711', 'i'],
        ], [
            'Qué es una troncal SIP y cuánto puede ahorrar tu empresa en llamadas',
            'Cuántos canales SIP necesita tu call center: cómo calcularlo',
            'Llamadas internacionales para empresas: cómo pagar menos sin perder calidad',
        ]],
        ['Números virtuales (DID)', 'Telefonía IP', [
            ['número virtual', 'c'], ['número virtual Estados Unidos', 'c'], ['número telefónico de otro país', 'c'], ['número DID', 'c'], ['número virtual para WhatsApp Business', 'c'],
            ['qué es un número DID', 'i'], ['cómo tener presencia local en otro país', 'i'],
        ], [
            'Número virtual de Estados Unidos o España para tu empresa colombiana: cómo funciona',
            'Qué es un número DID y cómo te ayuda a vender en el exterior',
            'Presencia local sin oficina: 5 usos de los números virtuales',
        ]],
        ['Call center y contact center', 'Call center', [
            ['software para call center', 'c'], ['call center en la nube', 'c'], ['marcador predictivo', 'c'], ['Vicidial Colombia', 'c'], ['Issabel', 'c'], ['grabación de llamadas', 'c'],
            ['cómo montar un call center', 'i'], ['indicadores de un call center', 'i'], ['diferencia entre call center y contact center', 'i'],
        ], [
            'Cómo montar un call center desde cero: tecnología, costos y errores comunes',
            'Marcador predictivo: qué es y cuánto aumenta la productividad de tus asesores',
            'Vicidial o Issabel: cuál elegir para tu call center',
            'Indicadores clave de un call center y cómo medirlos',
        ]],
        ['SMS masivos', 'Mensajería masiva', [
            ['SMS masivos', 'c'], ['envío de SMS masivos Colombia', 'c'], ['plataforma de SMS', 'c'], ['mensajes de texto masivos', 'c'], ['SMS para cobranza', 'c'], ['SMS para recordar citas', 'c'],
            ['cómo enviar SMS masivos', 'i'], ['SMS marketing ejemplos', 'i'],
        ], [
            'Cómo enviar SMS masivos en Colombia paso a paso (y cumplir la ley)',
            'SMS para cobranza: plantillas que sí logran que te paguen',
            'Recordatorios de citas por SMS: cómo bajar las inasistencias',
            'SMS vs. WhatsApp vs. email: cuál usar para cada mensaje',
        ]],
        ['Mensajes de voz y llamadas automáticas', 'Mensajería masiva', [
            ['mensajes de voz masivos', 'c'], ['llamadas automáticas', 'c'], ['mensajes de voz pregrabados', 'c'], ['blaster telefónico', 'c'],
            ['cómo grabar un mensaje de voz para clientes', 'i'],
        ], [
            'Mensajes de voz masivos: cuándo funcionan mejor que un SMS',
            'Cómo grabar un mensaje de voz para tus clientes que sí escuchen completo',
        ]],
        ['Email masivo', 'Mensajería masiva', [
            ['email marketing', 'c'], ['envío de correos masivos', 'c'], ['plataforma de email marketing', 'c'],
            ['cómo evitar que mis correos lleguen a spam', 'i'], ['boletín para clientes ideas', 'i'],
        ], [
            'Cómo evitar que tus correos masivos lleguen a spam',
            'Ideas de boletín mensual para empresas de servicios',
        ]],
        ['Omnicanalidad y WhatsApp', 'Omnicanalidad', [
            ['omnicanalidad', 'c'], ['plataforma omnicanal', 'c'], ['WhatsApp para empresas', 'c'], ['WhatsApp multiagente', 'c'], ['chat para página web', 'c'],
            ['qué es la omnicanalidad', 'i'], ['atención al cliente por WhatsApp', 'i'],
        ], [
            'Qué es la omnicanalidad y cómo atender WhatsApp, chat, correo y llamadas en un solo lugar',
            'WhatsApp para empresas: cómo atender con varios asesores el mismo número',
            '7 errores de atención al cliente por WhatsApp (y cómo evitarlos)',
        ]],
        ['CRM y servicio al cliente', 'CRM y servicio al cliente', [
            ['CRM para pymes', 'c'], ['asesoría CRM', 'c'], ['implementación de CRM', 'c'],
            ['qué es un CRM', 'i'], ['cómo medir el NPS', 'i'], ['indicadores de servicio al cliente', 'i'],
        ], [
            'Cómo elegir el CRM para tu pyme sin pagar de más',
            'NPS: qué es y cómo medir si tus clientes te recomiendan',
        ]],
        ['Búsquedas locales', 'Noticias Kosmostic', [
            ['telefonía IP Manizales', 'l'], ['empresa de telecomunicaciones Manizales', 'l'], ['telefonía para empresas Caldas', 'l'], ['telefonía IP Pereira', 'l'],
            ['telefonía IP Bogotá', 'l'], ['telefonía IP Medellín', 'l'], ['call center Eje Cafetero', 'l'],
        ], [
            'Telefonía IP en Manizales: cómo las empresas de Caldas están bajando costos',
            'Kosmostic, hecho en Manizales: así conectamos empresas en 6 países',
        ]],
        ['Clientes en el exterior (en inglés)', 'Guías', [
            ['VoIP provider Colombia', 'c'], ['Colombian phone number', 'c'], ['SIP trunk Latin America', 'c'], ['nearshore call center Colombia', 'c'],
        ], [
            'How to get a Colombian phone number for your business',
            'Why US companies choose Colombia for nearshore call centers',
        ]],
    ];
}

function palabras_tipo(string $t): array {
    return ['c' => ['Quiere comprar', 'c'], 'i' => ['Quiere aprender', 'i'], 'l' => ['Busca cerca', 'l']][$t] ?? ['', ''];
}
