<?php
session_start();
header('Content-Type: application/json');

// 🔒 Vérification de session
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Employe') {
    http_response_code(403);
    echo json_encode(['error' => 'Accès refusé']);
    exit;
}

require_once '../db.php';
$method = $_SERVER['REQUEST_METHOD'];
$user_id = $_SESSION['user_id'];

try {
    switch ($method) {
        case 'GET':
            // 🎉 Récupérer les jours fériés
            $stmt1 = $conn->query("
                SELECT 
                    id, 
                    nom AS title, 
                    date AS start, 
                    date AS end, 
                    'holiday' AS type, 
                    1 AS is_holiday,
                    NULL AS description
                FROM holidays
            ");
            $holidays = $stmt1->fetchAll(PDO::FETCH_ASSOC);

            // 📝 Récupérer les notes personnelles
            $stmt2 = $conn->prepare("
                SELECT 
                    id, 
                    title, 
                    description, 
                    start_date AS start, 
                    end_date AS end, 
                    'note' AS type, 
                    0 AS is_holiday
                FROM calendar_events
                WHERE created_by = ? AND is_holiday = 0
            ");
            $stmt2->execute([$user_id]);
            $notes = $stmt2->fetchAll(PDO::FETCH_ASSOC);

            echo json_encode(array_merge($holidays, $notes));
            break;

        case 'POST':
            // ➕ Ajouter une note
            $title = trim($_POST['title'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $start_date = $_POST['start_date'] ?? '';
            $end_date = $_POST['end_date'] ?? null;

            // ✅ Empêcher une valeur vide '' pour end_date
            $end_date = ($end_date === '') ? null : $end_date;

            if (empty($title) || empty($start_date)) {
                http_response_code(400);
                echo json_encode(['error' => 'Titre et date de début requis']);
                exit;
            }

            $stmt = $conn->prepare("
                INSERT INTO calendar_events (title, description, start_date, end_date, is_holiday, created_by)
                VALUES (?, ?, ?, ?, 0, ?)
            ");
            $stmt->execute([$title, $description, $start_date, $end_date, $user_id]);

            echo json_encode(['success' => true]);
            break;

        case 'PUT':
            // ✏️ Modifier une note
            parse_str(file_get_contents("php://input"), $put);
            $id = $put['id'] ?? null;
            $title = trim($put['title'] ?? '');
            $description = trim($put['description'] ?? '');
            $start_date = $put['start_date'] ?? '';
            $end_date = $put['end_date'] ?? null;

            // ✅ Empêcher une valeur vide '' pour end_date
            $end_date = ($end_date === '') ? null : $end_date;

            if (!$id || !$title || !$start_date) {
                http_response_code(400);
                echo json_encode(['error' => 'Champs requis manquants']);
                exit;
            }

            $stmt = $conn->prepare("
                UPDATE calendar_events
                SET title = ?, description = ?, start_date = ?, end_date = ?
                WHERE id = ? AND created_by = ? AND is_holiday = 0
            ");
            $stmt->execute([$title, $description, $start_date, $end_date, $id, $user_id]);

            echo json_encode(['success' => true]);
            break;

        case 'DELETE':
            // 🗑️ Supprimer une note
            $id = $_GET['id'] ?? null;
            if (!$id) {
                http_response_code(400);
                echo json_encode(['error' => 'ID requis']);
                exit;
            }

            $stmt = $conn->prepare("
                DELETE FROM calendar_events
                WHERE id = ? AND created_by = ? AND is_holiday = 0
            ");
            $stmt->execute([$id, $user_id]);

            echo json_encode(['success' => true]);
            break;

        default:
            http_response_code(405);
            echo json_encode(['error' => 'Méthode non autorisée']);
    }

} catch (PDOException $e) {
    error_log('❌ Erreur PDO calendar_employe.php : ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'error' => 'Erreur serveur',
        'details' => $e->getMessage()
    ]);
}
