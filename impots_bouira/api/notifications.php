<?php
require_once '../db.php';
session_start();

header('Content-Type: application/json');

// ✅ Vérifie que l'utilisateur est bien connecté
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Accès non autorisé']);
    exit;
}

$userId = $_SESSION['user_id'];
$method = $_SERVER['REQUEST_METHOD'];

// 🔹 Récupérer toutes les notifications de l'utilisateur
if ($method === 'GET') {
    $stmt = $conn->prepare("
        SELECT id, titre, message, type, lien, is_read, created_at
        FROM notifications
        WHERE user_id = ?
        ORDER BY created_at DESC
        LIMIT 50
    ");
    $stmt->execute([$userId]);
    echo json_encode($stmt->fetchAll());
    exit;
}

// 🔹 Marquer une notification comme lue
if ($method === 'PUT' && isset($_GET['id'])) {
    $notifId = $_GET['id'];
    $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
    $stmt->execute([$notifId, $userId]);
    echo json_encode(['success' => true]);
    exit;
}

// 🔹 Marquer toutes les notifications comme lues
if ($method === 'PUT' && isset($_GET['action']) && $_GET['action'] === 'read-all') {
    $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
    $stmt->execute([$userId]);
    echo json_encode(['success' => true]);
    exit;
}

// 🔹 Ajouter une notification (si tu veux l’appeler depuis d’autres modules PHP)
if ($method === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    if (!isset($data['titre'], $data['message'], $data['type'])) {
        echo json_encode(['success' => false, 'message' => 'Champs requis manquants.']);
        exit;
    }

    $stmt = $conn->prepare("
        INSERT INTO notifications (user_id, titre, message, type, lien)
        VALUES (?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $userId,
        $data['titre'],
        $data['message'],
        $data['type'],
        $data['lien'] ?? null
    ]);
    echo json_encode(['success' => true]);
    exit;
}

http_response_code(405);
echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
