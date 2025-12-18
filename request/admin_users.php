<?php
include_once 'includes/header.php';

// Check if user is admin
requireAdmin();

// Connect to database
require_once 'config/database.php';
$database = new Database();
$db = $database->getConnection();

// Get filter values
$role_filter = isset($_GET['role']) ? $_GET['role'] : '';
$search_query = isset($_GET['search']) ? $_GET['search'] : '';

// Build query based on filters
$query = "SELECT id, matricule, nom, prenom, email, role, created_at
          FROM users
          WHERE 1=1";

$params = [];

if (!empty($role_filter)) {
    $query .= " AND role = :role";
    $params[':role'] = $role_filter;
}

if (!empty($search_query)) {
    $query .= " AND (nom LIKE :search 
                OR prenom LIKE :search 
                OR matricule LIKE :search 
                OR email LIKE :search)";
    $params[':search'] = '%' . $search_query . '%';
}

$query .= " ORDER BY created_at DESC";

$stmt = $db->prepare($query);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->execute();
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get user stats
$stats = [];

// Total users
$query = "SELECT COUNT(*) as count FROM users";
$stmt = $db->prepare($query);
$stmt->execute();
$stats['total_users'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

// Total users by role
$query = "SELECT role, COUNT(*) as count FROM users GROUP BY role";
$stmt = $db->prepare($query);
$stmt->execute();
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $stats[$row['role'] . '_users'] = $row['count'];
}
?>

<div class="container py-5">
    <div class="row mb-4">
        <div class="col-md-8">
            <h2 class="mb-4"><i class="fas fa-users me-2 text-primary"></i>Gestion des utilisateurs</h2>
        </div>
        <div class="col-md-4 text-md-end">
            <a href="admin_dashboard.php" class="btn btn-outline-primary">
                <i class="fas fa-tachometer-alt me-2"></i>Tableau de bord
            </a>
        </div>
    </div>
    
    <!-- User Stats -->
    <div class="row mb-4">
        <div class="col-md-4">
            <div class="card text-center h-100 border-0 shadow-sm">
                <div class="card-body">
                    <div class="stat-icon bg-primary text-white mb-3">
                        <i class="fas fa-users"></i>
                    </div>
                    <h5 class="stat-title mb-1">Total utilisateurs</h5>
                    <p class="stat-value mb-0"><?= $stats['total_users'] ?? 0 ?></p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card text-center h-100 border-0 shadow-sm">
                <div class="card-body">
                    <div class="stat-icon bg-info text-white mb-3">
                        <i class="fas fa-user-graduate"></i>
                    </div>
                    <h5 class="stat-title mb-1">Étudiants</h5>
                    <p class="stat-value mb-0"><?= $stats['user_users'] ?? 0 ?></p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card text-center h-100 border-0 shadow-sm">
                <div class="card-body">
                    <div class="stat-icon bg-warning text-white mb-3">
                        <i class="fas fa-user-shield"></i>
                    </div>
                    <h5 class="stat-title mb-1">Administrateurs</h5>
                    <p class="stat-value mb-0"><?= $stats['admin_users'] ?? 0 ?></p>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Filter Card -->
    <div class="card mb-4 shadow-sm">
        <div class="card-header bg-white py-3">
            <h5 class="mb-0"><i class="fas fa-filter me-2"></i>Filtres</h5>
        </div>
        <div class="card-body">
            <form action="admin_users.php" method="GET" class="row g-3">
                <div class="col-md-6">
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-search"></i></span>
                        <input type="text" class="form-control" id="search" name="search" placeholder="Rechercher par nom, prénom, matricule, email..." value="<?= escape($search_query) ?>">
                    </div>
                </div>
                
                <div class="col-md-4">
                    <select class="form-select" id="role" name="role">
                        <option value="">Tous les rôles</option>
                        <option value="user" <?= $role_filter === 'user' ? 'selected' : '' ?>>Étudiant</option>
                        <option value="admin" <?= $role_filter === 'admin' ? 'selected' : '' ?>>Administrateur</option>
                    </select>
                </div>
                
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">Filtrer</button>
                </div>
                
                <div class="col-md-12 text-end">
                    <?php if (!empty($_GET)): ?>
                        <a href="admin_users.php" class="btn btn-outline-secondary">
                            <i class="fas fa-undo me-2"></i>Réinitialiser
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Users Table -->
    <?php if (count($users) > 0): ?>
        <div class="card shadow-sm">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nom</th>
                                <th>Matricule</th>
                                <th>Email</th>
                                <th>Rôle</th>
                                <th>Inscrit le</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $user): ?>
                                <tr>
                                    <td><?= $user['id'] ?></td>
                                    <td><?= escape($user['prenom']) ?> <?= escape($user['nom']) ?></td>
                                    <td><?= escape($user['matricule']) ?></td>
                                    <td><?= escape($user['email']) ?></td>
                                    <td>
                                        <?php if ($user['role'] === 'admin'): ?>
                                            <span class="badge bg-warning">Administrateur</span>
                                        <?php else: ?>
                                            <span class="badge bg-info">Étudiant</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= date('d/m/Y', strtotime($user['created_at'])) ?></td>
                                    <td>
                                        <div class="btn-group">
                                            <a href="admin_user_view.php?id=<?= $user['id'] ?>" class="btn btn-sm btn-primary">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="admin_user_edit.php?id=<?= $user['id'] ?>" class="btn btn-sm btn-warning">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                                <a href="admin_user_delete.php?id=<?= $user['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Êtes-vous sûr de vouloir supprimer cet utilisateur? Cette action est irréversible.')">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <div class="mt-3">
                    <p class="text-muted">Affichage de <?= count($users) ?> utilisateur(s)</p>
                </div>
            </div>
        </div>
    <?php else: ?>
        <div class="alert alert-info" role="alert">
            <i class="fas fa-info-circle me-2"></i>Aucun utilisateur ne correspond aux critères de recherche.
        </div>
    <?php endif; ?>
</div>

<?php
include_once 'includes/footer.php';
?>