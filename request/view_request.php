<?php
include_once 'includes/header.php';

// Vérifier si l'utilisateur est connecté
requireLogin();

// Vérifier si l'ID de requête est fourni
if (!isset($_GET['id']) || empty($_GET['id'])) {
    setFlashMessage('error', 'ID de requête non spécifié.');
    redirect(isAdmin() ? 'admin_requests.php' : 'my_requests.php');
}

$request_id = $_GET['id'];

// Connexion à la base de données
require_once 'config/database.php';
$database = new Database();
$db = $database->getConnection();

// Récupérer les détails de la requête
$query = "SELECT r.*, rt.name as request_type, u.nom, u.prenom, u.matricule
          FROM requests r
          JOIN request_types rt ON r.type_id = rt.id
          JOIN users u ON r.user_id = u.id
          WHERE r.id = :request_id";

$stmt = $db->prepare($query);
$stmt->bindParam(':request_id', $request_id);
$stmt->execute();

if ($stmt->rowCount() === 0) {
    setFlashMessage('error', 'Requête non trouvée.');
    redirect(isAdmin() ? 'admin_requests.php' : 'my_requests.php');
}

$request = $stmt->fetch(PDO::FETCH_ASSOC);

// Vérification de sécurité : les non-admin ne peuvent accéder qu'à leurs propres requêtes
if (!isAdmin() && $request['user_id'] != $_SESSION['user_id']) {
    setFlashMessage('error', "Vous n'êtes pas autorisé à accéder à cette requête.");
    redirect('my_requests.php');
}

// Traitement des actions de l'administrateur (approuver/rejeter)
if (isAdmin() && $_SERVER['REQUEST_METHOD'] === 'POST') {
    // Vérifier le token CSRF
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        setFlashMessage('error', 'Erreur de sécurité. Veuillez réessayer.');
        redirect('view_request.php?id=' . $request_id);
    }
    
    $action = $_POST['action'] ?? '';
    $admin_comment = $_POST['admin_comment'] ?? '';
    
    if ($action === 'approve' || $action === 'reject') {
        $new_status = ($action === 'approve') ? 'approved' : 'rejected';
        
        $updateQuery = "UPDATE requests SET status = :status, admin_comment = :admin_comment, updated_at = NOW() WHERE id = :request_id";
        $stmt = $db->prepare($updateQuery);
        $stmt->bindParam(':status', $new_status);
        $stmt->bindParam(':admin_comment', $admin_comment);
        $stmt->bindParam(':request_id', $request_id);
        
        if ($stmt->execute()) {
            // Enregistrer l'action de l'administrateur
            $action_desc = ($action === 'approve') ? 'a approuvé' : 'a rejeté';
            $description = "L'administrateur {$_SESSION['user_name']} $action_desc la requête \"{$request['title']}\"";
            logAdminAction($_SESSION['user_id'], $action, $description, 'request', $request_id);
            
            setFlashMessage('success', 'La requête a été ' . ($action === 'approve' ? 'approuvée' : 'rejetée') . ' avec succès.');
            
            // Rafraîchir les données de la requête avec une requête SELECT
            $selectQuery = "SELECT r.*, rt.name as request_type, u.nom, u.prenom, u.matricule 
                            FROM requests r 
                            JOIN request_types rt ON r.type_id = rt.id 
                            JOIN users u ON r.user_id = u.id 
                            WHERE r.id = :request_id";
            $stmt = $db->prepare($selectQuery);
            $stmt->bindParam(':request_id', $request_id);
            $stmt->execute();
            $request = $stmt->fetch(PDO::FETCH_ASSOC);
        } else {
            setFlashMessage('error', 'Une erreur est survenue lors de la mise à jour de la requête.');
        }
    }
}

// Conversion des statuts en français
$status_text = [
    'pending' => 'En attente',
    'approved' => 'Validée',
    'rejected' => 'Rejetée'
];

// Classes CSS associées aux statuts
$status_class = [
    'pending' => 'warning',
    'approved' => 'success',
    'rejected' => 'danger'
];

// Icônes associées aux statuts
$status_icon = [
    'pending' => 'clock',
    'approved' => 'check-circle',
    'rejected' => 'times-circle'
];
?>

