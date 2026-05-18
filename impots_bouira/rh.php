<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'RH') {
    header("Location: login.php");
    exit;
}
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?> 

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portail RH - Direction des Impôts</title>
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="rh.css">
    <link href="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/locales/fr.min.js"></script>

    <meta name="csrf-token" content="<?php echo $_SESSION['csrf_token'] ?? ''; ?>">
     
</head>
<body>
    <!-- SIDEBAR -->
    <section id="sidebar">
        <a href="#" class="brand">
            <i class='bx bxs-building bx-lg'></i>
            <span class="text">Portail RH</span>
        </a>
        <ul class="side-menu top">
            <li class="active" data-target="dashboard">
                <a href="#">
                    <i class='bx bxs-dashboard bx-sm'></i>
                    <span class="text">Tableau de bord</span>
                </a>
            </li>
            <li data-target="employees">
                <a href="#">
                    <i class='bx bxs-user-detail bx-sm'></i>
                    <span class="text">Employés</span>
                </a>
            </li>
            <li data-target="leaves">
                <a href="#">
                    <i class='bx bxs-calendar bx-sm'></i>
                    <span class="text">Congés</span>
                </a>
            </li>
            <li data-target="documents">
                <a href="#">
                    <i class='bx bxs-file-doc bx-sm'></i>
                    <span class="text">Documents</span>
                </a>
            </li>
            <li data-target="messenger">
                <a href="#">
                    <i class='bx bxs-message-dots bx-sm'></i>
                    <span class="text">Messagerie</span>
                </a>
            </li>
            <li data-target="agenda">
                <a href="#">
                    <i class='bx bxs-calendar bx-sm'></i>
                    <span class="text">Agenda</span>
                </a>
            </li>
        </ul>
        <ul class="side-menu bottom">
            <li data-target="settings">
                <a href="#">
                    <i class='bx bxs-cog bx-sm bx-spin-hover'></i>
                    <span class="text">Paramètres</span>
                </a>
            </li>
            <li>
                <a href="login.php" class="logout">
                    <i class='bx bx-power-off bx-sm bx-burst-hover'></i>
                    <span class="text">Déconnexion</span>
                </a>
            </li>
        </ul>
    </section>
    <!-- SIDEBAR -->

    <!-- CONTENT -->
    <section id="content">
        <!-- NAVBAR -->
        <nav>
            <i class='bx bx-menu bx-sm'></i>
            <form action="#">
                <div class="form-input">
                    <input type="search" placeholder="Rechercher...">
                    <button type="submit" class="search-btn"><i class='bx bx-search'></i></button>
                </div>
            </form>
            <input type="checkbox" class="checkbox" id="switch-mode" hidden />
            <label class="swith-lm" for="switch-mode">
                <i class="bx bxs-moon"></i>
                <i class="bx bx-sun"></i>
                <div class="ball"></div>
            </label>

            <!-- Notification Bell -->
            <a href="#" class="notification" id="notificationIcon">
                <i class='bx bxs-bell bx-tada-hover'></i>
                <span class="num" id="notificationCount">0</span>
            </a>
            <div class="notification-menu" id="notificationMenu">
                <h4>Notifications</h4>
                <ul id="notificationList"></ul>
            </div>
            
            <!-- Profile Menu -->
            <a href="#" class="profile" id="profileIcon">
                <img src="https://placehold.co/600x400/png" alt="Profile">
            </a>
        </nav>
        <!-- NAVBAR -->

        <!-- MAIN -->
        <main>
            <!-- Dashboard Section -->
            <div id="dashboard" class="content-section active">
                <div class="head-title">
                    <div class="left">
                        <h1>Tableau de bord</h1>
                        <ul class="breadcrumb">
                            <li>
                                <a href="#">RH</a>
                            </li>
                            <li><i class='bx bx-chevron-right'></i></li>
                            <li>
                                <a class="active" href="#">Tableau de bord</a>
                            </li>
                        </ul>
                    </div>
                </div>

                <ul class="box-info">
                    <li>
                        <i class='bx bxs-group'></i>
                        <span class="text">
                            <h3 id="total-employees">0</h3>
                            <p>Employés</p>
                        </span>
                    </li>
                    <li>
                        <i class='bx bxs-calendar-exclamation'></i>
                        <span class="text">
                            <h3 id="pending-leaves">0</h3>
                            <p>Demandes en attente</p>
                        </span>
                    </li>
                    <li>
                        <i class='bx bxs-calendar-check'></i>
                        <span class="text">
                            <h3 id="current-leaves">0</h3>
                            <p>Congés ce mois</p>
                        </span>
                    </li>
                </ul>

                <div class="table-data">
                    <div class="todo">
                        <div class="head">
                            <h3>Actions à effectuer</h3>
                            <i class='bx bx-plus icon' id="add-task-btn"></i>
                            <i class='bx bx-filter filter-tasks'></i>
                        </div>
                        <div class="task-input" id="task-input" style="display: none;">
                            <input type="text" id="new-task-input" placeholder="Ajouter une nouvelle action...">
                            <button id="save-task-btn" class="btn-save-task">Ajouter</button>
                        </div>
                        <ul class="todo-list" id="todo-list">
                            <!-- Les tâches seront ajoutées dynamiquement ici -->
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Employees Section -->
            <div id="employees" class="content-section">
                <div class="head-title">
                    <div class="left">
                        <h1>Gestion des employés</h1>
                        <ul class="breadcrumb">
                            <li>
                                <a href="#">RH</a>
                            </li>
                            <li><i class='bx bx-chevron-right'></i></li>
                            <li>
                                <a class="active" href="#">Employés</a>
                            </li>
                        </ul>
                    </div>
                    <a href="#" class="btn-add" onclick="openAddEmployeeModal()">
                        <i class='bx bx-plus'></i>
                        <span class="text">Ajouter</span>
                    </a>                    
                </div>
                
                <div class="table-data">
                    <div class="order" style="flex-grow: 1;">
                        <div class="head">
                            <h3>Liste des employés</h3>
                            <div class="search-filter">
                                <input type="text" id="employee-search" placeholder="Rechercher un employé...">
                                <select id="service-filter">
                                    <option value="">Tous les services</option>
                                    <!-- Rempli dynamiquement par JavaScript -->
                                </select>
                            </div>
                        </div>
                        <table id="employees-table">
                            <thead>
                                <tr>
                                    <th>Matricule</th>
                                    <th>Nom</th>
                                    <th>Prénom</th>
                                    <th>Grade</th>
                                    <th>Poste</th>
                                    <th>Service</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <!-- Rempli dynamiquement par JavaScript -->
                            </tbody>
                        </table>
                        <div class="pagination">
                            <button id="prev-page"><i class='bx bx-chevron-left'></i></button>
                            <span id="page-info">Page 1</span>
                            <button id="next-page"><i class='bx bx-chevron-right'></i></button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Leaves Section -->
            <div id="leaves" class="content-section">
                <div class="head-title">
                    <div class="left">
                        <h1>Gestion des congés</h1>
                        <ul class="breadcrumb">
                            <li>
                                <a href="#">RH</a>
                            </li>
                            <li><i class='bx bx-chevron-right'></i></li>
                            <li>
                                <a class="active" href="#">Congés</a>
                            </li>
                        </ul>
                    </div>
                    <div class="leave-filters">
                        <select id="leave-type-filter">
                            <option value="">Tous les types</option>
                            <option value="annuel">Annuel</option>
                            <option value="maladie">Maladie</option>
                            <option value="exceptionnel">Exceptionnel</option>
                            <option value="sans solde">Sans solde</option>
                            <option value="maternite">Maternité</option>
                        </select>
                        <select id="leave-status-filter">
                            <option value="">Tous les statuts</option>
                            <option value="en attente">En attente</option>
                            <option value="approuvé">Approuvé</option>
                            <option value="refusé">Refusé</option>
                        </select>
                        <input type="month" id="leave-month-filter">
                    </div>
                </div>

                <div class="table-data">
                    <div class="order" style="flex-grow: 1;">
                        <div class="head">
                            <h3>Demandes de congé</h3>
                            <div class="search-filter">
                                <input type="text" id="leave-search" placeholder="Rechercher...">
                            </div>
                        </div>
                        <table id="leaves-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Employé</th>
                                    <th>Type</th>
                                    <th>Période</th>
                                    <th>Jours</th>
                                    <th>Statut</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <!-- Rempli dynamiquement par JavaScript -->
                            </tbody>
                        </table>
                        <div class="pagination">
                            <button id="prev-leave-page"><i class='bx bx-chevron-left'></i></button>
                            <span id="leave-page-info">Page 1</span>
                            <button id="next-leave-page"><i class='bx bx-chevron-right'></i></button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Documents Section -->
            <div id="documents" class="content-section">
                <div class="head-title">
                    <div class="left">
                        <h1>Gestion des documents</h1>
                        <ul class="breadcrumb">
                            <li>
                                <a href="#">RH</a>
                            </li>
                            <li><i class='bx bx-chevron-right'></i></li>
                            <li>
                                <a class="active" href="#">Documents</a>
                            </li>
                        </ul>
                    </div>
                    <a href="#" class="btn-add" onclick="openUploadDocumentModal()">
                        <i class='bx bx-upload'></i>
                        <span class="text">Uploader</span>
                    </a>
                </div>

                <div class="table-data">
                    <div class="order" style="flex-grow: 1;">
                        <div class="head">
                            <h3>Documents des employés</h3>
                            <div class="search-filter">
                                <input type="text" id="document-search" placeholder="Rechercher...">
                                <select id="document-type-filter">
                                    <option value="">Tous types</option>
                                    <option value="contrat">Contrat</option>
                                    <option value="cv">CV</option>
                                    <option value="diplome">Diplôme</option>
                                    <option value="autre">Autre</option>
                                </select>
                            </div>
                        </div>
                        <table id="documents-table">
                            <thead>
                                <tr>
                                    <th>Employé</th>
                                    <th>Type</th>
                                    <th>Nom</th>
                                    <th>Taille</th>
                                    <th>Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <!-- Rempli dynamiquement par JavaScript -->
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>


