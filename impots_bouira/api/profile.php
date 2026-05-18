<?php
require_once '../db.php';
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Utilisateur non connecté']);
    exit;
}

$userId = $_SESSION['user_id'];
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    // 🔹 Récupérer les infos de profil
    try {
        $stmt = $conn->prepare("SELECT u.email, u.role, u.created_at, u.last_login, e.nom, e.prenom, e.photo
                                FROM users u
                                LEFT JOIN employees e ON u.id = e.user_id
                                WHERE u.id = ?");
        $stmt->execute([$userId]);
        $data = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($data) {
            echo json_encode($data);
        } else {
            echo json_encode(['success' => false, 'message' => 'Profil non trouvé']);
        }
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Erreur serveur']);
    }
    exit;
}

if ($method === 'PUT') {
    $input = json_decode(file_get_contents("php://input"), true);

    // 🔹 Mise à jour de l'email
    if (isset($input['new_email'], $input['password'])) {
        $newEmail = filter_var($input['new_email'], FILTER_VALIDATE_EMAIL);
        $password = $input['password'];

        if (!$newEmail || !$password) {
            echo json_encode(['success' => false, 'message' => 'Champs requis invalides']);
            exit;
        }

        $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user || !password_verify($password, $user['password'])) {
            echo json_encode(['success' => false, 'message' => 'Mot de passe incorrect']);
            exit;
        }

        // Vérifie si l'email est déjà utilisé
        $check = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $check->execute([$newEmail, $userId]);
        if ($check->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Cet email est déjà utilisé']);
            exit;
        }

        $stmt = $conn->prepare("UPDATE users SET email = ? WHERE id = ?");
        $stmt->execute([$newEmail, $userId]);

        echo json_encode(['success' => true]);
        exit;
    }

    // 🔹 Mise à jour du mot de passe
    if (isset($input['current_password'], $input['new_password'])) {
        $current = $input['current_password'];
        $new = $input['new_password'];

        if (strlen($new) < 6) {
            echo json_encode(['success' => false, 'message' => 'Le nouveau mot de passe doit contenir au moins 6 caractères']);
            exit;
        }

        $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user || !password_verify($current, $user['password'])) {
            echo json_encode(['success' => false, 'message' => 'Mot de passe actuel incorrect']);
            exit;
        }

        $newHash = password_hash($new, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
        $stmt->execute([$newHash, $userId]);

        echo json_encode(['success' => true]);
        exit;
    }

    echo json_encode(['success' => false, 'message' => 'Requête incomplète']);
    exit;
}

http_response_code(405);
echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
