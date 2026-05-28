<?php
// Fix #17: Proper session teardown — clear data, destroy session,
//          regenerate ID to prevent session fixation, then redirect.
require_once __DIR__ . '/config/session.php';
$store = &tabContextStore();
clearActiveContext();

if (empty($store)) {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
    session_start();
    session_regenerate_id(true);
    session_destroy();
}

redirectWithContext(appPath('/login.php'));