<!-- Section Messagerie -->
<div id="messenger" class="content-section">
    <div class="head-title">
        <div class="left">
            <h1>Messagerie</h1>
            <ul class="breadcrumb">
                <li><a href="#">RH</a></li>
                <li><i class='bx bx-chevron-right'></i></li>
                <li><a class="active" href="#">Messagerie</a></li>
            </ul>
        </div>
        <a href="#" class="btn-add" onclick="openNewMessageModal()">
            <i class='bx bx-plus'></i>
            <span class="text">Nouveau message</span>
        </a>
    </div>

    <div class="table-data">
        <div class="order" style="flex-grow: 1;">
            <div class="head">
                <h3>Messages</h3>
                <div class="message-tabs">
                    <button class="active" data-tab="inbox">Boîte de réception</button>
                    <button data-tab="sent">Messages envoyés</button>
                </div>
            </div>
            <div class="message-list" id="inbox-messages">
                <!-- Messages seront chargés ici -->
            </div>
            <div class="message-list" id="sent-messages" style="display: none;">
                <!-- Messages envoyés seront chargés ici -->
            </div>
        </div>
    </div>
</div>
<!-- Agenda Section -->
            <div id="agenda" class="content-section">
                <div class="head-title">
                    <div class="left">
                        <h1>Agenda</h1>
                        <ul class="breadcrumb">
                            <li><a href="#">RH</a></li>
                            <li><i class='bx bx-chevron-right'></i></li>
                            <li><a class="active" href="#">Agenda</a></li>
                        </ul>
                    </div>
                    <a href="#" class="btn-add" onclick="openAddEventModal()">
                        <i class='bx bx-plus'></i>
                        <span class="text">Ajouter un événement</span>
                    </a>
                </div>
                <div id="calendar" style="min-height: 600px;"></div>
            </div>

            <!-- Settings Section -->
            <div id="settings" class="content-section">
                <div class="head-title">
                    <div class="left">
                        <h1>Paramètres</h1>
                        <ul class="breadcrumb">
                            <li>
                                <a href="#">RH</a>
                            </li>
                            <li><i class='bx bx-chevron-right'></i></li>
                            <li>
                                <a class="active" href="#">Paramètres</a>
                            </li>
                        </ul>
                    </div>
                </div>

                <div class="settings-grid">
    <!-- Modifier Email -->
    <div class="settings-card">
    <h3><i class='bx bx-envelope'></i> Modifier l'email</h3>
    <form id="email-form">
        <div class="setting-item">
            <label>Nouvel email :</label>
            <input type="email" id="new-email" required>
        </div>
        <div class="setting-item">
            <label>Confirmer le nouvel email :</label>
            <input type="email" id="confirm-email" required>
        </div>
        <div class="setting-item">
            <label>Mot de passe actuel :</label>
            <input type="password" id="password-confirm" required>
        </div>
        <button type="submit" class="btn-save">Mettre à jour</button>
    </form>
