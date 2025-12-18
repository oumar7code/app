<?php
include_once 'config/config.php';

// Check if user is admin
requireAdmin();

// Connect to database
require_once 'config/database.php';
$database = new Database();
$db = $database->getConnection();

// Get filter values from GET parameters
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$type_filter = isset($_GET['type_id']) ? $_GET['type_id'] : '';
$search_query = isset($_GET['search']) ? $_GET['search'] : '';
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : '';
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : '';

// Build query based on filters
$query = "SELECT r.id, r.title, r.content, r.status, r.created_at, r.updated_at, 
                 u.matricule, u.nom, u.prenom, u.email, 
                 rt.name as request_type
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

// Set headers for CSV download
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=requests_export_' . date('Y-m-d') . '.csv');

// Create a file pointer connected to the output stream
$output = fopen('php://output', 'w');

// Add BOM for UTF-8 encoding
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

// Set column headers
$headers = [
    'ID',
    'Titre',
    'Type de requête',
    'Statut',
    'Matricule étudiant',
    'Nom étudiant',
    'Prénom étudiant',
    'Email étudiant',
    'Contenu',
    'Date de création',
    'Date de mise à jour'
];

// Output the column headings
fputcsv($output, $headers);

// Convert status for CSV output
$status_text = [
    'pending' => 'En attente',
    'approved' => 'Validée',
    'rejected' => 'Rejetée'
];

// Loop over the requests and add them to the CSV
foreach ($requests as $request) {
    $row = [
        $request['id'],
        $request['title'],
        $request['request_type'],
        $status_text[$request['status']],
        $request['matricule'],
        $request['nom'],
        $request['prenom'],
        $request['email'],
        $request['content'],
        date('d/m/Y H:i', strtotime($request['created_at'])),
        date('d/m/Y H:i', strtotime($request['updated_at']))
    ];
    
    fputcsv($output, $row);
}

// Log admin action
$action = 'export_requests';
$description = "L'administrateur {$_SESSION['user_name']} a exporté " . count($requests) . " requêtes au format CSV";
logAdminAction($_SESSION['user_id'], $action, $description, 'system', 0);

// Close the file pointer
fclose($output);
exit;
?>