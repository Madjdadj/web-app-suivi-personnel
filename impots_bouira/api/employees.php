<?php
require_once '../db.php';
header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];
$override = $_SERVER['HTTP_X_HTTP_METHOD_OVERRIDE'] ?? null;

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
    // 🔹 Liste simple des employés (id, nom, prénom) pour les select
    if ($method === 'GET' && isset($_GET['simple'])) {
        $stmt = $conn->query("SELECT id, nom, prenom FROM employees ORDER BY nom, prenom");
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
        exit;
    }

    // 🔹 GET by ID
    if ($method === 'GET' && isset($_GET['id'])) {
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
        if (!$id) sendResponse(false, null, 'ID invalide', 400);

        $stmt = $conn->prepare("
            SELECT 
                e.*, 
                g.libelle AS grade, 
                p.nom AS poste, 
                s.nom AS service,
                u.email, u.role, u.last_login,
                lb.solde_annuel, lb.solde_maladie, lb.solde_maternite
            FROM employees e
            LEFT JOIN grades g ON e.grade_id = g.id
            LEFT JOIN postes p ON e.poste_id = p.id
            LEFT JOIN services s ON e.service_id = s.id
            LEFT JOIN users u ON e.user_id = u.id
            LEFT JOIN leave_balance lb ON e.id = lb.employe_id
            WHERE e.id = ?
        ");
        $stmt->execute([$id]);
        $employee = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$employee) sendResponse(false, null, 'Employé non trouvé', 404);

        sendResponse(true, $employee);
    }

    // 🔹 GET list + filtre
    if ($method === 'GET') {
        $page = max(1, filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT) ?? 1);
        $perPage = filter_input(INPUT_GET, 'per_page', FILTER_VALIDATE_INT) ?? 10;
        $offset = ($page - 1) * $perPage;
        $serviceId = filter_input(INPUT_GET, 'service_id', FILTER_VALIDATE_INT);
        $filter = $serviceId ? "WHERE e.service_id = :service_id" : "";

        $stmt = $conn->prepare("
            SELECT 
                e.id, e.matricule, e.nom, e.prenom,
                g.libelle AS grade, 
                p.nom AS poste, 
                s.nom AS service
            FROM employees e
            LEFT JOIN grades g ON e.grade_id = g.id
            LEFT JOIN postes p ON e.poste_id = p.id
            LEFT JOIN services s ON e.service_id = s.id
            $filter
            ORDER BY e.nom, e.prenom
            LIMIT :limit OFFSET :offset
        ");

        if ($serviceId) {
            $stmt->bindValue(':service_id', $serviceId, PDO::PARAM_INT);
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $employees = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if ($serviceId) {
            $countStmt = $conn->prepare("SELECT COUNT(*) FROM employees WHERE service_id = :service_id");
            $countStmt->execute([':service_id' => $serviceId]);
        } else {
            $countStmt = $conn->query("SELECT COUNT(*) FROM employees");
        }
        $total = $countStmt->fetchColumn();

        sendResponse(true, ['employees' => $employees, 'total' => (int)$total]);
    }

    // 🔹 POST (ajout)
    if ($method === 'POST' && !$override) {
        $data = $_POST;

        if (empty($data['matricule']) || empty($data['nom']) || empty($data['prenom']) || empty($data['date_embauche'])) {
            sendResponse(false, null, 'Champs obligatoires manquants', 400);
        }

        $photoPath = null;
        if (!empty($_FILES['photo']['name'])) {
            $uploadsDir = '../uploads/photos/';
            if (!is_dir($uploadsDir)) mkdir($uploadsDir, 0777, true);
            $filename = uniqid() . '_' . basename($_FILES['photo']['name']);
            $targetPath = $uploadsDir . $filename;
            if (move_uploaded_file($_FILES['photo']['tmp_name'], $targetPath)) {
                $photoPath = 'uploads/photos/' . $filename;
            }
        }

        $conn->beginTransaction();

        try {
            $stmt = $conn->prepare("
                INSERT INTO employees 
                (matricule, nom, prenom, cin, date_naissance, date_embauche, grade_id, poste_id, service_id, telephone, adresse, photo)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $data['matricule'],
                $data['nom'],
                $data['prenom'],
                $data['cin'] ?? null,
                $data['date_naissance'] ?? null,
                $data['date_embauche'],
                $data['grade_id'] ?? null,
                $data['poste_id'] ?? null,
                $data['service_id'] ?? null,
                $data['telephone'] ?? null,
                $data['adresse'] ?? null,
                $photoPath
            ]);

            $employeeId = $conn->lastInsertId();

            // Ajouter un solde de congés par défaut
            $stmtBalance = $conn->prepare("
                INSERT INTO leave_balance (employe_id, solde_annuel, solde_maladie, solde_maternite)
                VALUES (?, 30, 10, 84)
            ");
            $stmtBalance->execute([$employeeId]);

            if (!empty($data['create_account'])) {
                if (empty($data['email']) || empty($data['password'])) {
                    throw new Exception('Email et mot de passe requis pour créer un compte');
                }

                $hash = password_hash($data['password'], PASSWORD_DEFAULT);
                $role = in_array($data['role'], ['RH', 'Employe']) ? $data['role'] : 'Employe';

                $stmtUser = $conn->prepare("INSERT INTO users (email, password, role) VALUES (?, ?, ?)");
                $stmtUser->execute([$data['email'], $hash, $role]);
                $userId = $conn->lastInsertId();

                $conn->prepare("UPDATE employees SET user_id = ? WHERE id = ?")->execute([$userId, $employeeId]);
            }

            $conn->commit();
            sendResponse(true, ['id' => $employeeId], 'Employé ajouté avec succès', 201);
        } catch (Exception $e) {
            $conn->rollBack();
            sendResponse(false, null, 'Erreur lors de la création : ' . $e->getMessage(), 500);
        }
    }

    // 🔹 PUT (modification via FormData + X-HTTP-Method-Override)
    if ($method === 'POST' && $override === 'PUT' && isset($_GET['id'])) {
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
        $data = $_POST;

        if (!$id) sendResponse(false, null, 'ID invalide', 400);

        $stmt = $conn->prepare("
            UPDATE employees SET 
                grade_id = :grade_id,
                poste_id = :poste_id,
                service_id = :service_id
            WHERE id = :id
        ");
        $stmt->execute([
            ':grade_id' => $data['grade_id'] ?? null,
            ':poste_id' => $data['poste_id'] ?? null,
            ':service_id' => $data['service_id'] ?? null,
            ':id' => $id
        ]);

        $stmtUser = $conn->prepare("SELECT user_id FROM employees WHERE id = ?");
        $stmtUser->execute([$id]);
        $user = $stmtUser->fetch(PDO::FETCH_ASSOC);

        if ($user && $user['user_id']) {
            $notif = $conn->prepare("
                INSERT INTO notifications (user_id, titre, message, type, lien)
                VALUES (?, ?, ?, ?, ?)
            ");
            $notif->execute([
                $user['user_id'],
                "Modification de votre profil",
                "Votre affectation professionnelle (grade, poste ou service) a été modifiée.",
                "alerte",
                "employee.php#profil"
            ]);
        }

        sendResponse(true, null, 'Employé mis à jour avec succès');
    }

    // 🔹 DELETE
    if ($method === 'DELETE' && isset($_GET['id'])) {
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
        if (!$id) sendResponse(false, null, 'ID invalide', 400);

        $check = $conn->prepare("SELECT id FROM employees WHERE id = ?");
        $check->execute([$id]);
        if (!$check->fetch()) sendResponse(false, null, 'Employé introuvable', 404);

        $conn->beginTransaction();
        try {
            $conn->prepare("DELETE FROM leaves WHERE employe_id = ?")->execute([$id]);
            $conn->prepare("DELETE FROM documents WHERE employe_id = ?")->execute([$id]);
            $conn->prepare("DELETE FROM messages WHERE sender_id = (SELECT user_id FROM employees WHERE id = ?)")->execute([$id]);
            $conn->prepare("DELETE FROM messages WHERE receiver_id = (SELECT user_id FROM employees WHERE id = ?)")->execute([$id]);
            $conn->prepare("DELETE FROM leave_balance WHERE employe_id = ?")->execute([$id]);

            $stmt = $conn->prepare("SELECT user_id FROM employees WHERE id = ?");
            $stmt->execute([$id]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($user && $user['user_id']) {
                $conn->prepare("DELETE FROM users WHERE id = ?")->execute([$user['user_id']]);
            }

            $conn->prepare("DELETE FROM employees WHERE id = ?")->execute([$id]);

            $conn->commit();
            sendResponse(true, null, 'Employé et ses données associées supprimés avec succès');
        } catch (Exception $e) {
            $conn->rollBack();
            sendResponse(false, null, 'Erreur lors de la suppression : ' . $e->getMessage(), 500);
        }
    }

    sendResponse(false, null, 'Méthode non autorisée', 405);

} catch (PDOException $e) {
    sendResponse(false, null, 'Erreur BDD : ' . $e->getMessage(), 500);
}