</div>


    <!-- Modifier mot de passe -->
    <div class="settings-card">
        <h3><i class='bx bxs-lock-alt'></i> Changer le mot de passe</h3>
        <form id="password-form">
            <div class="setting-item">
                <label>Mot de passe actuel :</label>
                <input type="password" id="current-password" required>
            </div>
            <div class="setting-item">
                <label>Nouveau mot de passe :</label>
                <input type="password" id="new-password" required>
            </div>
            <div class="setting-item">
                <label>Confirmer le mot de passe :</label>
                <input type="password" id="confirm-password" required>
            </div>
            <button type="submit" class="btn-save">Changer</button>
        </form>
    </div>
</div>           
                
            </div>
        </main>
        <!-- MAIN -->
    </section>
    <!-- CONTENT -->

    <!-- Add Employee Modal -->
    <div id="addEmployeeModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('addEmployeeModal')">&times;</span>
            <h2>Ajouter un employé</h2>
            <form id="addEmployeeForm" enctype="multipart/form-data">
                <div class="form-row">
                    <div class="form-group">
                        <label for="emp-matricule">Matricule*</label>
                        <input type="text" id="emp-matricule" name="matricule" required>
                    </div>
                    <div class="form-group">
                        <label for="emp-cin">CIN</label>
                        <input type="text" id="emp-cin" name="cin">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="emp-nom">Nom*</label>
                        <input type="text" id="emp-nom" name="nom" required>
                    </div>
                    <div class="form-group">
                        <label for="emp-prenom">Prénom*</label>
                        <input type="text" id="emp-prenom" name="prenom" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="emp-date-naissance">Date naissance</label>
                        <input type="date" id="emp-date-naissance" name="date_naissance">
                    </div>
                    <div class="form-group">
                        <label for="emp-date-embauche">Date embauche*</label>
                        <input type="date" id="emp-date-embauche" name="date_embauche" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="emp-grade">Grade</label>
                        <select id="emp-grade" name="grade_id">
                            <option value="">Sélectionner un grade</option>
                            <!-- Rempli dynamiquement par JavaScript -->
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="emp-poste">Poste</label>
                        <select id="emp-poste" name="poste_id">
                            <option value="">Sélectionner un poste</option>
                            <!-- Rempli dynamiquement par JavaScript -->
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="emp-service">Service</label>
                    <select id="emp-service" name="service_id">
                        <option value="">Sélectionner un service</option>
                        <!-- Rempli dynamiquement par JavaScript -->
                    </select>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="emp-telephone">Téléphone</label>
                        <input type="text" id="emp-telephone" name="telephone">
                    </div>
                    <div class="form-group">
                        <label for="emp-photo">Photo</label>
                        <input type="file" id="emp-photo" name="photo" accept="image/*">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="emp-adresse">Adresse</label>
                    <textarea id="emp-adresse" name="adresse" rows="2"></textarea>
                </div>
                
                <div class="form-group">
                    <label>
                        <input type="checkbox" id="create-user-account" name="create_account">
                        Créer un compte utilisateur
                    </label>
                </div>
                
                <div id="user-account-fields" style="display: none;">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="user-email">Email*</label>
                            <input type="email" id="user-email" name="email">
                        </div>
                        <div class="form-group">
                            <label for="user-role">Rôle*</label>
                            <select id="user-role" name="role">
                                <option value="Employe">Employé</option>
                                
                                <option value="RH">RH</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="user-password">Mot de passe*</label>
                            <input type="password" id="user-password" name="password" required>
                        </div>
                        <div class="form-group">
                            <label for="user-password-confirm">Confirmer le mot de passe*</label>
                            <input type="password" id="user-password-confirm" name="password_confirm" required>
                        </div>
                    </div>
                </div>

                
                <div class="form-actions">
                    <button type="button" class="btn-cancel" onclick="closeModal('addEmployeeModal')">Annuler</button>
                    <button type="submit" class="btn-submit">Enregistrer</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Upload Document Modal -->
    <div id="uploadDocumentModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('uploadDocumentModal')">&times;</span>
            <h2>Uploader un document</h2>
            <form id="uploadDocumentForm" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="doc-employee">Employé*</label>
                    <select id="doc-employee" name="employe_id" required>
                        <option value="">Sélectionner un employé</option>
                        <!-- Rempli dynamiquement par JavaScript -->
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="doc-type">Type de document*</label>
                    <select id="doc-type" name="type" required>
                        <option value="">Sélectionner un type</option>
                        <option value="contrat">Contrat</option>
                        <option value="cv">CV</option>
                        <option value="diplome">Diplôme</option>
                        <option value="autre">Autre</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="doc-name">Nom du document*</label>
                    <input type="text" id="doc-name" name="nom" required>
                </div>
                
                <div class="form-group">
                    <label for="doc-file">Fichier*</label>
                    <input type="file" id="doc-file" name="file" required>
                </div>
                
                <div class="form-actions">
                    <button type="button" class="btn-cancel" onclick="closeModal('uploadDocumentModal')">Annuler</button>
                    <button type="submit" class="btn-submit">Uploader</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Employee Details Modal -->
    <div id="employeeModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('employeeModal')">&times;</span>
            <div class="modal-header">
                <h3>Détails de l'employé</h3>
                <div class="employee-photo">
                    <img id="emp-detail-photo" src="https://placehold.co/600x400/png" alt="Photo employé">
                </div>
            </div>
            
            <div class="employee-details">
                <div class="detail-row">
                    <span class="label">Matricule:</span>
                    <span id="emp-detail-matricule">-</span>
                </div>
                <div class="detail-row">
                    <span class="label">Nom complet:</span>
                    <span id="emp-detail-nom">-</span>
                </div>
                <div class="detail-row">
                    <span class="label">CIN:</span>
                    <span id="emp-detail-cin">-</span>
                </div>
                <div class="detail-row">
                    <span class="label">Date naissance:</span>
                    <span id="emp-detail-naissance">-</span>
                </div>
                <div class="detail-row">
                    <span class="label">Grade:</span>
                    <span id="emp-detail-grade">-</span>
                </div>
                <div class="detail-row">
                    <span class="label">Poste:</span>
                    <span id="emp-detail-poste">-</span>
                </div>
                <div class="detail-row">
                    <span class="label">Service:</span>
                    <span id="emp-detail-service">-</span>
                </div>
                <div class="detail-row">
                    <span class="label">Date embauche:</span>
                    <span id="emp-detail-embauche">-</span>
                </div>
                <div class="detail-row">
                    <span class="label">Téléphone:</span>
                    <span id="emp-detail-telephone">-</span>
                </div>
                <div class="detail-row">
                    <span class="label">Adresse:</span>
                    <span id="emp-detail-adresse">-</span>
                </div>
                
                <div class="detail-section">
                    <h4>Compte utilisateur</h4>
                    <div class="detail-row">
                        <span class="label">Email:</span>
                        <span id="emp-detail-email">-</span>
                    </div>
                    <div class="detail-row">
                        <span class="label">Rôle:</span>
                        <span id="emp-detail-role">-</span>
                    </div>
                    <div class="detail-row">
                        <span class="label">Dernière connexion:</span>
                        <span id="emp-detail-lastlogin">-</span>
                    </div>
                </div>
                
                <div class="detail-section">
                    <h4>Soldes de congé</h4>
                    <div class="detail-row">
                        <span class="label">Annuel:</span>
                        <span id="emp-detail-solde-annuel">-</span>
                    </div>
                    <div class="detail-row">
                        <span class="label">Maladie:</span>
                        <span id="emp-detail-solde-maladie">-</span>
                    </div>
                    <div class="detail-row">
                        <span class="label">Maternité:</span>
                        <span id="emp-detail-solde-maternite">-</span>
                    </div>
                </div>
            </div>
            
            <div class="modal-actions">
                <button class="btn-edit" onclick="editEmployee()"><i class='bx bx-edit'></i> Modifier</button>
                <button class="btn-documents" onclick="viewEmployeeDocuments()"><i class='bx bx-folder-open'></i> Documents</button>
                <button class="btn-leaves" onclick="viewEmployeeLeaves()"><i class='bx bx-calendar'></i> Congés</button>
            </div>
        </div>
    </div>

    <!-- Leave Details Modal -->
    <div id="leaveModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('leaveModal')">&times;</span>
            <h3>Détails de la demande de congé</h3>
            <div class="leave-details">
                <div class="detail-row">
                    <span class="label">ID:</span>
                    <span id="leave-detail-id">-</span>
                </div>
                <div class="detail-row">
                    <span class="label">Employé:</span>
                    <span id="leave-detail-employee">-</span>
                </div>
                <div class="detail-row">
                    <span class="label">Type:</span>
                    <span id="leave-detail-type">-</span>
                </div>
                <div class="detail-row">
                    <span class="label">Période:</span>
                    <span id="leave-detail-period">-</span>
                </div>
                <div class="detail-row">
                    <span class="label">Jours:</span>
                    <span id="leave-detail-days">-</span>
                </div>
                <div class="detail-row">
                    <span class="label">Statut:</span>
                    <span id="leave-detail-status" class="status">-</span>
                </div>
                <div class="detail-row">
                    <span class="label">Motif:</span>
                    <span id="leave-detail-reason">-</span>
                </div>
                <div class="detail-row">
                    <span class="label">Justificatif:</span>
                    <span id="leave-detail-justificatif">-</span>
                </div>
                <div class="detail-row">
                    <span class="label">Demandé le:</span>
                    <span id="leave-detail-created">-</span>
                </div>
                <div class="detail-row">
                    <span class="label">Traité par:</span>
                    <span id="leave-detail-processed-by">-</span>
                </div>
                <div class="detail-row">
                    <span class="label">Traité le:</span>
                    <span id="leave-detail-processed-at">-</span>
                </div>
            </div>
            
            <div class="modal-actions" id="leave-actions">
            
            </div>
        </div>
    </div>

    <!-- Document Details Modal -->
    <div id="documentModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('documentModal')">&times;</span>
            <h3>Détails du document</h3>
            <div class="document-details">
                <div class="detail-row">
                    <span class="label">Employé:</span>
                    <span id="doc-detail-employee">-</span>
                </div>
                <div class="detail-row">
                    <span class="label">Type:</span>
                    <span id="doc-detail-type">-</span>
                </div>
                <div class="detail-row">
                    <span class="label">Nom:</span>
                    <span id="doc-detail-name">-</span>
                </div>
                <div class="detail-row">
                    <span class="label">Taille:</span>
                    <span id="doc-detail-size">-</span>
                </div>
                <div class="detail-row">
                    <span class="label">Uploadé le:</span>
                    <span id="doc-detail-date">-</span>
                </div>
                <div class="detail-row">
                    <span class="label">Uploadé par:</span>
                    <span id="doc-detail-uploader">-</span>
                </div>
            </div>
            
            <div class="modal-actions">
                <a href="#" class="btn-download" id="doc-download-link" download>
                    <i class='bx bx-download'></i> Télécharger
                </a>
                <button class="btn-delete" onclick="deleteDocument()">
                    <i class='bx bx-trash'></i> Supprimer
                </button>
            </div>
        </div>
    </div>

    <!-- Notification Modal -->
    <div id="notificationModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('notificationModal')">&times;</span>
            <h3>Notifications</h3>
            <div class="notification-list" id="notification-list">
                <!-- Rempli dynamiquement par JavaScript -->
            </div>
        </div>
    </div>
    <!-- Edit Employee Modal -->
