<?php
include_once 'includes/header.php';

// Check if user is logged in
requireLogin();

// Connect to database
require_once 'config/database.php';
$database = new Database();
$db = $database->getConnection();

// Get user's requests
$user_id = $_SESSION['user_id'];

// Get filter values
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$search_query = isset($_GET['search']) ? $_GET['search'] : '';

// Build query based on filters
$query = "SELECT r.id, r.title, r.content, r.status, r.created_at, rt.name as request_type 
          FROM requests r 
          JOIN request_types rt ON r.type_id = rt.id 
          WHERE r.user_id = :user_id";

$params = [':user_id' => $user_id];

if (!empty($status_filter)) {
    $query .= " AND r.status = :status";
    $params[':status'] = $status_filter;
}

if (!empty($search_query)) {
    $query .= " AND (r.title LIKE :search OR r.content LIKE :search)";
    $params[':search'] = '%' . $search_query . '%';
}

$query .= " ORDER BY r.created_at DESC";

$stmt = $db->prepare($query);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->execute();
$requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get request count by status
$query = "SELECT status, COUNT(*) as count FROM requests WHERE user_id = :user_id GROUP BY status";
$stmt = $db->prepare($query);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$request_counts = [];
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $request_counts[$row['status']] = $row['count'];
}

// Calculate totals
$total_requests = array_sum($request_counts);
$pending_count = $request_counts['pending'] ?? 0;
$approved_count = $request_counts['approved'] ?? 0;
$rejected_count = $request_counts['rejected'] ?? 0;
?>

<div class="container py-5">
    <div class="row mb-4">
        <div class="col-md-8">
            <h2 class="mb-4"><i class="fas fa-list me-2 text-primary"></i>Mes requêtes</h2>
        </div>
        <div class="col-md-4 text-md-end">
            <a href="new_request.php" class="btn btn-primary">
                <i class="fas fa-plus-circle me-2"></i>Nouvelle requête
            </a>
        </div>
    </div>
    
    <!-- Request Stats -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card text-center h-100 border-0 shadow-sm">
                <div class="card-body">
                    <div class="stat-icon bg-info text-white mb-3">
                        <i class="fas fa-clipboard-list"></i>
                    </div>
                    <h5 class="stat-title mb-1">Total</h5>
                    <p class="stat-value mb-0"><?= $total_requests ?></p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-center h-100 border-0 shadow-sm">
                <div class="card-body">
                    <div class="stat-icon bg-warning text-white mb-3">
                        <i class="fas fa-clock"></i>
                    </div>
                    <h5 class="stat-title mb-1">En attente</h5>
                    <p class="stat-value mb-0"><?= $pending_count ?></p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-center h-100 border-0 shadow-sm">
                <div class="card-body">
                    <div class="stat-icon bg-success text-white mb-3">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <h5 class="stat-title mb-1">Validées</h5>
                    <p class="stat-value mb-0"><?= $approved_count ?></p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-center h-100 border-0 shadow-sm">
                <div class="card-body">
                    <div class="stat-icon bg-danger text-white mb-3">
                        <i class="fas fa-times-circle"></i>
                    </div>
                    <h5 class="stat-title mb-1">Rejetées</h5>
                    <p class="stat-value mb-0"><?= $rejected_count ?></p>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Filter Form -->
    <div class="card mb-4 shadow-sm">
        <div class="card-body">
            <form action="my_requests.php" method="GET" class="row g-3">
                <div class="col-md-5">
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-search"></i></span>
                        <input type="text" class="form-control" id="search" name="search" placeholder="Rechercher..." value="<?= escape($search_query) ?>">
                    </div>
                </div>
                <div class="col-md-5">
                    <select class="form-select" id="status" name="status">
                        <option value="">Tous les statuts</option>
                        <option value="pending" <?= $status_filter === 'pending' ? 'selected' : '' ?>>En attente</option>
                        <option value="approved" <?= $status_filter === 'approved' ? 'selected' : '' ?>>Validée</option>
                        <option value="rejected" <?= $status_filter === 'rejected' ? 'selected' : '' ?>>Rejetée</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">Filtrer</button>
                </div>
            </form>
        </div>
    </div>
    
    <?php if (count($requests) > 0): ?>
        <!-- Requests List -->
        <div class="list-group shadow-sm">
            <?php foreach ($requests as $request): ?>
                <a href="view_request.php?id=<?= $request['id'] ?>" class="list-group-item list-group-item-action py-3 position-relative">
                    <div class="d-flex w-100 justify-content-between align-items-center">
                        <h5 class="mb-1"><?= escape($request['title']) ?></h5>
                        <small class="text-muted"><?= timeAgo($request['created_at']) ?></small>
                    </div>
                    <p class="mb-1 text-truncate"><?= escape(substr($request['content'], 0, 150)) ?><?= strlen($request['content']) > 150 ? '...' : '' ?></p>
                    <div class="d-flex justify-content-between align-items-center">
                        <small class="text-muted"><i class="fas fa-tag me-1"></i><?= escape($request['request_type']) ?></small>
                        <?php if ($request['status'] === 'pending'): ?>
                            <span class="badge bg-warning rounded-pill">En attente</span>
                        <?php elseif ($request['status'] === 'approved'): ?>
                            <span class="badge bg-success rounded-pill">Validée</span>
                        <?php elseif ($request['status'] === 'rejected'): ?>
                            <span class="badge bg-danger rounded-pill">Rejetée</span>
                        <?php endif; ?>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="alert alert-info" role="alert">
            <i class="fas fa-info-circle me-2"></i>Vous n'avez pas encore de requêtes.
            <a href="new_request.php" class="alert-link">Créer une nouvelle requête</a>.
        </div>
    <?php endif; ?>
</div>

<?php
include_once 'includes/footer.php';
?>