<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Employe') {
    header("Location: login.php");
    exit;
}

// Protection CSRF
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portail Employé - Direction des Impôts</title>
    
    <!-- Boxicons -->
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <!-- FullCalendar -->
    <link href="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.css" rel="stylesheet">
    <!-- CSS -->
    <link rel="stylesheet" href="employee.css">
</head>
<body>
    <!-- SIDEBAR -->
    <section id="sidebar">
        <a href="#" class="brand">
            <i class='bx bxs-user-circle bx-lg'></i>
            <span class="text">Portail Employé</span>
        </a>
        
        <ul class="side-menu top">
            <li class="active" data-target="profil">
                <a href="#">
                    <i class='bx bxs-user bx-sm'></i>
                    <span class="text">Profil</span>
                </a>
            </li>
            <li data-target="demandes">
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
            <li data-target="parametres">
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

    <!-- CONTENT -->
    <section id="content">
        <!-- NAVBAR -->
        <nav>
            <i class='bx bx-menu bx-sm'></i>
            
            <div class="nav-right">
                <input type="checkbox" class="checkbox" id="switch-mode" hidden />
                <label class="swith-lm" for="switch-mode">
                    <i class="bx bxs-moon"></i>
                    <i class="bx bx-sun"></i>
                    <div class="ball"></div>
                </label>
                
                <a href="#" class="notification" id="notificationIcon">
                    <i class='bx bxs-bell bx-tada-hover'></i>
                    <span class="num" id="notificationCount">0</span>
                </a>
                
                <div id="notificationMenu" class="notification-menu">
                    <h4>Notifications</h4>
                    <ul id="notificationList"></ul>
                </div>
                
                <a href="#" class="profile" id="profileIcon">
                    <img src="uploads/profiles/<?= $_SESSION['user_id'] ?? 'default.png' ?>" alt="Profile">
                </a>
            </div>
        </nav>

        <!-- MAIN CONTENT -->
        <main>
            <!-- Profil Section -->
            <div id="profil" class="content-section active">
                <div class="profile-container">
                    <div class="profile-header">
                        <img id="photo-profil" src="uploads/photos/<?= $_SESSION['user_id'] ?? 'default.png' ?>" alt="Photo de profil" class="profile-photo">
                        <h2 id="nom-complet">Chargement...</h2>
                    </div>

                    <div class="profile-details">
                        <div class="detail-section" id="edit-contact-trigger">
                            <h3><i class='bx bxs-info-circle'></i> Informations personnelles</h3>
                            <div class="detail-grid">
                                <div class="detail-item">
                                    <span class="label">Email :</span>
                                    <span id="email-profil" class="value">Chargement...</span>
                                
                                    <span class="label">Téléphone :</span>
                                    <span id="telephone-profil" class="value">Chargement...</span>
                                
                                    <span class="label">CIN :</span>
                                    <span id="cin-profil" class="value">Chargement...</span>
</div>
                                    <div class="detail-item">
                                    <span class="label">Date de naissance :</span>
                                    <span id="naissance-profil" class="value">Chargement...</span>

                                    <span class="label">Adresse :</span>
                                    <span id="adresse-profil" class="value">Chargement...</span>
                                </div>
                            </div>
                        </div>

                        <div class="detail-section">
                            <h3><i class='bx bxs-briefcase'></i> Informations professionnelles</h3>
                            <div class="detail-grid">
                                <div class="detail-item">
                                    
                                    <span class="label">Grade :</span>
                                    <span id="grade-profil" class="value">Chargement...</span>
                                
                                    <span class="label">Poste :</span>
                                    <span id="poste-profil" class="value">Chargement...</span>
                                
                                    <span class="label">Service :</span>
                                    <span id="service-profil" class="value">Chargement...</span>
