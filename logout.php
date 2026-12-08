<?php
require_once 'config.php';

if (isLoggedIn()) {
    // CSRF verification pour logout
    csrf_require();
    
    // Mettre à jour le statut en ligne
    $db = Database::getInstance();
    $stmt = $db->prepare("UPDATE users SET is_online = FALSE, last_seen = NOW() WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    
    // Audit log
    audit_log('LOGOUT', "Déconnexion utilisateur ID: {$_SESSION['user_id']}");
    
    // Détruire la session complètement
    $_SESSION = [];
    
    // Supprimer le cookie de session
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params["path"],
            $params["domain"],
            $params["secure"],
            $params["httponly"]
        );
    }
    
    session_destroy();
}

redirect('/login.php');