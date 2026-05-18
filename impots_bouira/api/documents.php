<?php
require_once '../db.php';
session_start();

header('Content-Type: application/json');

// ✅ Vérification de session RH
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'RH') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Accès non autorisé']);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];

try {
    // 🔹 Détail d’un document
    if ($method === 'GET' && isset($_GET['id'])) {
        $stmt = $conn->prepare("
            SELECT d.*, e.nom, e.prenom, u.email AS uploaded_by_name
            FROM documents d
            JOIN employees e ON d.employe_id = e.id
            LEFT JOIN users u ON d.uploaded_by = u.id
            WHERE d.id = ?
        ");
        $stmt->execute([$_GET['id']]);
        echo json_encode($stmt->fetch());
        exit;
    }

    // 🔹 Liste des documents
    if ($method === 'GET') {
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 50;
        $type = isset($_GET['type']) ? trim($_GET['type']) : '';

        $sql = "
            SELECT d.id, d.type, d.nom AS nom_document, d.chemin, d.taille, d.created_at,
                   e.nom, e.prenom
            FROM documents d
            JOIN employees e ON d.employe_id = e.id
        ";

        $params = [];
        if (!empty($type)) {
            $sql .= " WHERE d.type = :type";
            $params[':type'] = $type;
        }

        $sql .= " ORDER BY d.created_at DESC LIMIT :limit";

        $stmt = $conn->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        echo json_encode($stmt->fetchAll());
        exit;
    }

    // 🔹 Upload d’un document
    if ($method === 'POST') {
        if (!isset($_POST['employe_id'], $_POST['type'], $_POST['nom']) || !isset($_FILES['file'])) {
            echo json_encode(['success' => false, 'message' => 'Données manquantes']);
            exit;
        }

        $employe_id = $_POST['employe_id'];
        $type = $_POST['type'];
        $nom = $_POST['nom'];
        $fichier = $_FILES['file'];

        $uploadDir = '../uploads/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $filename = time() . '_' . basename($fichier['name']);
        $targetFile = $uploadDir . $filename;

        if (move_uploaded_file($fichier['tmp_name'], $targetFile)) {
            // ➕ Insérer le document
            $stmt = $conn->prepare("
                INSERT INTO documents (employe_id, type, nom, chemin, taille, uploaded_by)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $employe_id,
                $type,
                $nom,
                $filename,
                $fichier['size'],
                $_SESSION['user_id']
            ]);

            // 🔔 Notification pour les RH (déjà présente)
            $stmtEmp = $conn->prepare("SELECT nom, prenom FROM employees WHERE id = ?");
            $stmtEmp->execute([$employe_id]);
            $emp = $stmtEmp->fetch(PDO::FETCH_ASSOC);

            $titre = "Nouveau document ajouté";
            $message = "Un document a été ajouté par {$emp['nom']} {$emp['prenom']}";

            $stmtNotif = $conn->prepare("
                INSERT INTO notifications (user_id, titre, message, type)
                SELECT id, ?, ?, 'document'
                FROM users
                WHERE role = 'RH'
            ");
            $stmtNotif->execute([$titre, $message]);

            // 🔔 Notification pour l’employé concerné
            $stmtUser = $conn->prepare("SELECT user_id FROM employees WHERE id = ?");
            $stmtUser->execute([$employe_id]);
            $user = $stmtUser->fetch(PDO::FETCH_ASSOC);

            if ($user && $user['user_id']) {
                $notifEmp = $conn->prepare("
                    INSERT INTO notifications (user_id, titre, message, type, lien)
                    VALUES (?, ?, ?, ?, ?)
                ");
                $notifEmp->execute([
                    $user['user_id'],
                    "Document ajouté",
                    "Un nouveau document a été ajouté à votre dossier.",
                    "document",
                    "employee.php#documents"
                ]);
            }

            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Échec de l\'upload']);
        }
        exit;
    }

    // 🔹 Supprimer un document
    if ($method === 'DELETE' && isset($_GET['id'])) {
        $stmt = $conn->prepare("SELECT chemin FROM documents WHERE id = ?");
        $stmt->execute([$_GET['id']]);
        $doc = $stmt->fetch();

        if ($doc) {
            $filePath = '../uploads/' . $doc['chemin'];
            if (file_exists($filePath)) {
                unlink($filePath);
            }

            $conn->prepare("DELETE FROM documents WHERE id = ?")->execute([$_GET['id']]);
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Document introuvable']);
        }
        exit;
    }

    // Méthode non autorisée
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erreur BDD : ' . $e->getMessage()]);
}
?>
