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

try {
    $stmt = $conn->prepare("
        SELECT lb.solde_annuel, lb.solde_maladie, lb.solde_maternite
        FROM leave_balance lb
        JOIN employees e ON lb.employe_id = e.id
        WHERE e.user_id = ?
    ");
    $stmt->execute([$userId]);
    $solde = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$solde) {
        $solde = [
            'solde_annuel' => 30,
            'solde_maladie' => 10,
            'solde_maternite' => 84
        ];
    }

    echo json_encode($solde);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Erreur de base de données']);
}
?>