<div id="editEmployeeModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeModal('editEmployeeModal')">&times;</span>
        <h2>Modifier l'affectation de l'employé</h2>
        <form id="editEmployeeForm">
            <input type="hidden" id="edit-emp-id" name="employee_id">

            <div class="form-row">
                <div class="form-group">
                    <label>Matricule</label>
                    <input type="text" id="edit-emp-matricule" readonly>
                </div>
                <div class="form-group">
                    <label>CIN</label>
                    <input type="text" id="edit-emp-cin" readonly>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Nom</label>
                    <input type="text" id="edit-emp-nom" readonly>
                </div>
                <div class="form-group">
                    <label>Prénom</label>
                    <input type="text" id="edit-emp-prenom" readonly>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Date de naissance</label>
                    <input type="date" id="edit-emp-date-naissance" readonly>
                </div>
                <div class="form-group">
                    <label>Date d'embauche</label>
                    <input type="date" id="edit-emp-date-embauche" readonly>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="edit-emp-grade">Grade</label>
                    <select id="edit-emp-grade" name="grade_id">
                        <option value="">Sélectionner un grade</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="edit-emp-poste">Poste</label>
                    <select id="edit-emp-poste" name="poste_id">
                        <option value="">Sélectionner un poste</option>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label for="edit-emp-service">Service</label>
                <select id="edit-emp-service" name="service_id">
                    <option value="">Sélectionner un service</option>
                </select>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Téléphone</label>
                    <input type="text" id="edit-emp-telephone" readonly>
                </div>
                <div class="form-group">
                    <label>Adresse</label>
                    <textarea id="edit-emp-adresse" rows="2" readonly></textarea>
                </div>
            </div>

            <div class="form-actions">
                <button type="button" class="btn-cancel" onclick="closeModal('editEmployeeModal')">Annuler</button>
                <button type="submit" class="btn-submit">Enregistrer</button>
            </div>
        </form>
    </div>
