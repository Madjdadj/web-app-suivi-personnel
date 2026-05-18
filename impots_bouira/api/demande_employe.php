<?php
session_start();
require_once '../db.php';

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['user_id']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(403);
    echo json_encode(['error' => 'Accès interdit']);
    exit;
}

$userId = $_SESSION['user_id'];

// Récupérer l'ID de l'employé
$stmt = $conn->prepare("SELECT id FROM employees WHERE user_id = ?");
$stmt->execute([$userId]);
$employee = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$employee) {
    http_response_code(404);
    echo json_encode(['error' => 'Employé non trouvé']);
    exit;
}

try {
    // Traitement du justificatif
    $justificatifPath = null;
    if (!empty($_FILES['justificatif']['name'])) {
        $allowedTypes = ['pdf', 'jpg', 'jpeg', 'png'];
        $ext = strtolower(pathinfo($_FILES['justificatif']['name'], PATHINFO_EXTENSION));

        if (!in_array($ext, $allowedTypes)) {
            http_response_code(400);
            echo json_encode(['error' => 'Format de fichier non autorisé']);
            exit;
        }

        $uploadDir = '../uploads/justificatifs/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $fileName = uniqid() . '_' . basename($_FILES['justificatif']['name']);
        $targetPath = $uploadDir . $fileName;

        if (move_uploaded_file($_FILES['justificatif']['tmp_name'], $targetPath)) {
            $justificatifPath = $fileName;
        }
    }

    // Calcul du nombre de jours
    $startDate = new DateTime($_POST['date_debut']);
    $endDate = new DateTime($_POST['date_fin']);

    if ($startDate > $endDate) {
        http_response_code(400);
        echo json_encode(['error' => 'La date de fin doit être après la date de début']);
        exit;
    }

    $joursPris = $startDate->diff($endDate)->days + 1;

    $stmt = $conn->prepare("
    INSERT INTO leaves (employe_id, type, date_debut, date_fin, statut, motif, justificatif, created_by)
    VALUES (?, ?, ?, ?, 'en attente', ?, ?, ?)
");

$stmt->execute([
    $employee['id'],
    $_POST['type'],
    $_POST['date_debut'],
    $_POST['date_fin'],
    $_POST['motif'] ?? null,
    $justificatifPath,
    $userId
]);
// 🔔 Notification pour le RH
// Récupérer les infos de l'employé pour le message
$stmtEmp = $conn->prepare("SELECT nom, prenom FROM employees WHERE id = ?");
$stmtEmp->execute([$employee['id']]);
$empInfo = $stmtEmp->fetch(PDO::FETCH_ASSOC);

if ($empInfo) {
    // Récupérer tous les RH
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
            "Nouvelle demande de congé",
            "Demande de congé de la part de {$empInfo['prenom']} {$empInfo['nom']}.",
            "congé",
            "rh.php#leaves"
        ]);
    }
}


    http_response_code(201);
    echo json_encode(['success' => true, 'message' => 'Demande de congé enregistrée']);
} catch (PDOException $e) {
    error_log("Erreur demande.php: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Erreur de base de données']);
}
?>
