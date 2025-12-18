<?php
include_once 'includes/header.php';

// Check if user is logged in
requireLogin();

// Check if user is not admin (admins should not create requests)
if (isAdmin()) {
    setFlashMessage('error', 'Les administrateurs ne peuvent pas créer de requêtes.');
    redirect('admin_dashboard.php');
}

// Connect to database
require_once 'config/database.php';
$database = new Database();
$db = $database->getConnection();

// Get request types
$query = "SELECT id, name FROM request_types ORDER BY name";
$stmt = $db->prepare($query);
$stmt->execute();
$request_types = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        setFlashMessage('error', 'Erreur de sécurité. Veuillez réessayer.');
        redirect('new_request.php');
    }
    
    // Get form data
    $type_id = $_POST['type_id'] ?? '';
    $title = $_POST['title'] ?? '';
    $content = $_POST['content'] ?? '';
    $user_id = $_SESSION['user_id'];
    $file_path = null;
    
    // Validate input
    $errors = [];
    
    if (empty($type_id)) {
        $errors[] = 'Veuillez sélectionner un type de requête.';
    }
    
    if (empty($title)) {
        $errors[] = 'Le titre est requis.';
    } elseif (strlen($title) < 5 || strlen($title) > 255) {
        $errors[] = 'Le titre doit comporter entre 5 et 255 caractères.';
    }
    
    if (empty($content)) {
        $errors[] = 'Le contenu est requis.';
    } elseif (strlen($content) < 10) {
        $errors[] = 'Le contenu doit comporter au moins 10 caractères.';
    }
    
    // Handle file upload if present
    if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] !== UPLOAD_ERR_NO_FILE) {
        $allowed_extensions = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png'];
        $max_file_size = 2 * 1024 * 1024; // 2MB
        
        $file = $_FILES['attachment'];
        $file_name = $file['name'];
        $file_size = $file['size'];
        $file_tmp = $file['tmp_name'];
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        
        // Validate file
        if (!in_array($file_ext, $allowed_extensions)) {
            $errors[] = 'Extension de fichier non autorisée. Les formats acceptés sont : ' . implode(', ', $allowed_extensions);
        }
        
        if ($file_size > $max_file_size) {
            $errors[] = 'Le fichier est trop volumineux. Taille maximale : 2MB.';
        }
        
        // If no errors, upload file
        if (empty($errors)) {
            $upload_dir = 'uploads/requests/';
            
            // Create directory if it doesn't exist
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            // Generate unique filename
            $new_file_name = uniqid('REQ_' . $user_id . '_') . '.' . $file_ext;
            $file_destination = $upload_dir . $new_file_name;
            
            if (move_uploaded_file($file_tmp, $file_destination)) {
                $file_path = $file_destination;
            } else {
                $errors[] = 'Une erreur est survenue lors du téléchargement du fichier.';
            }
        }
    }
    
    // If no errors, save request
    if (empty($errors)) {
        // Insert new request
        $query = "INSERT INTO requests (user_id, type_id, title, content, file_path, status) 
                  VALUES (:user_id, :type_id, :title, :content, :file_path, 'pending')";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->bindParam(':type_id', $type_id);
        $stmt->bindParam(':title', $title);
        $stmt->bindParam(':content', $content);
        $stmt->bindParam(':file_path', $file_path);
        
        if ($stmt->execute()) {
            $request_id = $db->lastInsertId();
            setFlashMessage('success', 'Votre requête a été soumise avec succès!');
            redirect('my_requests.php');
        } else {
            setFlashMessage('error', 'Une erreur est survenue lors de la soumission de votre requête. Veuillez réessayer.');
            redirect('new_request.php');
        }
    } else {
        // Set error messages
        setFlashMessage('error', implode('<br>', $errors));
    }
}
?>

<div class="container py-5">
    <div class="row mb-4">
        <div class="col-md-8">
            <h2 class="mb-4"><i class="fas fa-plus-circle me-2 text-primary"></i>Nouvelle requête</h2>
        </div>
        <div class="col-md-4 text-md-end">
            <a href="my_requests.php" class="btn btn-outline-primary">
                <i class="fas fa-list me-2"></i>Mes requêtes
            </a>
        </div>
    </div>
    
    <div class="card shadow-sm">
        <div class="card-body p-4">
            <form action="new_request.php" method="POST" enctype="multipart/form-data" class="needs-validation" novalidate>
                <!-- CSRF Token -->
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                
                <div class="mb-3">
                    <label for="type_id" class="form-label">Type de requête <span class="text-danger">*</span></label>
                    <select class="form-select" id="type_id" name="type_id" required>
                        <option value="" selected disabled>Sélectionner un type</option>
                        <?php foreach ($request_types as $type): ?>
                            <option value="<?= $type['id'] ?>" <?= (isset($_POST['type_id']) && $_POST['type_id'] == $type['id']) ? 'selected' : '' ?>>
                                <?= escape($type['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div class="invalid-feedback">Veuillez sélectionner un type de requête.</div>
                </div>
                
                <div class="mb-3">
                    <label for="title" class="form-label">Titre <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="title" name="title" value="<?= isset($_POST['title']) ? escape($_POST['title']) : '' ?>" placeholder="Titre de votre requête" required>
                    <div class="invalid-feedback">Veuillez saisir un titre pour votre requête.</div>
                </div>
                
                <div class="mb-3">
                    <label for="content" class="form-label">Contenu <span class="text-danger">*</span></label>
                    <textarea class="form-control" id="content" name="content" rows="6" placeholder="Décrivez votre requête en détail..." required><?= isset($_POST['content']) ? escape($_POST['content']) : '' ?></textarea>
                    <div class="invalid-feedback">Veuillez saisir le contenu de votre requête.</div>
                </div>
                
                <div class="mb-3">
                    <label for="attachment" class="form-label">Pièce jointe (optionnel)</label>
                    <input type="file" class="form-control" id="attachment" name="attachment">
                    <div class="form-text">Formats acceptés : PDF, DOC, DOCX, JPG, JPEG, PNG (max. 2MB)</div>
                </div>
                
                <div class="d-flex justify-content-end gap-2 mt-4">
                    <button type="reset" class="btn btn-outline-secondary">
                        <i class="fas fa-undo me-2"></i>Réinitialiser
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-paper-plane me-2"></i>Soumettre la requête
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <div class="card mt-4 shadow-sm bg-light">
        <div class="card-body">
            <h5 class="card-title"><i class="fas fa-info-circle me-2 text-primary"></i>Conseils pour une requête efficace</h5>
            <ul class="mb-0">
                <li>Choisissez le type de requête qui correspond le mieux à votre demande.</li>
                <li>Donnez un titre clair et concis qui résume votre demande.</li>
                <li>Dans le contenu, fournissez tous les détails pertinents : dates, cours concernés, etc.</li>
                <li>Si nécessaire, joignez des documents qui appuient votre demande (certificats, etc.).</li>
                <li>Les requêtes sont généralement traitées dans un délai de 48 à 72 heures ouvrables.</li>
            </ul>
        </div>
    </div>
</div>

<?php
include_once 'includes/footer.php';
?>