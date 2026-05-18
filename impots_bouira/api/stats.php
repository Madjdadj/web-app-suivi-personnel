<?php
require_once '../db.php';
header('Content-Type: application/json');

try {
    // 🔹 Total des employés
    $stmt1 = $conn->query("SELECT COUNT(*) AS total_employees FROM employees");
    $totalEmployees = $stmt1->fetchColumn();

    // 🔹 Congés en attente
    $stmt2 = $conn->prepare("SELECT COUNT(*) FROM leaves WHERE statut = 'en attente'");
    $stmt2->execute();
    $pendingLeaves = $stmt2->fetchColumn();

    // 🔹 Congés en cours ce mois-ci
    $currentMonthStart = date('Y-m-01');
    $currentMonthEnd = date('Y-m-t');

    $stmt3 = $conn->prepare("
        SELECT COUNT(*) FROM leaves
        WHERE statut = 'approuvé'
          AND (
            (date_debut BETWEEN :start1 AND :end1)
            OR (date_fin BETWEEN :start2 AND :end2)
            OR (date_debut <= :start3 AND date_fin >= :end3)
          )
    ");
    $stmt3->execute([
        ':start1' => $currentMonthStart,
        ':end1'   => $currentMonthEnd,
        ':start2' => $currentMonthStart,
        ':end2'   => $currentMonthEnd,
        ':start3' => $currentMonthStart,
        ':end3'   => $currentMonthEnd
    ]);
    $currentLeaves = $stmt3->fetchColumn();

    // 🔹 Réponse JSON
    echo json_encode([
        'success' => true,
        'total_employees' => (int) $totalEmployees,
        'pending_leaves' => (int) $pendingLeaves,
        'current_leaves' => (int) $currentLeaves
    ]);
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Erreur de base de données : ' . $e->getMessage()
    ]);
}

