<!-- login.php au lieu de login.html -->
<?php session_start(); if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
} ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Connexion - Système RH</title>
    <link rel="stylesheet" href="login.css">
    <link href="https://fonts.googleapis.com/css2?family=Jost:wght@500&display=swap" rel="stylesheet">
</head>
<body>
    <div class="main">  	
        <input type="checkbox" id="chk" aria-hidden="true">

        <!-- Employé -->
        <div class="signup">
            <form method="POST" action="login_process.php" id="employeForm">
                <label for="chk" aria-hidden="true">Employé</label>
                <div class="error-message" id="employeError"></div>
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                <input type="text" name="email_employe" placeholder="Matricule ou Email" required>
                <input type="password" name="password" placeholder="Mot de passe" required>
                <button type="submit" name="employe_login" id="employeBtn">Connexion</button>
                <div class="loader" id="employeLoader"></div>
            </form>
        </div>

        <!-- RH -->
        <div class="login">
            <form method="POST" action="login_process.php" id="adminForm">
                <label for="chk" aria-hidden="true">Administrateur</label>
                <div class="error-message" id="adminError"></div>
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                <input type="email" name="email_admin" placeholder="Email professionnel" required>
                <input type="password" name="password" placeholder="Mot de passe" required>
                <button type="submit" name="admin_login" id="adminBtn">Connexion</button>
                <div class="loader" id="adminLoader"></div>
            </form>
        </div>
    </div>
    <script src="login.js"></script>
</body>
</html>