<div class="container py-5">
    <div class="row mb-4">
        <div class="col-md-8">
            <h2 class="mb-4">
                <i class="fas fa-file-alt me-2 text-primary"></i>
                Détails de la requête
            </h2>
        </div>
        <div class="col-md-4 text-md-end">
            <a href="<?= isAdmin() ? 'admin_requests.php' : 'my_requests.php' ?>" class="btn btn-outline-primary">
                <i class="fas fa-arrow-left me-2"></i>Retour
            </a>
        </div>
    </div>
    
    <div class="card shadow-sm mb-4">
        <div class="card-header bg-white">
            <div class="d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><?= escape($request['title']) ?></h5>
                <span class="badge bg-<?= $status_class[$request['status']] ?> px-3 py-2">
                    <i class="fas fa-<?= $status_icon[$request['status']] ?> me-1"></i>
                    <?= $status_text[$request['status']] ?>
                </span>
            </div>
        </div>
        <div class="card-body">
            <div class="row mb-3">
                <div class="col-md-6">
                    <p class="mb-1"><strong>Type de requête:</strong> <?= escape($request['request_type']) ?></p>
                    <p class="mb-1"><strong>Créée le:</strong> <?= date('d/m/Y à H:i', strtotime($request['created_at'])) ?></p>
                    <?php if ($request['updated_at'] !== $request['created_at']): ?>
                        <p class="mb-1"><strong>Mise à jour le:</strong> <?= date('d/m/Y à H:i', strtotime($request['updated_at'])) ?></p>
                    <?php endif; ?>
                </div>
                <?php if (isAdmin()): ?>
                    <div class="col-md-6">
                        <p class="mb-1"><strong>Étudiant:</strong> <?= escape($request['prenom']) ?> <?= escape($request['nom']) ?></p>
                        <p class="mb-1"><strong>Matricule:</strong> <?= escape($request['matricule']) ?></p>
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="card mb-3">
                <div class="card-header bg-light">
                    <h6 class="mb-0"><i class="fas fa-comment-alt me-2"></i>Contenu de la requête</h6>
                </div>
                <div class="card-body">
                    <p class="mb-0"><?= nl2br(escape($request['content'])) ?></p>
                </div>
            </div>
            
            <?php if (!empty($request['file_path'])): ?>
                <div class="mb-3">
                    <p class="mb-1"><strong>Pièce jointe:</strong></p>
                    <a href="<?= escape($request['file_path']) ?>" class="btn btn-sm btn-outline-primary" target="_blank">
                        <i class="fas fa-download me-2"></i>Télécharger le fichier
                    </a>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($request['admin_comment'])): ?>
                <div class="card mb-0">
                    <div class="card-header bg-light">
                        <h6 class="mb-0"><i class="fas fa-comment me-2"></i>Commentaire administratif</h6>
                    </div>
                    <div class="card-body">
                        <p class="mb-0"><?= nl2br(escape($request['admin_comment'])) ?></p>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <?php if (isAdmin() && $request['status'] === 'pending'): ?>
        <!-- Formulaire des actions administratives -->
        <div class="card shadow-sm">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="fas fa-cogs me-2"></i>Actions administratives</h5>
            </div>
            <div class="card-body">
                <form action="view_request.php?id=<?= $request_id ?>" method="POST">
                    <!-- Token CSRF -->
                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                    
                    <div class="mb-3">
                        <label for="admin_comment" class="form-label">Commentaire (optionnel)</label>
                        <textarea class="form-control" id="admin_comment" name="admin_comment" rows="3" placeholder="Ajouter un commentaire à cette requête..."></textarea>
                    </div>
                    
                    <div class="d-flex justify-content-end gap-2">
                        <button type="submit" name="action" value="reject" class="btn btn-danger">
                            <i class="fas fa-times-circle me-2"></i>Rejeter
                        </button>
                        <button type="submit" name="action" value="approve" class="btn btn-success">
                            <i class="fas fa-check-circle me-2"></i>Approuver
                        </button>
                    </div>
                </form>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php
include_once 'includes/footer.php';
?>
