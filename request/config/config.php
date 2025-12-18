<?php
// Application configuration
define('BASE_URL', 'http://localhost/university-request-system');
define('SITE_NAME', 'University Request System');

// Session configuration
session_start();

// CSRF Protection
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Security function to prevent XSS attacks
function escape($data) {
    // Cast the data to string to avoid warnings when null is passed.
    return htmlspecialchars((string)$data, ENT_QUOTES, 'UTF-8');
}

// Checking if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Checking if user is admin
function isAdmin() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

// Redirect function
function redirect($url) {
    header('Location: ' . $url);
    exit;
}

// Require login for pages
function requireLogin() {
    if (!isLoggedIn()) {
        $_SESSION['error'] = "Vous devez vous connecter pour accéder à cette page.";
        redirect('login.php');
    }
}

// Require admin role for pages
function requireAdmin() {
    if (!isLoggedIn() || !isAdmin()) {
        $_SESSION['error'] = "Vous n'avez pas l'autorisation d'accéder à cette page.";
        redirect('index.php');
    }
}

// Flash messages
function setFlashMessage($type, $message) {
    $_SESSION[$type] = $message;
}

function getFlashMessage($type) {
    if (isset($_SESSION[$type])) {
        $message = $_SESSION[$type];
        unset($_SESSION[$type]);
        return $message;
    }
    return null;
}

// Time ago function
function timeAgo($timestamp) {
    $time_ago = strtotime($timestamp);
    $current_time = time();
    $time_difference = $current_time - $time_ago;
    $seconds = $time_difference;
    
    $minutes = round($seconds / 60);
    $hours = round($seconds / 3600);
    $days = round($seconds / 86400);
    $weeks = round($seconds / 604800);
    $months = round($seconds / 2629440);
    $years = round($seconds / 31553280);
    
    if ($seconds <= 60) {
        return "à l'instant";
    } else if ($minutes <= 60) {
        return $minutes == 1 ? "il y a 1 minute" : "il y a $minutes minutes";
    } else if ($hours <= 24) {
        return $hours == 1 ? "il y a 1 heure" : "il y a $hours heures";
    } else if ($days <= 7) {
        return $days == 1 ? "hier" : "il y a $days jours";
    } else if ($weeks <= 4.3) {
        return $weeks == 1 ? "il y a 1 semaine" : "il y a $weeks semaines";
    } else if ($months <= 12) {
        return $months == 1 ? "il y a 1 mois" : "il y a $months mois";
    } else {
        return $years == 1 ? "il y a 1 an" : "il y a $years ans";
    }
}

// Log admin actions
function logAdminAction($admin_id, $action, $description, $entity_type, $entity_id) {
    require_once 'database.php';
    $database = new Database();
    $db = $database->getConnection();
    
    $query = "INSERT INTO admin_logs (admin_id, action, description, entity_type, entity_id) 
              VALUES (:admin_id, :action, :description, :entity_type, :entity_id)";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':admin_id', $admin_id);
    $stmt->bindParam(':action', $action);
    $stmt->bindParam(':description', $description);
    $stmt->bindParam(':entity_type', $entity_type);
    $stmt->bindParam(':entity_id', $entity_id);
    
    $stmt->execute();
}
?>
