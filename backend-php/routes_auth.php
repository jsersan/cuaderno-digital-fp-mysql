<?php
// =============================================================================
//  ROUTES_AUTH.PHP  ·  login / register / google / me
//  Sustituye a Firebase Auth. Contraseñas con password_hash() (bcrypt).
// =============================================================================

require_once __DIR__ . '/google_auth.php';

function handle_auth(string $method, array $segments, array $config): void
{
    $accion = $segments[1] ?? '';
    $pdo = DB::pdo();

    // ---------------- LOGIN ----------------
    if ($accion === 'login' && $method === 'POST') {
        $b = body_json();
        $email = trim((string) ($b['email'] ?? ''));
        $pass  = (string) ($b['password'] ?? '');
        if ($email === '' || $pass === '') Response::error(400, 'Email y contraseña requeridos');

        $stmt = $pdo->prepare("SELECT id, email, password_hash, data FROM usuarios WHERE email = ?");
        $stmt->execute([$email]);
        $row = $stmt->fetch();

        if (!$row || !$row['password_hash'] || !password_verify($pass, $row['password_hash'])) {
            Response::error(401, 'Credenciales incorrectas');
        }

        $user = json_decode($row['data'], true) ?: [];
        $user['id'] = $row['id'];
        $user['uid'] = $row['id'];
        $user['email'] = $row['email'];

        if (($user['activo'] ?? true) === false) {
            Response::error(403, 'Tu cuenta ha sido desactivada. Contacta con el administrador.');
        }

        $token = Auth::makeToken(['uid' => $row['id'], 'email' => $row['email']]);
        Response::json(['token' => $token, 'user' => $user]);
    }

    // ---------------- REGISTER ----------------
    if ($accion === 'register' && $method === 'POST') {
        $b = body_json();
        $email = trim((string) ($b['email'] ?? ''));
        $pass  = (string) ($b['password'] ?? '');
        if ($email === '' || strlen($pass) < 6) {
            Response::error(400, 'Email válido y contraseña de 6+ caracteres requeridos');
        }

        $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) Response::error(409, 'Este email ya está registrado.');

        $uid = $b['uid'] ?? Repo::pushId();
        $hash = password_hash($pass, PASSWORD_BCRYPT);

        // Perfil por defecto; se fusiona con lo que envíe el cliente
        $perfil = array_merge([
            'uid' => $uid,
            'email' => $email,
            'nombre' => $b['nombre'] ?? '',
            'apellidos' => $b['apellidos'] ?? '',
            'rol' => $b['rol'] ?? 'profesor',
            'centroId' => $b['centroId'] ?? 'default',
            'modulosIds' => [],
            'gruposIds' => [],
            'esTutor' => false,
            'activo' => true,
            'configuracion' => [
                'idioma' => 'es',
                'temaOscuro' => false,
                'notificacionesEmail' => true,
                'notificacionesPush' => false,
                'vistaCalificaciones' => 'tabla',
            ],
        ], array_diff_key($b, array_flip(['password'])));

        $stmt = $pdo->prepare(
            "INSERT INTO usuarios (id, email, password_hash, data) VALUES (?, ?, ?, ?)"
        );
        $stmt->execute([$uid, $email, $hash, json_encode($perfil, JSON_UNESCAPED_UNICODE)]);

        $perfil['id'] = $uid;
        $token = Auth::makeToken(['uid' => $uid, 'email' => $email]);
        Response::json(['token' => $token, 'user' => $perfil], 201);
    }

    // ---------------- GOOGLE ----------------
    // Body: { "accessToken": "<token de Google Identity Services>" }
    if ($accion === 'google' && $method === 'POST') {
        $clientId = trim((string) ($config['google_client_id'] ?? ''));
        if ($clientId === '' || strpos($clientId, 'PEGA_') === 0) {
            Response::error(503, 'El acceso con Google no está configurado en el servidor');
        }

        $b = body_json();
        $g = GoogleAuth::profileFromAccessToken((string) ($b['accessToken'] ?? ''), $clientId);

        // (Opcional) limitar a ciertos dominios de correo
        $dominios = array_map('strtolower', (array) ($config['google_dominios_permitidos'] ?? []));
        if ($dominios) {
            $dom = strtolower((string) substr((string) strrchr($g['email'], '@'), 1));
            if (!in_array($dom, $dominios, true)) {
                Response::error(403, 'Este dominio de correo no tiene acceso a la aplicación.');
            }
        }

        $stmt = $pdo->prepare("SELECT id, email, data FROM usuarios WHERE email = ?");
        $stmt->execute([$g['email']]);
        $row = $stmt->fetch();

        // --- Usuario ya existente: se entra con su cuenta ---
        if ($row) {
            $user = json_decode($row['data'], true) ?: [];
            $user['id'] = $row['id'];
            $user['uid'] = $row['id'];
            $user['email'] = $row['email'];

            if (($user['activo'] ?? true) === false) {
                Response::error(403, 'Tu cuenta ha sido desactivada. Contacta con el administrador.');
            }
            $token = Auth::makeToken(['uid' => $row['id'], 'email' => $row['email']]);
            Response::json(['token' => $token, 'user' => $user]);
        }

        // --- Usuario nuevo: solo si el administrador lo permite en config.php ---
        if (empty($config['google_auto_registro'])) {
            Response::error(403, 'Tu cuenta de Google (' . $g['email'] . ') no está dada de alta. '
                . 'Pide al administrador que te registre con ese correo.');
        }

        $uid = Repo::pushId();
        $perfil = [
            'uid' => $uid,
            'email' => $g['email'],
            'nombre' => $g['nombre'],
            'apellidos' => $g['apellidos'],
            'rol' => 'profesor',            // SIEMPRE profesor: el rol nunca viene del cliente
            'centroId' => 'default',
            'fotoUrl' => $g['foto'],
            'modulosIds' => [],
            'gruposIds' => [],
            'esTutor' => false,
            'activo' => true,
            'configuracion' => [
                'idioma' => 'es',
                'temaOscuro' => false,
                'notificacionesEmail' => true,
                'notificacionesPush' => false,
                'vistaCalificaciones' => 'tabla',
            ],
        ];
        $stmt = $pdo->prepare("INSERT INTO usuarios (id, email, password_hash, data) VALUES (?, ?, NULL, ?)");
        $stmt->execute([$uid, $g['email'], json_encode($perfil, JSON_UNESCAPED_UNICODE)]);

        $perfil['id'] = $uid;
        $token = Auth::makeToken(['uid' => $uid, 'email' => $g['email']]);
        Response::json(['token' => $token, 'user' => $perfil], 201);
    }

    // ---------------- ME ----------------
    if ($accion === 'me' && $method === 'GET') {
        $payload = Auth::requireAuth();
        $stmt = $pdo->prepare("SELECT id, email, data FROM usuarios WHERE id = ?");
        $stmt->execute([$payload['uid']]);
        $row = $stmt->fetch();
        if (!$row) Response::error(404, 'Usuario no encontrado');
        $user = json_decode($row['data'], true) ?: [];
        $user['id'] = $row['id'];
        $user['uid'] = $row['id'];
        $user['email'] = $row['email'];
        Response::json($user);
    }

    Response::error(404, 'Acción de auth no encontrada');
}