<?php
include_once 'includes/header.php';

// Check if user is admin
requireAdmin();

// Check if user ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    setFlashMessage('error', 'ID utilisateur non spécifié.');
    redirect('admin_users.php');
}

$user_id = $_GET['id'];

// Connect to database
require_once 'config/database.php';
$database = new Database();
$db = $database->getConnection();

// Get user details
$query = "SELECT * FROM users WHERE id = :user_id";
$stmt = $db->prepare($query);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();

if ($stmt->rowCount() === 0) {
    setFlashMessage('error', 'Utilisateur non trouvé.');
    redirect('admin_users.php');
}

$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Get user's requests
$query = "SELECT r.id, r.title, r.status, r.created_at, rt.name as request_type
          FROM requests r
          JOIN request_types rt ON r.type_id = rt.id
          WHERE r.user_id = :user_id
          ORDER BY r.created_at DESC";
$stmt = $db->prepare($query);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Process toggle role action
if (isset($_POST['toggle_role']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        setFlashMessage('error', 'Erreur de sécurité. Veuillez réessayer.');
        redirect('admin_user_view.php?id=' . $user_id);
    }
    
    // Don't allow changing your own role
    if ($user_id == $_SESSION['user_id']) {
        setFlashMessage('error', 'Vous ne pouvez pas changer votre propre rôle.');
        redirect('admin_user_view.php?id=' . $user_id);
    }
    
    $new_role = ($user['role'] === 'admin') ? 'user' : 'admin';
    
    $query = "UPDATE users SET role = :role WHERE id = :user_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':role', $new_role);
    $stmt->bindParam(':user_id', $user_id);
    
    if ($stmt->execute()) {
        // Log admin action
        $action = 'change_role';
        $description = "L'administrateur {$_SESSION['user_name']} a changé le rôle de {$user['prenom']} {$user['nom']} de '{$user['role']}' à '$new_role'";
        logAdminAction($_SESSION['user_id'], $action, $description, 'user', $user_id);
        
        setFlashMessage('success', 'Le rôle de l\'utilisateur a été modifié avec succès.');
        
        // Refresh user data
        $stmt = $db->prepare("SELECT * FROM users WHERE id = :user_id");
        $stmt->bindParam(':user_id', $user_id);
        $stmt->execute();
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
    } else {
        setFlashMessage('error', 'Une erreur est survenue lors de la modification du rôle.');
    }
}

// Convert status to French
$status_text = [
    'pending' => 'En attente',
    'approved' => 'Validée',
    'rejected' => 'Rejetée'
];

// Get status class
$status_class = [
    'pending' => 'warning',
    'approved' => 'success',
    'rejected' => 'danger'
];
?>

<div class="container py-5">
    <div class="row mb-4">
        <div class="col-md-8">
            <h2 class="mb-4"><i class="fas fa-user me-2 text-primary"></i>Profil utilisateur</h2>
        </div>
        <div class="col-md-4 text-md-end">
            <a href="admin_users.php" class="btn btn-outline-primary">
                <i class="fas fa-arrow-left me-2"></i>Retour
            </a>
        </div>
    </div>
    
    <div class="row">
        <div class="col-lg-4 mb-4">
            <!-- User Info Card -->
            <div class="card shadow-sm">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Informations</h5>
                    <a href="admin_user_edit.php?id=<?= $user['id'] ?>" class="btn btn-sm btn-warning">
                        <i class="fas fa-edit me-1"></i>Modifier
                    </a>
                </div>
                <div class="card-body">
                    <div class="text-center mb-4">
                        <div class="avatar-circle mx-auto mb-3">
                            <span class="avatar-initials"><?= strtoupper(substr($user['prenom'], 0, 1) . substr($user['nom'], 0, 1)) ?></span>
                        </div>
                        <h5 class="mb-1"><?= escape($user['prenom']) ?> <?= escape($user['nom']) ?></h5>
                        <p class="text-muted mb-0">
                            <?php if ($user['role'] === 'admin'): ?>
                                <span class="badge bg-warning">Administrateur</span>
                            <?php else: ?>
                                <span class="badge bg-info">Étudiant</span>
                            <?php endif; ?>
                        </p>
                    </div>
                    
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item d-flex justify-content-between">
                            <span>ID:</span>
                            <span class="text-muted"><?= $user['id'] ?></span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between">
                            <span>Matricule:</span>
                            <span class="text-muted"><?= escape($user['matricule']) ?></span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between">
                            <span>Email:</span>
                            <span class="text-muted"><?= escape($user['email']) ?></span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between">
                            <span>Inscrit le:</span>
                            <span class="text-muted"><?= date('d/m/Y', strtotime($user['created_at'])) ?></span>
                        </li>
                    </ul>
                </div>
                <div class="card-footer">
                    <div class="d-grid gap-2">
                        <?php if ($user_id != $_SESSION['user_id']): ?>
                            <form action="admin_user_view.php?id=<?= $user['id'] ?>" method="POST">
                                <!-- CSRF Token -->
                                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                                <button type="submit" name="toggle_role" class="btn btn-outline-primary btn-sm">
                                    <?php if ($user['role'] === 'admin'): ?>
                                        <i class="fas fa-user-graduate me-1"></i>Changer en étudiant
                                    <?php else: ?>
                                        <i class="fas fa-user-shield me-1"></i>Changer en administrateur
                                    <?php endif; ?>
                                </button>
                            </form>
                            
                            <a href="admin_user_delete.php?id=<?= $user['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Êtes-vous sûr de vouloir supprimer cet utilisateur? Cette action est irréversible.')">
                                <i class="fas fa-trash me-1"></i>Supprimer l'utilisateur
                            </a>
                        <?php else: ?>
                            <button class="btn btn-outline-secondary btn-sm" disabled>
                                <i class="fas fa-info-circle me-1"></i>Vous ne pouvez pas modifier votre propre rôle
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-lg-8">
            <!-- User Requests Card -->
            <div class="card shadow-sm">
                <div class="card-header bg-white py-3">
                    <h5 class="mb-0">Requêtes de l'utilisateur</h5>
                </div>
                <div class="card-body">
                    <?php if (count($requests) > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Titre</th>
                                        <th>Type</th>
                                        <th>Statut</th>
                                        <th>Date</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($requests as $request): ?>
                                        <tr>
                                            <td><?= $request['id'] ?></td>
                                            <td><?= escape(substr($request['title'], 0, 30)) ?><?= strlen($request['title']) > 30 ? '...' : '' ?></td>
                                            <td><?= escape($request['request_type']) ?></td>
                                            <td>
                                                <span class="badge bg-<?= $status_class[$request['status']] ?>">
                                                    <?= $status_text[$request['status']] ?>
                                                </span>
                                            </td>
                                            <td><?= date('d/m/Y', strtotime($request['created_at'])) ?></td>
                                            <td>
                                                <a href="view_request.php?id=<?= $request['id'] ?>" class="btn btn-sm btn-primary">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <p class="text-center mb-0">Cet utilisateur n'a pas encore soumis de requêtes.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
include_once 'includes/footer.php';
?>