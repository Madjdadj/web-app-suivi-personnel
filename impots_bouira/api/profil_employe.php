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
        SELECT e.*, u.email, g.libelle AS grade, p.nom AS poste, s.nom AS service
        FROM employees e
        LEFT JOIN users u ON e.user_id = u.id
        LEFT JOIN grades g ON e.grade_id = g.id
        LEFT JOIN postes p ON e.poste_id = p.id
        LEFT JOIN services s ON e.service_id = s.id
        WHERE e.user_id = ?
    ");
    $stmt->execute([$userId]);
    $employee = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$employee) {
        http_response_code(404);
        echo json_encode(['error' => 'Employé non trouvé']);
        exit;
    }

    echo json_encode([
        'nom' => $employee['nom'],
        'prenom' => $employee['prenom'],
        'email' => $employee['email'],
        'telephone' => $employee['telephone'],
        'cin' => $employee['cin'],
        'date_naissance' => $employee['date_naissance'],
        'adresse' => $employee['adresse'], // ✅ ajouté ici
        'matricule' => $employee['matricule'],
        'poste' => $employee['poste'],
        'service' => $employee['service'],
        'grade' => $employee['grade'],
        'date_embauche' => $employee['date_embauche'],
        'photo' => $employee['photo'] && file_exists('../uploads/photos/' . $employee['photo']) 
    ? 'uploads/photos/' . $employee['photo']

            : 'https://placehold.co/600x400/png'
    ]);
} catch (PDOException $e) {
    error_log("Erreur profil.php: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Une erreur est survenue. Veuillez réessayer.']);
}
?>
