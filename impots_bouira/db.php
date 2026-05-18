<?php
// Configuration de la base de données
define('DB_HOST', 'localhost');
define('DB_NAME', 'impots_bouira');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Options PDO sécurisées
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4"
];

try {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
    $conn = new PDO($dsn, DB_USER, DB_PASS, $options);

    // Configuration supplémentaire
    $conn->exec("SET time_zone = '+01:00'");
    $conn->exec("SET sql_mode = 'STRICT_TRANS_TABLES,NO_ENGINE_SUBSTITUTION'");
} catch (PDOException $e) {
    // Ne pas afficher l'erreur directement à l'utilisateur
    error_log("Erreur de connexion DB : " . $e->getMessage());
    die("Erreur de connexion à la base de données.");
}

// ✅ Fonction ajoutée pour rendre la connexion accessible
function getDbConnection() {
    global $conn;
    return $conn;
}
?>
