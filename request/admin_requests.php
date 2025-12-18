<?php
include_once 'includes/header.php';

// Check if user is admin
requireAdmin();

// Connect to database
require_once 'config/database.php';
$database = new Database();
$db = $database->getConnection();

// Get filter values
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$type_filter = isset($_GET['type_id']) ? $_GET['type_id'] : '';
$search_query = isset($_GET['search']) ? $_GET['search'] : '';
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : '';
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : '';

// Build query based on filters
$query = "SELECT r.id, r.title, r.status, r.created_at, u.nom, u.prenom, rt.name as type_name
          FROM requests r
          JOIN users u ON r.user_id = u.id
          JOIN request_types rt ON r.type_id = rt.id
          WHERE 1=1";

$params = [];

if (!empty($status_filter)) {
    $query .= " AND r.status = :status";
    $params[':status'] = $status_filter;
}

if (!empty($type_filter)) {
    $query .= " AND r.type_id = :type_id";
    $params[':type_id'] = $type_filter;
}

if (!empty($search_query)) {
    $query .= " AND (r.title LIKE :search 
                OR r.content LIKE :search 
                OR u.nom LIKE :search 
                OR u.prenom LIKE :search 
                OR u.matricule LIKE :search)";
    $params[':search'] = '%' . $search_query . '%';
}

if (!empty($start_date)) {
    $query .= " AND DATE(r.created_at) >= :start_date";
    $params[':start_date'] = $start_date;
}

if (!empty($end_date)) {
    $query .= " AND DATE(r.created_at) <= :end_date";
    $params[':end_date'] = $end_date;
}

$query .= " ORDER BY r.created_at DESC";

$stmt = $db->prepare($query);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->execute();
$requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get all request types for filter dropdown
$query = "SELECT id, name FROM request_types ORDER BY name";
$stmt = $db->prepare($query);
$stmt->execute();
$request_types = $stmt->fetchAll(PDO::FETCH_ASSOC);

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
            <h2 class="mb-4"><i class="fas fa-clipboard-list me-2 text-primary"></i>Gestion des requêtes</h2>
        </div>
        <div class="col-md-4 text-md-end">
            <a href="admin_dashboard.php" class="btn btn-outline-primary">
                <i class="fas fa-tachometer-alt me-2"></i>Tableau de bord
            </a>
        </div>
    </div>
    
    <!-- Filter Card -->
    <div class="card mb-4 shadow-sm">
        <div class="card-header bg-white py-3">
            <h5 class="mb-0"><i class="fas fa-filter me-2"></i>Filtres</h5>
        </div>
        <div class="card-body">
            <form action="admin_requests.php" method="GET" class="row g-3">
                <div class="col-md-4">
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-search"></i></span>
                        <input type="text" class="form-control" id="search" name="search" placeholder="Rechercher..." value="<?= escape($search_query) ?>">
                    </div>
                </div>
                
                <div class="col-md-3">
                    <select class="form-select" id="status" name="status">
                        <option value="">Tous les statuts</option>
                        <option value="pending" <?= $status_filter === 'pending' ? 'selected' : '' ?>>En attente</option>
                        <option value="approved" <?= $status_filter === 'approved' ? 'selected' : '' ?>>Validée</option>
                        <option value="rejected" <?= $status_filter === 'rejected' ? 'selected' : '' ?>>Rejetée</option>
                    </select>
                </div>
                
                <div class="col-md-3">
                    <select class="form-select" id="type_id" name="type_id">
                        <option value="">Tous les types</option>
                        <?php foreach ($request_types as $type): ?>
                            <option value="<?= $type['id'] ?>" <?= $type_filter == $type['id'] ? 'selected' : '' ?>>
                                <?= escape($type['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">Filtrer</button>
                </div>
                
                <div class="col-md-3">
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-calendar"></i></span>
                        <input type="date" class="form-control" id="start_date" name="start_date" placeholder="Date début" value="<?= escape($start_date) ?>">
                    </div>
                </div>
                
                <div class="col-md-3">
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-calendar"></i></span>
                        <input type="date" class="form-control" id="end_date" name="end_date" placeholder="Date fin" value="<?= escape($end_date) ?>">
                    </div>
                </div>
                
                <div class="col-md-6 text-end">
                    <?php if (!empty($_GET)): ?>
                        <a href="admin_requests.php" class="btn btn-outline-secondary me-2">
                            <i class="fas fa-undo me-2"></i>Réinitialiser
                        </a>
                    <?php endif; ?>
                    
                    <?php if (count($requests) > 0): ?>
                        <a href="export_requests.php?<?= http_build_query($_GET) ?>" class="btn btn-success">
                            <i class="fas fa-file-export me-2"></i>Exporter (CSV)
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Requests Table -->
    <?php if (count($requests) > 0): ?>
        <div class="card shadow-sm">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Titre</th>
                                <th>Étudiant</th>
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
                                    <td><?= escape(substr($request['title'], 0, 40)) ?><?= strlen($request['title']) > 40 ? '...' : '' ?></td>
                                    <td><?= escape($request['prenom']) ?> <?= escape($request['nom']) ?></td>
                                    <td><?= escape($request['type_name']) ?></td>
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
                
                <div class="mt-3">
                    <p class="text-muted">Affichage de <?= count($requests) ?> requête(s)</p>
                </div>
            </div>
        </div>
    <?php else: ?>
        <div class="alert alert-info" role="alert">
            <i class="fas fa-info-circle me-2"></i>Aucune requête ne correspond aux critères de recherche.
        </div>
    <?php endif; ?>
</div>

<?php
include_once 'includes/footer.php';
?>