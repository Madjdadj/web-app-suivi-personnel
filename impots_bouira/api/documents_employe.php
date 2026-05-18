<?php
session_start();
require_once '../db.php';

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Non autorisé']);
    exit;
}

$userId = $_SESSION['user_id'];

// Récupérer l'ID de l'employé lié à l'utilisateur
$stmt = $conn->prepare("SELECT id FROM employees WHERE user_id = ?");
$stmt->execute([$userId]);
$employee = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$employee) {
    http_response_code(404);
    echo json_encode(['error' => 'Employé non trouvé']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // 🔹 Récupération des documents
    $stmt = $conn->prepare("
        SELECT d.*, u.email AS uploaded_by_email
        FROM documents d
        LEFT JOIN users u ON d.uploaded_by = u.id
        WHERE d.employe_id = ?
        ORDER BY d.created_at DESC
    ");
    $stmt->execute([$employee['id']]);
    $documents = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode($documents);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 🔸 Upload d'un document
    if (empty($_FILES['document']) || $_FILES['document']['error'] !== 0) {
        http_response_code(400);
        echo json_encode(['error' => 'Aucun fichier valide uploadé']);
        exit;
    }

    // ✅ Vérification de l'extension
    $allowedExtensions = ['pdf', 'jpg', 'jpeg', 'png'];
    $fileInfo = pathinfo($_FILES['document']['name']);
    $extension = strtolower($fileInfo['extension'] ?? '');

    if (!in_array($extension, $allowedExtensions)) {
        http_response_code(400);
        echo json_encode(['error' => 'Format de fichier non autorisé']);
        exit;
    }

    // ✅ Limite de taille : 5 Mo
    if ($_FILES['document']['size'] > 5 * 1024 * 1024) {
        http_response_code(400);
        echo json_encode(['error' => 'Fichier trop volumineux (max 5 Mo)']);
        exit;
    }

    // ✅ Répertoire de stockage
    $uploadDir = '../uploads/documents/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $fileName = uniqid() . '_' . basename($_FILES['document']['name']);
    $targetPath = $uploadDir . $fileName;

    if (move_uploaded_file($_FILES['document']['tmp_name'], $targetPath)) {
    $stmt = $conn->prepare("
        INSERT INTO documents (employe_id, type, nom, chemin, taille, uploaded_by)
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $employee['id'],
        $_POST['type'],
        $_FILES['document']['name'],
        'documents/' . $fileName,
        $_FILES['document']['size'],
        $userId
    ]);

    // 🔔 Notification RH
    $stmtEmp = $conn->prepare("SELECT nom, prenom FROM employees WHERE id = ?");
    $stmtEmp->execute([$employee['id']]);
    $empInfo = $stmtEmp->fetch(PDO::FETCH_ASSOC);

    if ($empInfo) {
        $stmtRH = $conn->prepare("SELECT id FROM users WHERE role = 'RH'");
        $stmtRH->execute();
        $rhUsers = $stmtRH->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rhUsers as $rh) {
            $notif = $conn->prepare("
                INSERT INTO notifications (user_id, titre, message, type, lien)
                VALUES (?, ?, ?, ?, ?)
            ");
            $notif->execute([
                $rh['id'],
                "Nouveau document",
                "Un document a été ajouté par {$empInfo['prenom']} {$empInfo['nom']}.",
                "document",
                "rh.php#documents"
            ]);
        }
    }

    http_response_code(201);
    echo json_encode(['success' => true, 'message' => 'Document uploadé avec succès']);

    } else {
        http_response_code(500);
        echo json_encode(['error' => 'Erreur lors de l\'upload du fichier']);
    }
}
?>
