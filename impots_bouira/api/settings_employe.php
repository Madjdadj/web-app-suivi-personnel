<?php
session_start();
require_once '../db.php';

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['user_id']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(401);
    echo json_encode(['error' => 'Accès refusé']);
    exit;
}

$userId = $_SESSION['user_id'];
$data = json_decode(file_get_contents("php://input"), true);
$action = $data['action'] ?? null;
$csrfToken = $data['csrf_token'] ?? '';

if ($csrfToken !== ($_SESSION['csrf_token'] ?? '')) {
    http_response_code(403);
    echo json_encode(['error' => 'Token CSRF invalide']);
    exit;
}

try {
    // ✅ Modifier l'email
    if ($action === 'update_email') {
        $newEmail = trim($data['email'] ?? '');
        $password = $data['password'] ?? '';

        if (!filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
            http_response_code(400);
            echo json_encode(['error' => 'Email invalide']);
            exit;
        }

        $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user || !password_verify($password, $user['password'])) {
            http_response_code(401);
            echo json_encode(['error' => 'Mot de passe incorrect']);
            exit;
        }

        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $stmt->execute([$newEmail, $userId]);
        if ($stmt->fetch()) {
            http_response_code(400);
            echo json_encode(['error' => 'Cet email est déjà utilisé']);
            exit;
        }

        $stmt = $conn->prepare("UPDATE users SET email = ?, updated_at = NOW() WHERE id = ?");
        $stmt->execute([$newEmail, $userId]);

        echo json_encode(['success' => true, 'message' => 'Email mis à jour avec succès']);
        exit;
    }

    // ✅ Modifier le mot de passe
    if ($action === 'update_password') {
        $currentPassword = $data['current_password'] ?? '';
        $newPassword = $data['new_password'] ?? '';

        if (strlen($newPassword) < 8) {
            http_response_code(400);
            echo json_encode(['error' => 'Le mot de passe doit contenir au moins 8 caractères']);
            exit;
        }

        $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user || !password_verify($currentPassword, $user['password'])) {
            http_response_code(401);
            echo json_encode(['error' => 'Mot de passe actuel incorrect']);
            exit;
        }

        $hash = password_hash($newPassword, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET password = ?, updated_at = NOW() WHERE id = ?");
        $stmt->execute([$hash, $userId]);

        echo json_encode(['success' => true, 'message' => 'Mot de passe mis à jour avec succès']);
        exit;
    }

    // ✅ Modifier le numéro de téléphone
    if ($action === 'update_telephone') {
        $telephone = trim($data['telephone'] ?? '');
        $password = $data['password'] ?? '';

        if (empty($telephone) || empty($password)) {
            http_response_code(400);
            echo json_encode(['error' => 'Tous les champs sont requis']);
            exit;
        }

        $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user || !password_verify($password, $user['password'])) {
            http_response_code(401);
            echo json_encode(['error' => 'Mot de passe incorrect']);
            exit;
        }

        $stmt = $conn->prepare("UPDATE employees SET telephone = ? WHERE user_id = ?");
        $stmt->execute([$telephone, $userId]);

        echo json_encode(['success' => true, 'message' => 'Téléphone mis à jour avec succès']);
        exit;
    }

    // ✅ Modifier l'adresse
    if ($action === 'update_adresse') {
        $adresse = trim($data['adresse'] ?? '');
        $password = $data['password'] ?? '';

        if (empty($adresse) || empty($password)) {
            http_response_code(400);
            echo json_encode(['error' => 'Tous les champs sont requis']);
            exit;
        }

        $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user || !password_verify($password, $user['password'])) {
            http_response_code(401);
            echo json_encode(['error' => 'Mot de passe incorrect']);
            exit;
        }

        $stmt = $conn->prepare("UPDATE employees SET adresse = ? WHERE user_id = ?");
        $stmt->execute([$adresse, $userId]);

        echo json_encode(['success' => true, 'message' => 'Adresse mise à jour avec succès']);
        exit;
    }

    // ❌ Action inconnue
    http_response_code(400);
    echo json_encode(['error' => 'Action non reconnue']);
} catch (PDOException $e) {
    error_log("Erreur settings_employe.php: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Erreur serveur']);
}
