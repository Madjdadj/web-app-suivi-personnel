<?php
require_once '../db.php';
session_start();
header('Content-Type: application/json');

// 🔐 Authentification requise
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Non autorisé']);
    exit;
}

$userId = $_SESSION['user_id'];
$method = $_SERVER['REQUEST_METHOD'];

try {
    switch ($method) {
        case 'GET':
            handleGet($conn);
            break;

        case 'POST':
            handlePost($conn, $userId);
            break;

        case 'PUT':
            $input = $_POST ?: json_decode(file_get_contents('php://input'), true);
            handlePut($conn, $userId, $input);
            break;

        case 'DELETE':
            handleDelete($conn, $_GET['id'] ?? null);
            break;

        default:
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erreur serveur: ' . $e->getMessage()]);
}


// 🔹 GET: liste des événements + jours fériés
function handleGet($conn) {
    $events = [];

    // Événements utilisateurs
    $stmt = $conn->prepare("SELECT * FROM calendar_events");
    $stmt->execute();
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $events[] = [
            'id' => $row['id'],
            'title' => $row['title'],
            'description' => $row['description'],
            'start' => $row['start_date'],
            'end' => $row['end_date'],
            'is_holiday' => (bool)$row['is_holiday'],
        ];
    }

    // Jours fériés
    $stmt = $conn->prepare("SELECT * FROM holidays");
    $stmt->execute();
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $events[] = [
            'id' => 'h_' . $row['id'],
            'title' => '🎉 ' . $row['nom'],
            'description' => $row['description'],
            'start' => $row['date'],
            'end' => $row['date'],
            'is_holiday' => true,
        ];
    }

    echo json_encode($events);
}


// 🔹 POST: ajouter un événement
function handlePost($conn, $userId) {
    $title = $_POST['title'] ?? '';
    $description = $_POST['description'] ?? '';
    $start = $_POST['start_date'] ?? '';
    $end = $_POST['end_date'] ?? '';
    $isHoliday = isset($_POST['is_holiday']) ? 1 : 0;

    if (!$title || !$start) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Titre et date de début requis']);
        return;
    }

    if ($isHoliday) {
        // ✅ Insérer uniquement dans holidays
        $stmt = $conn->prepare("INSERT IGNORE INTO holidays (date, nom, description) VALUES (?, ?, ?)");
        $stmt->execute([$start, $title, $description]);
    } else {
        // ✅ Insérer dans calendar_events
        $stmt = $conn->prepare("INSERT INTO calendar_events (title, description, start_date, end_date, is_holiday, created_by) 
                                VALUES (?, ?, ?, ?, 0, ?)");
        $stmt->execute([$title, $description, $start, $end ?: null, $userId]);
    }

    echo json_encode(['success' => true]);
}


// 🔹 PUT: modifier un événement (uniquement calendar_events)
function handlePut($conn, $userId, $data) {
    $id = $data['id'] ?? null;
    $title = $data['title'] ?? '';
    $description = $data['description'] ?? '';
    $start = $data['start_date'] ?? '';
    $end = $data['end_date'] ?? null;
    $isHoliday = !empty($data['is_holiday']) ? 1 : 0;

    if (!$id || !$title || !$start) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Données incomplètes']);
        return;
    }

    // Empêcher la modification des jours fériés venant de la table holidays
    if (str_starts_with((string)$id, 'h_')) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Jour férié non modifiable ici.']);
        return;
    }

    $stmt = $conn->prepare("UPDATE calendar_events 
        SET title = ?, description = ?, start_date = ?, end_date = ?, is_holiday = ? 
        WHERE id = ?");
    $stmt->execute([$title, $description, $start, $end, $isHoliday, $id]);

    echo json_encode(['success' => true]);
}


// 🔹 DELETE: supprimer un événement (pas un jour férié)
function handleDelete($conn, $id) {
    if (!$id || str_starts_with((string)$id, 'h_')) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Événement non modifiable']);
        return;
    }

    $stmt = $conn->prepare("DELETE FROM calendar_events WHERE id = ?");
    $stmt->execute([$id]);

    echo json_encode(['success' => true]);
}
