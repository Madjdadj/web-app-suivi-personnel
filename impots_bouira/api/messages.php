<?php
require_once '../db.php';
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Non autorisé']);
    exit;
}

$userId = $_SESSION['user_id'];
$method = $_SERVER['REQUEST_METHOD'];

try {
    if ($method === 'GET') {
        // Lire les messages
        $type = $_GET['type'] ?? '';
        if ($type === 'inbox') {
            $stmt = $conn->prepare("
                SELECT m.*, u.email AS sender_name
                FROM messages m
                JOIN users u ON m.sender_id = u.id
                WHERE m.receiver_id = ?
                ORDER BY m.created_at DESC
            ");
            $stmt->execute([$userId]);
            echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
            exit;
        } elseif ($type === 'sent') {
            $stmt = $conn->prepare("
                SELECT m.*, u.email AS receiver_name
                FROM messages m
                JOIN users u ON m.receiver_id = u.id
                WHERE m.sender_id = ?
                ORDER BY m.created_at DESC
            ");
            $stmt->execute([$userId]);
            echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
            exit;
        } elseif (isset($_GET['id'])) {
            $stmt = $conn->prepare("
                SELECT m.*, 
                       s.email AS sender_name, 
                       r.email AS receiver_name
                FROM messages m
                JOIN users s ON m.sender_id = s.id
                JOIN users r ON m.receiver_id = r.id
                WHERE m.id = ?
            ");
            $stmt->execute([$_GET['id']]);
            echo json_encode($stmt->fetch(PDO::FETCH_ASSOC));
            exit;
        }
    }

    // Ajouter un message
    if ($method === 'POST') {
    $sender_id = $userId;
    $receiver_email = $_POST['receiver_email'] ?? '';
    $subject = $_POST['subject'] ?? '';
    $content = $_POST['content'] ?? '';

    if (!$receiver_email || !$subject || !$content) {
        echo json_encode(['success' => false, 'message' => 'Tous les champs sont requis']);
        exit;
    }

    // Rechercher l’ID du destinataire via son email
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$receiver_email]);
    $receiver = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$receiver) {
        echo json_encode(['success' => false, 'message' => 'Destinataire introuvable']);
        exit;
    }

    $receiver_id = $receiver['id'];

    // Insérer le message
    $stmt = $conn->prepare("INSERT INTO messages (sender_id, receiver_id, subject, content) VALUES (?, ?, ?, ?)");
    $stmt->execute([$sender_id, $receiver_id, $subject, $content]);

    echo json_encode(['success' => true]);
    exit;
}

    // Marquer comme lu
    if ($method === 'PUT' && isset($_GET['id'])) {
        $id = $_GET['id'];
        $data = json_decode(file_get_contents('php://input'), true);
        $is_read = $data['is_read'] ?? true;

        $stmt = $conn->prepare("UPDATE messages SET is_read = ? WHERE id = ?");
        $stmt->execute([(int)$is_read, $id]);
        echo json_encode(['success' => true]);
        exit;
    }
   // Supprimer un message
if ($method === 'DELETE' && isset($_GET['id'])) {
    $id = $_GET['id'];

    // Vérifier que l'utilisateur est bien le propriétaire du message
    $stmt = $conn->prepare("SELECT * FROM messages WHERE id = ? AND (sender_id = ? OR receiver_id = ?)");
    $stmt->execute([$id, $userId, $userId]);
    $message = $stmt->fetch();

    if (!$message) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Action non autorisée']);
        exit;
    }

    $stmt = $conn->prepare("DELETE FROM messages WHERE id = ?");
    $stmt->execute([$id]);

    echo json_encode(['success' => true]);
    exit;
}

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    exit;
}
