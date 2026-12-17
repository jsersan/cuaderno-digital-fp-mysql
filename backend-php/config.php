<?php
// =============================================================================
//  CONFIGURACIÓN DEL SERVIDOR (producción) · Cuaderno Digital FP
//  ¡NO subir este archivo a Git! Contiene las credenciales reales.
//  Sustituye cada PEGA_AQUI_... por tu valor y guarda. Las comillas simples ' son
//  obligatorias; si una contraseña lleva una comilla simple, escríbela como \'
// =============================================================================

return [
    'db' => [
        'host'    => 'lldn200.servidoresdns.net',   // columna "Hostname" del panel. Si da "Connection refused",
                                                   // prueba 'lldn200.servidoresdns.net' (acceso con certificado)
        'port'    => '3306',
        'name'    => 'qaqy546',
        'user'    => 'qaqy546',
        'pass'    => 'Jss12aozmfmk2556#',
        'charset' => 'Jss12aozmfmk2556#',
    ],

    // Secreto para firmar los tokens de sesión: cadena larga y aleatoria, SOLO en el servidor.
    'jwt_secret' => '8f19f363cd862fad3464c2c7583fa85231adee01f534b2a5052a5867242fdf8e',   // genera uno con:  openssl rand -hex 32
    'token_ttl'  => 60 * 60 * 24 * 7,        // 7 días en segundos

    // ---- Acceso con Google (Google Identity Services) ----
    // ID de cliente OAuth "Aplicación web" de Google Cloud. Es público (no es un
    // secreto) y debe ser EL MISMO que 'googleClientId' en environment*.ts.
    // Vacío = acceso con Google desactivado.
    'google_client_id' => '272491114574-61u7qjduukp7ed9eqk10e6u9log4sg0s.apps.googleusercontent.com',
    // false (recomendado): solo entran con Google los usuarios que ya existen en
    //   la tabla usuarios (se casa por email). Los demás reciben "no dada de alta".
    // true: cualquier cuenta de Google con correo verificado crea un usuario
    //   'profesor' y accede a los datos.
    'google_auto_registro' => false,
    // (Opcional) restringir a dominios de correo, p. ej. ['educacion.euskadi.eus'].
    // Vacío = cualquier dominio.
    'google_dominios_permitidos' => [],

    // (Informativo: index.php gestiona CORS con su propia lista.)
    'cors_origins' => [
        'http://localhost:4200',
        'http://127.0.0.1:4200',
    ],

    // Colecciones permitidas (= tablas creadas en el .sql). Seguridad: evita
    // que se pueda escribir en tablas arbitrarias.
    'collections' => [
        'usuarios', 'centros', 'ciclos', 'modulos', 'grupos', 'alumnos',
        'tareas', 'examenes', 'recuperaciones', 'calificaciones', 'asistencia',
        'asistencia_mensual', 'observaciones', 'periodos_evaluacion',
        'eventos_programacion', 'orlas', 'backups', 'cuadernos_generados',
    ],
];