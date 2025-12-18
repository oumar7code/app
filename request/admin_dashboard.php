<?php
include_once 'includes/header.php';

// Check if user is admin
requireAdmin();

// Connect to database
require_once 'config/database.php';
$database = new Database();
$db = $database->getConnection();

// Get counts for dashboard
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
$role_counts = [];
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $role_counts[$row['role']] = $row['count'];
}
$stats['admin_users'] = $role_counts['admin'] ?? 0;
$stats['student_users'] = $role_counts['user'] ?? 0;

// Total requests
$query = "SELECT COUNT(*) as count FROM requests";
$stmt = $db->prepare($query);
$stmt->execute();
$stats['total_requests'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

// Requests by status
$query = "SELECT status, COUNT(*) as count FROM requests GROUP BY status";
$stmt = $db->prepare($query);
$stmt->execute();
$status_counts = [];
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $status_counts[$row['status']] = $row['count'];
}
$stats['pending_requests'] = $status_counts['pending'] ?? 0;
$stats['approved_requests'] = $status_counts['approved'] ?? 0;
$stats['rejected_requests'] = $status_counts['rejected'] ?? 0;

// Requests by type
$query = "SELECT rt.name, COUNT(r.id) as count 
          FROM request_types rt 
          LEFT JOIN requests r ON rt.id = r.type_id 
          GROUP BY rt.id";
$stmt = $db->prepare($query);
$stmt->execute();
$request_types_data = [];
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $request_types_data[] = $row;
}

// Recent requests
$query = "SELECT r.id, r.title, r.status, r.created_at, u.nom, u.prenom, rt.name as type_name
          FROM requests r
          JOIN users u ON r.user_id = u.id
          JOIN request_types rt ON r.type_id = rt.id
          ORDER BY r.created_at DESC
          LIMIT 5";
$stmt = $db->prepare($query);
$stmt->execute();
$recent_requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Recent users
$query = "SELECT id, nom, prenom, matricule, email, created_at
          FROM users
          ORDER BY created_at DESC
          LIMIT 5";