</div>

    <!-- Profile Modal -->
    <div id="profileModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('profileModal')">&times;</span>
            <div class="profile-header">
                <div class="profile-photo">
                    <img id="profile-modal-photo" src="https://placehold.co/600x400/png" alt="Photo profil">
                    <button class="btn-change-photo">Changer photo</button>
                </div>
                <div class="profile-info">
                    <h3 id="profile-modal-name">-</h3>
                    <p id="profile-modal-role">-</p>
                    <p id="profile-modal-email">-</p>
                </div>
            </div>
            
            <div class="profile-stats">
                <div class="stat-item">
                    <i class='bx bxs-calendar'></i>
                    <span>Membre depuis</span>
                    <strong id="profile-modal-joined">-</strong>
                </div>
                <div class="stat-item">
                    <i class='bx bxs-log-in'></i>
                    <span>Dernière connexion</span>
                    <strong id="profile-modal-lastlogin">-</strong>
                </div>
            </div>
            
            <div class="profile-actions">
                <button class="btn-profile-action" onclick="openSettingsTab()">
                    <i class='bx bxs-cog'></i> Paramètres
                </button>
                <a href="login.php" class="btn-profile-action">
                    <i class='bx bx-power-off'></i> Déconnexion
                </a>
            </div>
        </div>
    </div>

