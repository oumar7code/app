<?php
include_once 'config/config.php';

// Check if user is admin
requireAdmin();

// Check if user ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    setFlashMessage('error', 'ID utilisateur non spécifié.');
    redirect('admin_users.php');
}

$user_id = $_GET['id'];

// Don't allow deleting your own account
if ($user_id == $_SESSION['user_id']) {
    setFlashMessage('error', 'Vous ne pouvez pas supprimer votre propre compte.');
    redirect('admin_users.php');
}

// Connect to database
require_once 'config/database.php';
$database = new Database();
$db = $database->getConnection();

// Get user details for logging
$query = "SELECT nom, prenom FROM users WHERE id = :user_id";
$stmt = $db->prepare($query);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();

if ($stmt->rowCount() === 0) {
    setFlashMessage('error', 'Utilisateur non trouvé.');
    redirect('admin_users.php');
}

$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Delete user
$query = "DELETE FROM users WHERE id = :user_id";
$stmt = $db->prepare($query);
$stmt->bindParam(':user_id', $user_id);

if ($stmt->execute()) {
    // Log admin action
    $action = 'delete_user';
    $description = "L'administrateur {$_SESSION['user_name']} a supprimé l'utilisateur {$user['prenom']} {$user['nom']}";
    logAdminAction($_SESSION['user_id'], $action, $description, 'user', $user_id);
    
    setFlashMessage('success', 'Utilisateur supprimé avec succès.');
} else {
    setFlashMessage('error', 'Une erreur est survenue lors de la suppression de l\'utilisateur.');
}

redirect('admin_users.php');
?>