$stmt = $db->prepare($query);
$stmt->execute();
$recent_users = $stmt->fetchAll(PDO::FETCH_ASSOC);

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
    <h2 class="mb-4"><i class="fas fa-tachometer-alt me-2 text-primary"></i>Tableau de bord administrateur</h2>
    
    <!-- Stats Cards -->
    <div class="row mb-4">
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-primary h-100 py-2 shadow-sm">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Requêtes totales</div>
                            <div class="h5 mb-0 font-weight-bold"><?= $stats['total_requests'] ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-clipboard-list fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-warning h-100 py-2 shadow-sm">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">En attente</div>
                            <div class="h5 mb-0 font-weight-bold"><?= $stats['pending_requests'] ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-clock fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-success h-100 py-2 shadow-sm">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">Approuvées</div>
                            <div class="h5 mb-0 font-weight-bold"><?= $stats['approved_requests'] ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-check-circle fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-danger h-100 py-2 shadow-sm">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-danger text-uppercase mb-1">Rejetées</div>
                            <div class="h5 mb-0 font-weight-bold"><?= $stats['rejected_requests'] ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-times-circle fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Charts Row -->
    <div class="row mb-4">
        <div class="col-lg-6 mb-4">
            <div class="card shadow-sm">
                <div class="card-header bg-white py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Requêtes par statut</h6>
                </div>
                <div class="card-body">
                    <div class="chart-container" style="position: relative; height:300px;">
                        <canvas id="requestStatusChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-lg-6 mb-4">
            <div class="card shadow-sm">
                <div class="card-header bg-white py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Requêtes par type</h6>
                </div>
                <div class="card-body">
                    <div class="chart-container" style="position: relative; height:300px;">
                        <canvas id="requestTypeChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Recent Activities Row -->
    <div class="row">
        <div class="col-lg-6 mb-4">
            <div class="card shadow-sm">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h6 class="m-0 font-weight-bold text-primary">Requêtes récentes</h6>
                    <a href="admin_requests.php" class="btn btn-sm btn-primary">
                        Voir toutes
                    </a>
                </div>
                <div class="card-body">
                    <?php if (count($recent_requests) > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-bordered">
                                <thead>
                                    <tr>
                                        <th>Titre</th>
                                        <th>Étudiant</th>
                                        <th>Type</th>
                                        <th>Statut</th>
                                        <th>Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recent_requests as $request): ?>
                                        <tr>
                                            <td>
                                                <a href="view_request.php?id=<?= $request['id'] ?>">
                                                    <?= escape(substr($request['title'], 0, 30)) ?><?= strlen($request['title']) > 30 ? '...' : '' ?>
                                                </a>
                                            </td>
                                            <td><?= escape($request['prenom']) ?> <?= escape($request['nom']) ?></td>
                                            <td><?= escape($request['type_name']) ?></td>
                                            <td>
                                                <span class="badge bg-<?= $status_class[$request['status']] ?>">
                                                    <?= $status_text[$request['status']] ?>
                                                </span>
                                            </td>
                                            <td><?= date('d/m/Y', strtotime($request['created_at'])) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <p class="text-center mb-0">Aucune requête récente.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <div class="col-lg-6 mb-4">
            <div class="card shadow-sm">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h6 class="m-0 font-weight-bold text-primary">Utilisateurs récents</h6>
                    <a href="admin_users.php" class="btn btn-sm btn-primary">
                        Voir tous
                    </a>
                </div>
                <div class="card-body">
                    <?php if (count($recent_users) > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-bordered">
                                <thead>
                                    <tr>
                                        <th>Nom</th>
                                        <th>Matricule</th>
                                        <th>Email</th>
                                        <th>Inscrit le</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recent_users as $user): ?>
                                        <tr>
                                            <td>
                                                <a href="admin_user_view.php?id=<?= $user['id'] ?>">
                                                    <?= escape($user['prenom']) ?> <?= escape($user['nom']) ?>
                                                </a>
                                            </td>
                                            <td><?= escape($user['matricule']) ?></td>
                                            <td><?= escape($user['email']) ?></td>
                                            <td><?= date('d/m/Y', strtotime($user['created_at'])) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <p class="text-center mb-0">Aucun utilisateur récent.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Chart.js Scripts -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Request Status Chart
    const statusCtx = document.getElementById('requestStatusChart').getContext('2d');
    const statusChart = new Chart(statusCtx, {
        type: 'doughnut',
        data: {
            labels: ['En attente', 'Approuvées', 'Rejetées'],
            datasets: [{
                data: [
                    <?= $stats['pending_requests'] ?>,
                    <?= $stats['approved_requests'] ?>,
                    <?= $stats['rejected_requests'] ?>
                ],
                backgroundColor: [
                    'rgba(255, 193, 7, 0.8)',
                    'rgba(40, 167, 69, 0.8)',
                    'rgba(220, 53, 69, 0.8)'
                ],
                borderColor: [
                    'rgba(255, 193, 7, 1)',
                    'rgba(40, 167, 69, 1)',
                    'rgba(220, 53, 69, 1)'
                ],
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });
    
    // Request Type Chart
    const typeCtx = document.getElementById('requestTypeChart').getContext('2d');
    const typeChart = new Chart(typeCtx, {
        type: 'bar',
        data: {
            labels: [
                <?php foreach ($request_types_data as $type): ?>
                    '<?= $type['name'] ?>',
                <?php endforeach; ?>
            ],
            datasets: [{
                label: 'Nombre de requêtes',
                data: [
                    <?php foreach ($request_types_data as $type): ?>
                        <?= $type['count'] ?>,
                    <?php endforeach; ?>
                ],
                backgroundColor: 'rgba(78, 115, 223, 0.8)',
                borderColor: 'rgba(78, 115, 223, 1)',
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        precision: 0
                    }
                }
            }
        }
    });
});
</script>

<?php
include_once 'includes/footer.php';
?>