<!-- Modal Nouveau Message -->
<div id="newMessageModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeModal('newMessageModal')">&times;</span>
        <h2>Nouveau message</h2>
        <form id="newMessageForm">
            <div class="form-group">
                <label for="receiver-email">Email du destinataire*</label>
                <input type="email" id="receiver-email" name="receiver_email" required>
            </div>
            <div class="form-group">
                <label for="message-subject">Sujet*</label>
                <input type="text" id="message-subject" name="subject" required>
            </div>
            <div class="form-group">
                <label for="message-content">Message*</label>
                <textarea id="message-content" name="content" rows="5" required></textarea>
            </div>
            <div class="form-actions">
                <button type="button" class="btn-cancel" onclick="closeModal('newMessageModal')">Annuler</button>
                <button type="submit" class="btn-submit" onclick="sendMessage()">Envoyer</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Détail Message -->
<div id="messageDetailModal" class="modal">
    <div class="modal-content">
        <input type="hidden" id="message-detail-id">
        <span class="close" onclick="closeModal('messageDetailModal')">&times;</span>
        <div class="message-detail-header">
            <h4 id="message-detail-subject"></h4>
            <div class="message-detail-meta">
                <div>
                    <span>De: </span><span id="message-detail-from"></span>
                    <span>À: </span><span id="message-detail-to"></span>
                </div>
                <span id="message-detail-date"></span>
            </div>
        </div>
        <div class="message-detail-content" id="message-detail-content"></div>
        <div class="modal-actions">
            <button type="button" class="btn-cancel" onclick="closeModal('messageDetailModal')">Fermer</button>
            <button type="button" class="btn-reply" onclick="replyToMessage()">Répondre</button>
            <button type="button" class="btn-delete" onclick="deleteMessage()">Supprimer</button>
        </div>
    </div>
