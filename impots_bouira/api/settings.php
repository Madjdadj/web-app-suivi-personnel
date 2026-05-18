<?php
require_once '../db.php';
session_start();
header('Content-Type: application/json');

// Vérification de l'authentification RH
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'RH') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Accès non autorisé']);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];

try {
    if ($method === 'GET') {
        // Récupérer tous les paramètres
        $stmt = $conn->prepare("SELECT cle, valeur FROM settings");
        $stmt->execute();
        $results = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
        echo json_encode(['success' => true, 'data' => $results]);
        exit;

    } elseif ($method === 'POST') {
        // Enregistrer ou mettre à jour les paramètres (notifications)
        $notifEmail = isset($_POST['notif_email']) ? '1' : '0';
        $notifSystem = isset($_POST['notif_system']) ? '1' : '0';
        $notifFrequency = $_POST['notif_frequency'] ?? 'daily';

        $params = [
            'notif_email' => $notifEmail,
            'notif_system' => $notifSystem,
            'notif_frequency' => $notifFrequency
        ];

        foreach ($params as $cle => $valeur) {
            $stmt = $conn->prepare("
                INSERT INTO settings (cle, valeur)
                VALUES (:cle, :valeur)
                ON DUPLICATE KEY UPDATE valeur = :valeur
            ");
            $stmt->execute([':cle' => $cle, ':valeur' => $valeur]);
        }

        echo json_encode(['success' => true, 'message' => 'Paramètres mis à jour']);
        exit;
    }

    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erreur serveur', 'error' => $e->getMessage()]);
}
