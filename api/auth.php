<?php
require_once dirname(__DIR__) . '/config.php';
require_once dirname(__DIR__) . '/includes/functions.php';
bootApp();

$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {

    case 'logout':
        Auth::logout();
        redirect(url('login.php'));

    case 'google_login':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') break;
        CSRF::requireValid();

        $credential = $_POST['credential'] ?? '';
        if (!$credential) jsonResponse(['success'=>false,'message'=>'Missing credential.'], 400);

        // Decode JWT (simple — no signature verify for client-side token)
        $parts   = explode('.', $credential);
        if (count($parts) !== 3) jsonResponse(['success'=>false,'message'=>'Invalid token.'], 400);

        $payload = json_decode(base64_decode(str_pad(strtr($parts[1],'-_','+/'), strlen($parts[1]) % 4 === 0 ? strlen($parts[1]) : strlen($parts[1]) + 4 - strlen($parts[1]) % 4,'=')), true);
        if (!$payload) jsonResponse(['success'=>false,'message'=>'Bad token.'], 400);

        // Verify aud
        if (($payload['aud'] ?? '') !== GOOGLE_CLIENT_ID) {
            jsonResponse(['success'=>false,'message'=>'Token audience mismatch.'], 401);
        }

        $result = Auth::googleLogin($payload);
        if (is_string($result)) {
            flash('error', $result);
            redirect(url('login.php'));
        }
        Auth::login($result);
        redirect(url('dashboard.php'));

    case 'google_callback':
        // OAuth2 server-side callback (if used)
        redirect(url('dashboard.php'));

    case 'toggle_dark':
        if (!Auth::check()) jsonResponse(['success'=>false], 401);
        CSRF::requireValid();
        $user    = Auth::user();
        $newMode = $user['dark_mode'] ? 0 : 1;
        DB::execute("UPDATE users SET dark_mode=? WHERE id=?", [$newMode, Auth::id()]);
        Auth::refreshUser();
        jsonResponse(['success'=>true,'dark_mode'=>$newMode]);

    case 'toggle_lang':
        if (!Auth::check()) jsonResponse(['success'=>false], 401);
        CSRF::requireValid();
        $user = Auth::user();
        $lang = $user['lang_pref'] === 'en' ? 'hi' : 'en';
        DB::execute("UPDATE users SET lang_pref=? WHERE id=?", [$lang, Auth::id()]);
        Auth::refreshUser();
        jsonResponse(['success'=>true,'lang'=>$lang]);

    default:
        jsonResponse(['success'=>false,'message'=>'Unknown action.'], 400);
}
