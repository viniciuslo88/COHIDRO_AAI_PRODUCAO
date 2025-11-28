<?php
//require_once __DIR__ . '/php/auth_check.php';
//exit;

function checkAuth() {
    if (!isset($_COOKIE['user_session'])) {
        return false;
    }
    
    $cookie_data = json_decode(base64_decode($_COOKIE['user_session']), true);
    //echo "Sessão ativa";
    if (!$cookie_data || !isset($cookie_data['expiry']) || $cookie_data['expiry'] < time()) {
        // Cookie expirado, remover
        setcookie('user_session', '', time() - 3600, '/');
        return false;
        header('Location: /logout.php');
    //echo "Sessão inativa";
    }
    
    return $cookie_data;
}

$user_data = checkAuth();

if (!$user_data) {
    header('Location: ../login_cpf.php');
    exit;
}