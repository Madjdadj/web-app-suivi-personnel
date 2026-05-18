<?php
session_start();
header('Content-Type: application/json');
require_once 'db.php';

// Génère un token CSRF si inexistant
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function validateCSRF($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function jsonResponse($success, $message, $redirect = '') {
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'redirect' => $redirect
    ]);
    exit;
}

function loginRH($email, $password) {
    global $conn;
    $stmt = $conn->prepare("SELECT * FROM users WHERE email = ? AND role = 'RH' AND is_active = 1 LIMIT 1");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user || !password_verify($password, $user['password'])) {
        jsonResponse(false, 'Email ou mot de passe invalide.');
    }

    // Connexion réussie
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['role'] = 'RH';
    $_SESSION['email'] = $user['email'];

    $conn->prepare("UPDATE users SET last_login = NOW() WHERE id = ?")->execute([$user['id']]);

    jsonResponse(true, 'Connexion RH réussie.', 'rh.php');
}

function loginEmploye($identifiant, $password) {
    global $conn;
    $stmt = $conn->prepare("
        SELECT u.*, e.matricule 
        FROM users u
        JOIN employees e ON u.id = e.user_id
        WHERE (u.email = ? OR e.matricule = ?) AND u.role = 'Employe' AND u.is_active = 1
        LIMIT 1
    ");
    $stmt->execute([$identifiant, $identifiant]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user || !password_verify($password, $user['password'])) {
        jsonResponse(false, 'Identifiants incorrects.');
    }

    $_SESSION['user_id'] = $user['id'];
    $_SESSION['role'] = 'Employe';
    $_SESSION['matricule'] = $user['matricule'];
    

    $conn->prepare("UPDATE users SET last_login = NOW() WHERE id = ?")->execute([$user['id']]);

    jsonResponse(true, 'Connexion Employé réussie.', 'employee.php');
}

// Traitement des requêtes
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf_token'] ?? '';
    if (!validateCSRF($csrf)) {
        jsonResponse(false, 'Jeton CSRF invalide.');
    }

    if (isset($_POST['admin_login'])) {
        loginRH(trim($_POST['email_admin']), $_POST['password']);
    }

    if (isset($_POST['employe_login'])) {
        loginEmploye(trim($_POST['email_employe']), $_POST['password']);
    }

    jsonResponse(false, 'Requête non reconnue.');
} else {
    jsonResponse(false, 'Méthode non autorisée.');
}
