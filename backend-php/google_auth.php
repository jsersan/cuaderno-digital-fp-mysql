<?php
// =============================================================================
//  GOOGLE_AUTH.PHP  ·  Verificación de tokens de acceso de Google
//
//  El navegador obtiene un access_token con Google Identity Services y lo manda
//  a POST auth/google. Aquí se comprueba CON GOOGLE que:
//    1) el token es válido y no ha caducado,
//    2) fue emitido PARA ESTA APLICACIÓN (aud == google_client_id), y
//    3) el correo de la cuenta está verificado.
//  Nunca nos fiamos del email que diga el navegador: solo del que devuelve Google.
// =============================================================================

class GoogleAuth
{
    /** Solo para pruebas: function(string $url, array $headers): ?array */
    public static $fetch = null;

    private static function httpGetJson(string $url, array $headers = []): ?array
    {
        if (self::$fetch !== null) {
            return (self::$fetch)($url, $headers);
        }

        $body = false;
        $code = 0;

        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => 10,
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_HTTPHEADER     => array_merge(['Accept: application/json'], $headers),
            ]);
            $body = curl_exec($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
        } else {
            $ctx = stream_context_create(['http' => [
                'method'        => 'GET',
                'timeout'       => 10,
                'ignore_errors' => true,
                'header'        => implode("\r\n", array_merge(['Accept: application/json'], $headers)),
            ]]);
            $body = @file_get_contents($url, false, $ctx);
            if (isset($http_response_header[0]) && preg_match('#\s(\d{3})\s#', $http_response_header[0], $m)) {
                $code = (int) $m[1];
            }
        }

        if ($body === false || $code !== 200) return null;
        $json = json_decode($body, true);
        return is_array($json) ? $json : null;
    }

    private static function isTrue($v): bool
    {
        return $v === true || $v === 'true' || $v === 1 || $v === '1';
    }

    /**
     * Devuelve ['email','nombre','apellidos','foto','sub'] o corta con Response::error.
     */
    public static function profileFromAccessToken(string $accessToken, string $clientId): array
    {
        if ($accessToken === '' || strlen($accessToken) > 4096) {
            Response::error(400, 'Falta el token de Google');
        }

        // 1) ¿Token válido y para esta app?
        $info = self::httpGetJson(
            'https://oauth2.googleapis.com/tokeninfo?access_token=' . rawurlencode($accessToken)
        );
        if (!$info) {
            Response::error(401, 'Token de Google no válido o caducado');
        }
        $aud = (string) ($info['aud'] ?? $info['azp'] ?? '');
        if ($aud === '' || !hash_equals($clientId, $aud)) {
            Response::error(401, 'El token de Google no pertenece a esta aplicación');
        }
        if ((int) ($info['exp'] ?? 0) < time()) {
            Response::error(401, 'El token de Google ha caducado');
        }

        // 2) Datos de la cuenta
        $u = self::httpGetJson(
            'https://openidconnect.googleapis.com/v1/userinfo',
            ['Authorization: Bearer ' . $accessToken]
        );
        if (!$u || empty($u['email'])) {
            Response::error(401, 'No se pudo obtener el perfil de Google');
        }
        if (!self::isTrue($u['email_verified'] ?? false)) {
            Response::error(403, 'El correo de tu cuenta de Google no está verificado');
        }
        if (isset($info['email']) && strcasecmp((string) $info['email'], (string) $u['email']) !== 0) {
            Response::error(401, 'Los datos de Google no coinciden');
        }

        return [
            'email'     => strtolower(trim((string) $u['email'])),
            'nombre'    => (string) ($u['given_name'] ?? $u['name'] ?? ''),
            'apellidos' => (string) ($u['family_name'] ?? ''),
            'foto'      => (string) ($u['picture'] ?? ''),
            'sub'       => (string) ($u['sub'] ?? ''),
        ];
    }
}