</div>
<div class="detail-item">
                                <span class="label">Matricule :</span>
                                    <span id="matricule-profil" class="value">Chargement...</span>
                                
                                    <span class="label">Date d'embauche :</span>
                                    <span id="embauche-profil" class="value">Chargement...</span>
                                </div>
                            </div>
                        </div>

                        <div class="detail-section">
                            <h3><i class='bx bxs-calendar'></i> Solde de congés</h3>
                            <div class="detail-grid">
                                <div class="detail-item">
                                    <span class="label">Congés annuels :</span>
                                    <span id="solde-annuel" class="value">Chargement...</span>
                                
                                    <span class="label">Congés maladie :</span>
                                    <span id="solde-maladie" class="value">Chargement...</span>
                                
                                    <span class="label">Congés maternité :</span>
                                    <span id="solde-maternite" class="value">Chargement...</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Demandes Section -->
            <div id="demandes" class="content-section">
                <div class="dashboard">
                    <div class="card">
                        <h3>Solde de congés</h3>
                        <div class="solde-grid">
                            <div>
                                <span>Annuel :</span>
                                <p id="solde-annuel-card">30 jours</p>
                            </div>
                            <div>
                                <span>Maladie :</span>
                                <p id="solde-maladie-card">10 jours</p>
                            </div>
                            <div>
                                <span>Maternité :</span>
                                <p id="solde-maternite-card">84 jours</p>
                            </div>
                        </div>
                    </div>

                    <div class="form-container">
                        <h2>Nouvelle demande de congé</h2>
                        <form id="leave-request-form" method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                            
                            <div class="form-group">
                                <label for="leave-type">Type de congé</label>
                                <select id="leave-type" name="type" required>
                                    <option value="">-- Sélectionnez --</option>
                                    <option value="annuel">Annuel</option>
                                    <option value="maladie">Maladie</option>
                                    <option value="exceptionnel">Exceptionnel</option>
                                    <option value="maternite">Maternité</option>
                                    <option value="sans-solde">Sans solde</option>
                                </select>
                            </div>

                            <div class="form-row">
                                <div class="form-group">
                                    <label for="start-date">Date de début</label>
                                    <input type="date" id="start-date" name="date_debut" required>
                                </div>
                                <div class="form-group">
                                    <label for="end-date">Date de fin</label>
                                    <input type="date" id="end-date" name="date_fin" required>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="justificatif">Justificatif (si nécessaire)</label>
                                <input type="file" id="justificatif" name="justificatif" accept=".pdf,.jpg,.jpeg,.png">
                                <small>Formats acceptés: PDF, JPG, PNG (Max 2MB)</small>
                                <div id="file-name-display"></div>
                            </div>

                            <div class="form-group">
                                <label for="motif">Motif</label>
                                <textarea id="motif" name="motif" rows="3"></textarea>
                            </div>

                            <button type="submit" class="btn-submit">Envoyer la demande</button>
                            <p id="form-message"></p>
                        </form>
                    </div>

                    <div class="history-container">
                        <h2>Historique des demandes</h2>
                        <table id="leave-history">
                            <thead>
                                <tr>
                                    <th>Type</th>
                                    <th>Date début</th>
                                    <th>Date fin</th>
                                    <th>Durée</th>
                                    <th>Statut</th>
                                    <th>Justificatif</th>
                                </tr>
                            </thead>
                            <tbody>
                                <!-- Rempli dynamiquement -->
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Documents Section -->
            <div id="documents" class="content-section">
                <div class="upload-container">
                    <h2>Ajouter un document</h2>
                    <form id="document-upload-form" enctype="multipart/form-data">
                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                        
                        <div class="form-group">
                            <label for="doc-type">Type de document</label>
                            <select id="doc-type" name="type" required>
                                <option value="">-- Sélectionnez --</option>
                                <option value="cv">CV</option>
                                <option value="diplome">Diplôme</option>
                                <option value="autre">Autre</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="document-file">Fichier</label>
                            <input type="file" id="document-file" name="document" required>
                            <div id="document-file-name"></div>
                        </div>

                        <button type="submit" class="btn-submit">Uploader</button>
                        <p id="upload-message"></p>
                    </form>
                </div>

                <div class="documents-list">
                    <h2>Mes documents enregistrés</h2>
                    <table id="documents-table">
                        <thead>
                            <tr>
                                <th>Type</th>
                                <th>Nom</th>
                                <th>Taille</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <!-- Rempli dynamiquement -->
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Section Messagerie -->
            <div id="messenger" class="content-section">
                <div class="head-title">
                    <div class="left">
                        <h1>Messagerie</h1>
                    </div>
                    <a href="#" class="btn-add" onclick="openNewMessageModal()">
                        <i class='bx bx-plus'></i>
                        <span class="text">Nouveau message</span>
                    </a>
                </div>

                <div class="messenger-container">
                    <div class="message-tabs">
                        <button class="active" data-tab="inbox">Boîte de réception</button>
                        <button data-tab="sent">Messages envoyés</button>
                    </div>
                    
                    <div class="message-list-container">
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
                    </div>
                    <a href="#" class="btn-add" onclick="openAddEventModal()">
                        <i class='bx bx-plus'></i>
                        <span class="text">Ajouter un événement</span>
                    </a>
                </div>
                <div id="calendar"></div>
            </div>

            <!-- Paramètres Section -->
            <div id="parametres" class="content-section">
                <div class="settings-container">
                    <div class="settings-card">
                        <h3><i class='bx bxs-envelope'></i> Modifier l'email</h3>
                        <form id="email-form">
                            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                            
                            <div class="form-group">
                                <label for="new-email">Nouvel email</label>
                                <input type="email" id="new-email" name="email" required>
                            </div>
                            <div class="form-group">
                                <label for="confirm-email">Confirmer l'email</label>
                                <input type="email" id="confirm-email" required>
                            </div>
                            <div class="form-group">
                                <label for="current-password-email">Mot de passe actuel</label>
                                <input type="password" id="current-password-email" required>
                            </div>
                            <button type="submit" class="btn-submit">Mettre à jour</button>
                            <p id="email-message"></p>
                        </form>
                    </div>

                    <div class="settings-card">
                        <h3><i class='bx bxs-lock-alt'></i> Modifier le mot de passe</h3>
                        <form id="password-form">
                            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                            
                            <div class="form-group">
                                <label for="current-password">Mot de passe actuel</label>
                                <input type="password" id="current-password" required>
                            </div>
                            <div class="form-group">
                                <label for="new-password">Nouveau mot de passe</label>
                                <input type="password" id="new-password" minlength="8" required>
                            </div>
                            <div class="form-group">
                                <label for="confirm-password">Confirmer le mot de passe</label>
                                <input type="password" id="confirm-password" required>
                            </div>
                            <button type="submit" class="btn-submit">Changer le mot de passe</button>
                            <p id="password-message"></p>
                        </form>
                    </div>

                    <div class="settings-card">
                        <h3><i class='bx bxs-phone'></i> Modifier votre numéro de téléphone</h3> 
                        <form id="phone-form">
                            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">

                            <div class="form-group">
                                <label for="new-telephone">Nouveau téléphone</label>
                                <input type="text" id="new-telephone" name="telephone" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="password-phone">Mot de passe actuel</label>
                                <input type="password" id="password-phone" name="password" required>
                            </div>
                            <button type="submit" class="btn-submit">Mettre à jour</button>
                            <p id="phone-message"></p>
                        </form>
                    </div>

                    <div class="settings-card">
                        <h3><i class='bx bxs-map'></i> Modifier votre adresse</h3> 
                        <form id="address-form">
                            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">

                            <div class="form-group">
                                <label for="new-adresse">Nouvelle adresse</label>
                                <textarea id="new-adresse" name="adresse" rows="3" required></textarea>
                            </div>
                            <div class="form-group">
                                <label for="password-address">Mot de passe actuel</label>
                                <input type="password" id="password-address" name="password" required>
                            </div>
                            <button type="submit" class="btn-submit">Mettre à jour</button>
                            <p id="address-message"></p>
                        </form>
                    </div>
                </div>
            </div>
        </main>
    </section>

    <!-- Modals -->
    <!-- Modal Nouveau Message -->
    <div id="newMessageModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('newMessageModal')">&times;</span>
            <h2>Nouveau message</h2>
            <form id="newMessageForm">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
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
                    <button type="submit" class="btn-submit">Envoyer</button>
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
            <div class="message-actions">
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
                <input type="hidden" id="event-csrf" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">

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

    <!-- Profile Modal -->
    <div id="profileModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('profileModal')">&times;</span>
            <div class="profile-header">
                <div class="profile-photo">
                    <img id="profile-modal-photo" src="uploads/photos/<?= $_SESSION['user_id'] ?? 'default.png' ?>" alt="Profile">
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
  <button class="btn-profile-action" onclick="goToParametres()">
    <i class='bx bxs-cog'></i> Paramètres
</button>


                <a href="login.php" class="btn-profile-action">
                    <i class='bx bx-power-off'></i> Déconnexion
                </a>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/locales/fr.min.js"></script>
    <script src="employee.js"></script>
</body>
</html>