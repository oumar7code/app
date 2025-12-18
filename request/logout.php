<?php
require_once 'config/config.php';

// Check if user is logged in
if (isLoggedIn()) {
    // Clear all session variables
    $_SESSION = array();
    
    // If session cookie is used, destroy it
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    
    // Destroy the session
    session_destroy();
    
    // Regenerate session ID
    session_start();
    session_regenerate_id(true);
    
    // Set success message
    setFlashMessage('success', 'Vous avez été déconnecté avec succès.');
}

// Redirect to login page
redirect('login.php');
?>