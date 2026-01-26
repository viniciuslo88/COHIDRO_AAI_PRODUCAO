<?php
// php/session_check.php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * ✅ ACEITA SSO:
 * Se o sso_bootstrap já criou sessão local, não redireciona pro login_cpf.
 */
if (!empty($_SESSION['cpf']) || !empty($_SESSION['user_id']) || !empty($_SESSION['id_colaborador'])) {
    return; // segue a página normalmente
}

function checkAuth() {
    if (!isset($_COOKIE['user_session'])) {
        return false;
    }

    $cookie_data = json_decode(base64_decode($_COOKIE['user_session']), true);

    if (!$cookie_data || !isset($cookie_data['expiry']) || $cookie_data['expiry'] < time()) {
        // Cookie expirado, remover
        setcookie('user_session', '', time() - 3600, '/');
        return false;
        // (este header nunca rodava por causa do return; removi pra não confundir)
    }

    return $cookie_data;
}

$user_data = checkAuth();

if (!$user_data) {
    header('Location: /login_cpf.php'); // ✅ absoluto (evita ../ e loops por path)
    exit;
}