</div>

<!-- Add Event Modal -->
    <div id="addEventModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('addEventModal')">&times;</span>
            <h2>Ajouter un événement</h2>
            <form id="eventForm">
                <div class="form-group">
                    <label for="event-title">Titre*</label>
                    <input type="text" id="event-title" name="title" required>
                </div>
                <div class="form-group">
                    <label for="event-description">Description</label>
                    <textarea id="event-description" name="description"></textarea>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="event-date">Date de début*</label>
                        <input type="datetime-local" id="event-date" name="start_date" required>
                    </div>
                    <div class="form-group">
                        <label for="event-end-date">Date de fin</label>
                        <input type="datetime-local" id="event-end-date" name="end_date">
                    </div>
                </div>
                <div class="form-group">
                    <label>
                        <input type="checkbox" id="is-holiday" name="is_holiday" value="1">
                        Jour férié
                    </label>
                </div>
                <div class="form-actions">
                    <button type="button" class="btn-cancel" onclick="closeModal('addEventModal')">Annuler</button>
                    <button type="submit" class="btn-submit">Enregistrer</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Event Detail Modal -->
    <div id="eventDetailModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('eventDetailModal')">&times;</span>
            <h3>Détails de l'événement</h3>
            <div class="event-details">
                <div class="detail-row">
                    <span class="label">Titre:</span>
                    <span id="event-detail-title">-</span>
                </div>
                <div class="detail-row">
                    <span class="label">Description:</span>
                    <span id="event-detail-description">-</span>
                </div>
                <div class="detail-row">
                    <span class="label">Type:</span>
                    <span id="event-detail-type">-</span>
                </div>
                <div class="detail-row">
                    <span class="label">Début:</span>
                    <span id="event-detail-start">-</span>
                </div>
                <div class="detail-row">
                    <span class="label">Fin:</span>
                    <span id="event-detail-end">-</span>
                </div>
            </div>
            <div class="modal-actions">
                <button id="edit-event-btn" class="btn-edit">
                    <i class='bx bx-edit'></i> Modifier
                </button>
                <button id="delete-event-btn" class="btn-delete">
                    <i class='bx bx-trash'></i> Supprimer
                </button>
            </div>
        </div>
    </div>

    <!-- Scripts -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
<script src="rh.js"></script>

</body>
</html>