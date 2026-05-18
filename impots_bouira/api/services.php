<?php
require_once '../db.php';
header('Content-Type: application/json');

try {
    $stmt = $conn->query("SELECT id, nom FROM services ORDER BY nom");
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
} catch (PDOException $e) {
    echo json_encode([]);
}

