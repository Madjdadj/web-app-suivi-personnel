<?php
require_once '../db.php';
header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];

function sendResponse($success, $data = null, $message = '', $statusCode = 200) {
    http_response_code($statusCode);
    echo json_encode([
        'success' => $success,
        'data' => $data,
        'message' => $message
    ]);
    exit;
}

try {
    // 🔹 GET par ID
    if ($method === 'GET' && isset($_GET['id'])) {
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
        if (!$id) sendResponse(false, null, 'ID invalide', 400);

        $stmt = $conn->prepare("
            SELECT l.*, e.nom, e.prenom, u2.email AS processed_by_name
            FROM leaves l
            JOIN employees e ON l.employe_id = e.id
            LEFT JOIN users u2 ON l.processed_by = u2.id
            WHERE l.id = ?
        ");
        $stmt->execute([$id]);
        $leave = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$leave) sendResponse(false, null, 'Demande non trouvée', 404);
        sendResponse(true, $leave);
    }

    // 🔹 GET (liste filtrée)
    if ($method === 'GET') {
        $page = max(1, filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT) ?? 1);
        $perPage = 10;
        $offset = ($page - 1) * $perPage;

        $type = $_GET['type'] ?? null;
        $status = $_GET['status'] ?? null;
        $month = $_GET['month'] ?? null;
        $employeeId = filter_input(INPUT_GET, 'employee_id', FILTER_VALIDATE_INT);

        $conditions = [];
        $params = [];

        if ($type) {
            $conditions[] = "l.type = :type";
            $params[':type'] = $type;
        }

        if ($status) {
            $conditions[] = "l.statut = :status";
            $params[':status'] = $status;
        }

        if ($month) {
            $conditions[] = "DATE_FORMAT(l.date_debut, '%Y-%m') = :month";
            $params[':month'] = $month;
        }

        if ($employeeId) {
            $conditions[] = "l.employe_id = :employee_id";
            $params[':employee_id'] = $employeeId;
        }

        $whereClause = count($conditions) ? "WHERE " . implode(" AND ", $conditions) : "";

        $stmt = $conn->prepare("
            SELECT l.*, e.nom, e.prenom
            FROM leaves l
            JOIN employees e ON l.employe_id = e.id
            $whereClause
            ORDER BY l.date_debut DESC
            LIMIT :limit OFFSET :offset
        ");
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        $leaves = $stmt->fetchAll(PDO::FETCH_ASSOC);
        sendResponse(true, $leaves);
    }

    // 🔹 PUT (mise à jour statut)
    if ($method === 'PUT' && isset($_GET['id'])) {
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
        if (!$id) sendResponse(false, null, 'ID invalide', 400);

        $data = json_decode(file_get_contents('php://input'), true);
        $newStatus = $data['status'] ?? null;
        $reason = $data['reason'] ?? null;

        if (!in_array($newStatus, ['approuvé', 'refusé', 'annulé'])) {
            sendResponse(false, null, 'Statut invalide', 400);
        }

        // Récupérer les infos du congé
        $stmtLeaveInfo = $conn->prepare("SELECT type, jours_pris, employe_id FROM leaves WHERE id = ?");
        $stmtLeaveInfo->execute([$id]);
        $leaveInfo = $stmtLeaveInfo->fetch(PDO::FETCH_ASSOC);

        if ($leaveInfo && $newStatus === 'approuvé') {
            $typeCol = match ($leaveInfo['type']) {
                'annuel' => 'solde_annuel',
                'maladie' => 'solde_maladie',
                'maternite' => 'solde_maternite',
                default => null
            };

            if ($typeCol) {
                $sql = "UPDATE leave_balance 
                        SET $typeCol = GREATEST(0, $typeCol - :jours) 
                        WHERE employe_id = :employe_id";

                $stmtUpdateSolde = $conn->prepare($sql);
                $stmtUpdateSolde->execute([
                    ':jours' => $leaveInfo['jours_pris'],
                    ':employe_id' => $leaveInfo['employe_id']
                ]);
            }
        }

        // Mise à jour du statut
        $stmt = $conn->prepare("
            UPDATE leaves SET statut = :statut, motif = :motif, processed_by = :user_id, processed_at = NOW()
            WHERE id = :id
        ");
        $stmt->execute([
            ':statut' => $newStatus,
            ':motif' => $reason,
            ':user_id' => $_SESSION['user_id'] ?? null,
            ':id' => $id
        ]);

        // 🔔 Notifier l'employé concerné
        $stmtLeave = $conn->prepare("SELECT l.employe_id, u.id AS user_id FROM leaves l
            JOIN employees e ON l.employe_id = e.id
            JOIN users u ON e.user_id = u.id
            WHERE l.id = ?");
        $stmtLeave->execute([$id]);
        $infos = $stmtLeave->fetch(PDO::FETCH_ASSOC);

        if ($infos && $infos['user_id']) {
            $titre = "Demande de congé traitée";
            $message = "Votre demande a été " . $newStatus . ".";

            $stmtNotif = $conn->prepare("
                INSERT INTO notifications (user_id, titre, message, type, lien)
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmtNotif->execute([
                $infos['user_id'],
                $titre,
                $message,
                'congé',
                'employee.php#historique'
            ]);
        }

        sendResponse(true, null, 'Statut mis à jour');
    }

    // 🔹 POST (ajout d’une demande de congé)
    if ($method === 'POST') {
        $data = $_POST;

        if (empty($data['employe_id']) || empty($data['type']) || empty($data['date_debut']) || empty($data['date_fin'])) {
            sendResponse(false, null, 'Champs requis manquants', 400);
        }

        $stmt = $conn->prepare("
            INSERT INTO leaves (employe_id, type, date_debut, date_fin, statut, motif, justificatif, created_by, created_at)
            VALUES (?, ?, ?, ?, 'en attente', ?, ?, ?, NOW())
        ");
        $stmt->execute([
            $data['employe_id'],
            $data['type'],
            $data['date_debut'],
            $data['date_fin'],
            $data['motif'] ?? null,
            $data['justificatif'] ?? null,
            $_SESSION['user_id'] ?? null
        ]);

        // 🔔 Notification RH
        $stmtUser = $conn->prepare("SELECT nom, prenom FROM employees WHERE id = ?");
        $stmtUser->execute([$data['employe_id']]);
        $emp = $stmtUser->fetch(PDO::FETCH_ASSOC);

        $titre = "Nouvelle demande de congé";
        $message = "Demande de congé de la part de {$emp['nom']} {$emp['prenom']}";

        $stmtNotif = $conn->prepare("
            INSERT INTO notifications (user_id, titre, message, type)
            SELECT id, ?, ?, 'congé'
            FROM users
            WHERE role = 'RH'
        ");
        $stmtNotif->execute([$titre, $message]);

        sendResponse(true, null, 'Demande envoyée', 201);
    }

    // 🔹 DELETE
    if ($method === 'DELETE' && isset($_GET['id'])) {
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
        if (!$id) sendResponse(false, null, 'ID invalide', 400);

        $stmt = $conn->prepare("DELETE FROM leaves WHERE id = ?");
        $stmt->execute([$id]);

        sendResponse(true, null, 'Demande supprimée');
    }

    sendResponse(false, null, 'Méthode non autorisée', 405);

} catch (PDOException $e) {
    sendResponse(false, null, 'Erreur BDD : ' . $e->getMessage(), 500);
}
