document.addEventListener('DOMContentLoaded', function() {
    initApp();
});

function initApp() {
    setupSidebar();
    setupDarkMode();
    setupNavigation();
    setupMessenger();
    setupCalendar();
    loadProfileData();
    setupLeaveRequestForm();
    setupEditContactModalTrigger();
    loadLeaveHistory();
    setupDocumentUpload();
    loadDocuments();
    setupSettingsForms();
    setupProfileModal();
    setupNotifications();
    setupFileUploadDisplays();
}

/* ========== SIDEBAR & NAVIGATION ========== */
function setupSidebar() {
    const menuBar = document.querySelector('#content nav .bx.bx-menu');
    const sidebar = document.getElementById('sidebar');
    const brandText = document.querySelector('.brand .text');

    menuBar.addEventListener('click', () => {
        sidebar.classList.toggle('hide');
        sidebar.style.transition = 'width 0.3s ease';
        
        if (sidebar.classList.contains('hide')) {
            brandText.style.display = 'none';
        } else {
            brandText.style.display = 'inline';
        }
    });
}

function setupDarkMode() {
    const switchMode = document.getElementById('switch-mode');
    
    if (localStorage.getItem('darkMode') === 'enabled') {
        document.body.classList.add('dark');
        switchMode.checked = true;
    }

    switchMode.addEventListener('change', function() {
        if (this.checked) {
            document.body.classList.add('dark');
            localStorage.setItem('darkMode', 'enabled');
        } else {
            document.body.classList.remove('dark');
            localStorage.setItem('darkMode', 'disabled');
        }
    });
}

function setupNavigation() {
    const menuItems = document.querySelectorAll('.side-menu li[data-target]');
    const sections = document.querySelectorAll('.content-section');

    menuItems.forEach(item => {
        item.addEventListener('click', () => {
            menuItems.forEach(i => i.classList.remove('active'));
            sections.forEach(s => s.classList.remove('active'));
            
            item.classList.add('active');
            const target = item.getAttribute('data-target');
            document.getElementById(target).classList.add('active');
        });
    });

    if (menuItems.length > 0 && sections.length > 0) {
        menuItems[0].classList.add('active');
        sections[0].classList.add('active');
    }
}

/* ========== PROFILE SECTION ========== */
async function loadProfileData() {
    try {
        const response = await fetch('api/profil_employe.php');
        if (!response.ok) throw new Error('Erreur réseau');
        
        const data = await response.json();
        
        document.getElementById('nom-complet').textContent = `${data.prenom} ${data.nom}`;
        document.getElementById('email-profil').textContent = data.email || 'Non renseigné';
        document.getElementById('telephone-profil').textContent = data.telephone || 'Non renseigné';
        document.getElementById('cin-profil').textContent = data.cin || 'Non renseigné';
        document.getElementById('naissance-profil').textContent = data.date_naissance ? formatDate(data.date_naissance) : 'Non renseigné';
        document.getElementById('adresse-profil').textContent = data.adresse || 'Non renseignée';
        document.getElementById('matricule-profil').textContent = data.matricule || 'Non renseigné';
        document.getElementById('grade-profil').textContent = data.grade || 'Non renseigné';
        document.getElementById('poste-profil').textContent = data.poste || 'Non renseigné';
        document.getElementById('service-profil').textContent = data.service || 'Non renseigné';
        document.getElementById('embauche-profil').textContent = data.date_embauche ? formatDate(data.date_embauche) : 'Non renseigné';
        
        if (data.photo) {
            document.getElementById('photo-profil').src = data.photo;
            document.querySelector('#profileIcon img').src = data.photo;
        }
        
        loadSoldeConges();
    } catch (error) {
        console.error('Erreur lors du chargement du profil:', error);
        showMessage('error', 'Erreur lors du chargement des données du profil', 'profil-message');
    }
}

function setupProfileModal() {
    const profileIcon = document.getElementById('profileIcon');
    if (profileIcon) {
        profileIcon.addEventListener('click', function(e) {
            e.preventDefault();
            loadProfileModalData();
        });
    }
}

async function loadProfileModalData() {
    try {
        const response = await fetch('api/profil_employe.php');
        if (!response.ok) throw new Error('Erreur réseau');
        
        const data = await response.json();
        
        document.getElementById('profile-modal-photo').src = data.photo || 'uploads/photos/default.png';
        document.getElementById('profile-modal-name').textContent = `${data.prenom} ${data.nom}`;
        document.getElementById('profile-modal-role').textContent = data.poste || 'Employé';
        document.getElementById('profile-modal-email').textContent = data.email;
        document.getElementById('profile-modal-joined').textContent = data.date_embauche ? formatDate(data.date_embauche) : '-';
        document.getElementById('profile-modal-lastlogin').textContent = data.last_login ? formatDateTime(data.last_login) : '-';
        
        openModal('profileModal');
    } catch (error) {
        console.error('Erreur lors du chargement du profil modal:', error);
        showMessage('error', 'Erreur lors du chargement des données du profil');
    }
}

async function loadSoldeConges() {
    try {
        const response = await fetch('api/solde_employe.php');
        if (!response.ok) throw new Error('Erreur réseau');
        
        const data = await response.json();
        document.getElementById('solde-annuel').textContent = `${data.solde_annuel} jours`;
        document.getElementById('solde-maladie').textContent = `${data.solde_maladie} jours`;
        document.getElementById('solde-maternite').textContent = `${data.solde_maternite} jours`;
        
        document.getElementById('solde-annuel-card').textContent = `${data.solde_annuel} jours`;
        document.getElementById('solde-maladie-card').textContent = `${data.solde_maladie} jours`;
        document.getElementById('solde-maternite-card').textContent = `${data.solde_maternite} jours`;
    } catch (error) {
        console.error('Erreur lors du chargement du solde:', error);
    }
}

/* ========== LEAVE REQUEST SECTION ========== */
function setupLeaveRequestForm() {
    const form = document.getElementById('leave-request-form');
    if (!form) return;

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        
        const startDate = new Date(form.date_debut.value);
        const endDate = new Date(form.date_fin.value);
        
        if (startDate > endDate) {
            showMessage('error', 'La date de fin doit être après la date de début', 'form-message');
            return;
        }
        
        const leaveType = form.type.value;
        if (leaveType === 'maladie' || leaveType === 'maternite') {
            const fileInput = form.justificatif;
            if (fileInput.files.length === 0) {
                showMessage('error', 'Un justificatif est requis pour ce type de congé', 'form-message');
                return;
            }
        }
        
        const formData = new FormData(form);
        
        try {
            const response = await fetch('api/demande_employe.php', {
                method: 'POST',
                body: formData
            });
            
            const result = await response.json();
            
            if (response.ok) {
                showMessage('success', 'Demande de congé envoyée avec succès', 'form-message');
                form.reset();
                document.getElementById('file-name-display').textContent = '';
                loadLeaveHistory();
                loadSoldeConges();
            } else {
                showMessage('error', result.message || 'Erreur lors de l\'envoi de la demande', 'form-message');
            }
        } catch (error) {
            console.error('Erreur:', error);
            showMessage('error', 'Erreur de connexion au serveur', 'form-message');
        }
    });
}

async function loadLeaveHistory() {
    try {
        const response = await fetch('api/historique_employe.php');
        if (!response.ok) throw new Error('Erreur réseau');
        
        const leaves = await response.json();
        const tbody = document.querySelector('#leave-history tbody');
        tbody.innerHTML = '';
        
        if (leaves.length === 0) {
            tbody.innerHTML = '<tr><td colspan="6">Aucune demande trouvée</td></tr>';
            return;
        }
        
        leaves.forEach(leave => {
            const row = document.createElement('tr');
            row.innerHTML = `
                <td>${formatLeaveType(leave.type)}</td>
                <td>${formatDate(leave.date_debut)}</td>
                <td>${formatDate(leave.date_fin)}</td>
                <td>${calculateDays(leave.date_debut, leave.date_fin)} jours</td>
                <td class="status-${leave.statut.replace(' ', '-')}">${formatStatus(leave.statut)}</td>
                <td>${leave.justificatif ? '<a href="uploads/justificatifs/' + leave.justificatif + '" target="_blank">Voir</a>' : 'Aucun'}</td>
            `;
            tbody.appendChild(row);
        });
    } catch (error) {
        console.error('Erreur lors du chargement de l\'historique:', error);
        showMessage('error', 'Erreur lors du chargement de l\'historique', 'history-message');
    }
}

function formatLeaveType(type) {
    const types = {
        'annuel': 'Annuel',
        'maladie': 'Maladie',
        'exceptionnel': 'Exceptionnel',
        'maternite': 'Maternité',
        'sans-solde': 'Sans solde'
    };
    return types[type] || type;
}

function formatStatus(status) {
    const statusMap = {
        'en attente': 'En attente',
        'approuvé': 'Approuvé',
        'refusé': 'Refusé'
    };
    return statusMap[status] || status;
}

function calculateDays(startDate, endDate) {
    const start = new Date(startDate);
    const end = new Date(endDate);
    const diffTime = Math.abs(end - start);
    return Math.ceil(diffTime / (1000 * 60 * 60 * 24)) + 1;
}

/* ========== DOCUMENTS SECTION ========== */
function setupDocumentUpload() {
    const form = document.getElementById('document-upload-form');
    if (!form) return;

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        
        const fileInput = form.querySelector('input[type="file"]');
        if (fileInput.files.length === 0) {
            showMessage('error', 'Veuillez sélectionner un fichier', 'upload-message');
            return;
        }
        
        if (fileInput.files[0].size > 5 * 1024 * 1024) {
            showMessage('error', 'Le fichier ne doit pas dépasser 5MB', 'upload-message');
            return;
        }
        
        const formData = new FormData(form);
        
        try {
            const response = await fetch('api/documents_employe.php', {
                method: 'POST',
                body: formData
            });
            
            const result = await response.json();
            
            if (response.ok) {
                showMessage('success', 'Document uploadé avec succès', 'upload-message');
                form.reset();
                document.getElementById('document-file-name').textContent = '';
                loadDocuments();
            } else {
                showMessage('error', result.message || 'Erreur lors de l\'upload', 'upload-message');
            }
        } catch (error) {
            console.error('Erreur:', error);
            showMessage('error', 'Erreur de connexion au serveur', 'upload-message');
        }
    });
}

async function loadDocuments() {
    try {
        const response = await fetch('api/documents_employe.php');
        if (!response.ok) throw new Error('Erreur réseau');
        
        const documents = await response.json();
        const tbody = document.querySelector('#documents-table tbody');
        tbody.innerHTML = '';
        
        if (documents.length === 0) {
            tbody.innerHTML = '<tr><td colspan="5">Aucun document trouvé</td></tr>';
            return;
        }
        
        documents.forEach(doc => {
            const row = document.createElement('tr');
            row.innerHTML = `
                <td>${formatDocumentType(doc.type)}</td>
                <td>${doc.nom}</td>
                <td>${formatFileSize(doc.taille)}</td>
                <td>${formatDate(doc.created_at)}</td>
                <td>
                    <a href="uploads/${doc.chemin}" class="btn-download" download="${doc.nom}">
                        <i class='bx bx-download'></i>
                    </a>
                    <button class="btn-delete" onclick="deleteDocument(${doc.id})">
                        <i class='bx bx-trash'></i>
                    </button>
                </td>
            `;
            tbody.appendChild(row);
        });
    } catch (error) {
        console.error('Erreur lors du chargement des documents:', error);
        showMessage('error', 'Erreur lors du chargement des documents', 'documents-message');
    }
}

function formatDocumentType(type) {
    const types = {
        'contrat': 'Contrat',
        'cv': 'CV',
        'diplome': 'Diplôme',
        'autre': 'Autre'
    };
    return types[type] || type;
}

function formatFileSize(bytes) {
    if (!bytes) return '0 Bytes';
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
}

async function deleteDocument(docId) {
    if (!confirm('Voulez-vous vraiment supprimer ce document ?')) return;
    
    try {
        const response = await fetch(`api/documents_employe.php?id=${docId}`, {
            method: 'DELETE'
        });
        
        const result = await response.json();
        
        if (response.ok) {
            showMessage('success', result.message || 'Document supprimé avec succès', 'documents-message');
            loadDocuments();
        } else {
            showMessage('error', result.message || 'Erreur lors de la suppression', 'documents-message');
        }
    } catch (error) {
        console.error('Erreur:', error);
        showMessage('error', 'Erreur de connexion au serveur', 'documents-message');
    }
}

/* ========== SETTINGS SECTION ========== */
function setupSettingsForms() {
    setupEmailForm();
    setupPasswordForm();
     setupPhoneForm();
    setupAddressForm();
}

function setupEmailForm() {
    const form = document.getElementById('email-form');
    if (!form) return;

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        
        const email = form.email.value;
        const confirmEmail = document.getElementById('confirm-email').value;
        const password = document.getElementById('current-password-email').value;
        
        if (email !== confirmEmail) {
            showMessage('error', 'Les emails ne correspondent pas', 'email-message');
            return;
        }
        
        try {
            const response = await fetch('api/settings_employe.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    action: 'update_email',
                    email: email,
                    password: password,
                    csrf_token: document.querySelector('input[name="csrf_token"]').value
                })
            });
            
            const result = await response.json();
            
            if (response.ok) {
                showMessage('success', result.message || 'Email mis à jour avec succès', 'email-message');
                form.reset();
                loadProfileData();
            } else {
                showMessage('error', result.message || 'Erreur lors de la mise à jour', 'email-message');
            }
        } catch (error) {
            console.error('Erreur:', error);
            showMessage('error', 'Erreur de connexion au serveur', 'email-message');
        }
    });
}

function setupPasswordForm() {
    const form = document.getElementById('password-form');
    if (!form) return;

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        
        const currentPassword = document.getElementById('current-password').value;
        const newPassword = document.getElementById('new-password').value;
        const confirmPassword = document.getElementById('confirm-password').value;
        
        if (newPassword !== confirmPassword) {
            showMessage('error', 'Les mots de passe ne correspondent pas', 'password-message');
            return;
        }
        
        if (newPassword.length < 8) {
            showMessage('error', 'Le mot de passe doit contenir au moins 8 caractères', 'password-message');
            return;
        }
        
        try {
            const response = await fetch('api/settings_employe.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    action: 'update_password',
                    current_password: currentPassword,
                    new_password: newPassword,
                    csrf_token: document.querySelector('input[name="csrf_token"]').value
                })
            });
            
            const result = await response.json();
            
            if (response.ok) {
                showMessage('success', result.message || 'Mot de passe mis à jour avec succès', 'password-message');
                form.reset();
            } else {
                showMessage('error', result.message || 'Erreur lors de la mise à jour', 'password-message');
            }
        } catch (error) {
            console.error('Erreur:', error);
            showMessage('error', 'Erreur de connexion au serveur', 'password-message');
        }
    });
}

/* ========== NOTIFICATIONS ========== */
function setupNotifications() {
    const notificationIcon = document.getElementById('notificationIcon');
    const notificationMenu = document.getElementById('notificationMenu');
    
    if (!notificationIcon || !notificationMenu) return;
    
    notificationIcon.addEventListener('click', (e) => {
        e.preventDefault();
        e.stopPropagation();
        notificationMenu.style.display = notificationMenu.style.display === 'block' ? 'none' : 'block';
        loadNotifications();
    });
    
    document.addEventListener('click', (e) => {
        if (!notificationMenu.contains(e.target)) {
            notificationMenu.style.display = 'none';
        }
    });
}

async function loadNotifications() {
    try {
        const response = await fetch('api/notifications_employe.php');
        if (!response.ok) throw new Error('Erreur réseau');
        
        const notifications = await response.json();
        const notificationList = document.getElementById('notificationList');
        const notificationCount = document.getElementById('notificationCount');
        
        notificationList.innerHTML = '';
        notificationCount.textContent = notifications.length;
        
        if (notifications.length === 0) {
            notificationList.innerHTML = '<li>Aucune notification</li>';
            return;
        }
        
        notifications.forEach(notif => {
            const li = document.createElement('li');
            li.innerHTML = `
                <div class="notification-item ${notif.is_read ? '' : 'unread'}">
                    <p>${notif.message}</p>
                    <small>${formatDate(notif.created_at)}</small>
                </div>
            `;
            li.addEventListener('click', () => markAsRead(notif.id));
            notificationList.appendChild(li);
        });
    } catch (error) {
        console.error('Erreur lors du chargement des notifications:', error);
    }
}

async function markAsRead(notificationId) {
    try {
        await fetch(`api/notifications_employe.php?id=${notificationId}`, {
            method: 'PUT'
        });
        loadNotifications();
    } catch (error) {
        console.error('Erreur:', error);
    }
}

/* ========== FILE UPLOAD DISPLAYS ========== */
function setupFileUploadDisplays() {
    const leaveFileInput = document.getElementById('justificatif');
    const leaveFileNameDisplay = document.getElementById('file-name-display');
    
    if (leaveFileInput && leaveFileNameDisplay) {
        leaveFileInput.addEventListener('change', () => {
            if (leaveFileInput.files.length > 0) {
                leaveFileNameDisplay.textContent = `Fichier sélectionné: ${leaveFileInput.files[0].name}`;
            } else {
                leaveFileNameDisplay.textContent = '';
            }
        });
    }
    
    const docFileInput = document.getElementById('document-file');
    const docFileNameDisplay = document.getElementById('document-file-name');
    
    if (docFileInput && docFileNameDisplay) {
        docFileInput.addEventListener('change', () => {
            if (docFileInput.files.length > 0) {
                docFileNameDisplay.textContent = `Fichier sélectionné: ${docFileInput.files[0].name}`;
            } else {
                docFileNameDisplay.textContent = '';
            }
        });
    }
}

/* ========== MESSENGER SECTION ========== */
function setupMessenger() {
    const tabs = document.querySelectorAll('.message-tabs button');
    const inboxContainer = document.getElementById('inbox-messages');
    const sentContainer = document.getElementById('sent-messages');

    tabs.forEach(tab => {
        tab.addEventListener('click', function() {
            tabs.forEach(t => t.classList.remove('active'));
            tab.classList.add('active');

            inboxContainer.style.display = tab.dataset.tab === 'inbox' ? 'block' : 'none';
            sentContainer.style.display = tab.dataset.tab === 'sent' ? 'block' : 'none';

            if (tab.dataset.tab === 'inbox') {
                fetchInboxMessages();
            } else {
                fetchSentMessages();
            }
        });
    });

    fetchInboxMessages();

    const form = document.getElementById('newMessageForm');
    if (form) {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            sendMessage();
        });
    }
}

function openNewMessageModal() {
    document.getElementById('newMessageForm').reset();
    openModal('newMessageModal');
}

async function sendMessage() {
    const form = document.getElementById('newMessageForm');
    const data = new FormData(form);

    try {
        const res = await fetch('api/messages.php', {
            method: 'POST',
            body: data
        });

        const result = await res.json();

        if (res.ok && result.success) {
            showMessage('success', 'Message envoyé avec succès', 'new-message-message');
            form.reset();
            closeModal('newMessageModal');
            fetchSentMessages();
        } else {
            showMessage('error', result.message || 'Erreur lors de l\'envoi', 'new-message-message');
        }
    } catch (e) {
        showMessage('error', 'Erreur réseau', 'new-message-message');
    }
}

async function fetchInboxMessages() {
    try {
        const res = await fetch('api/messages.php?type=inbox');
        const messages = await res.json();

        const container = document.getElementById('inbox-messages');
        container.innerHTML = '';

        if (messages.length === 0) {
            container.innerHTML = '<p>Aucun message reçu</p>';
            return;
        }

        messages.forEach(msg => {
            const div = document.createElement('div');
            div.className = `message-item ${msg.is_read ? '' : 'unread'}`;
            div.dataset.id = msg.id;
            div.innerHTML = `
                <div class="message-header">
                    <span class="sender">${msg.sender_name}</span>
                    <span class="date">${formatDateTime(msg.created_at)}</span>
                </div>
                <div class="message-subject">${msg.subject}</div>
                <div class="message-preview">${msg.content.substring(0, 100)}...</div>
            `;
            div.addEventListener('click', () => showMessageDetails(msg.id, 'inbox'));
            container.appendChild(div);
        });
    } catch (e) {
        console.error('Erreur:', e);
    }
}

async function fetchSentMessages() {
    try {
        const res = await fetch('api/messages.php?type=sent');
        const messages = await res.json();

        const container = document.getElementById('sent-messages');
        container.innerHTML = '';

        if (messages.length === 0) {
            container.innerHTML = '<p>Aucun message envoyé</p>';
            return;
        }

        messages.forEach(msg => {
            const div = document.createElement('div');
            div.className = 'message-item';
            div.dataset.id = msg.id;
            div.innerHTML = `
                <div class="message-header">
                    <span class="receiver">${msg.receiver_name}</span>
                    <span class="date">${formatDateTime(msg.created_at)}</span>
                </div>
                <div class="message-subject">${msg.subject}</div>
                <div class="message-preview">${msg.content.substring(0, 100)}...</div>
            `;
            div.addEventListener('click', () => showMessageDetails(msg.id, 'sent'));
            container.appendChild(div);
        });
    } catch (e) {
        console.error('Erreur:', e);
    }
}

async function showMessageDetails(id, type) {
    try {
        const res = await fetch(`api/messages.php?id=${id}`);
        const msg = await res.json();

        document.getElementById('message-detail-subject').textContent = msg.subject;
        document.getElementById('message-detail-from').textContent = msg.sender_name;
        document.getElementById('message-detail-to').textContent = msg.receiver_name;
        document.getElementById('message-detail-date').textContent = formatDateTime(msg.created_at);
        document.getElementById('message-detail-content').textContent = msg.content;
        document.getElementById('message-detail-id').value = msg.id;

        if (type === 'inbox' && !msg.is_read) {
            await fetch(`api/messages.php?id=${msg.id}`, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({ is_read: true })
            });
        }

        openModal('messageDetailModal');
    } catch (e) {
        console.error('Erreur:', e);
    }
}

function replyToMessage() {
    const email = document.getElementById('message-detail-from').textContent;
    document.getElementById('receiver-email').value = email;
    closeModal('messageDetailModal');
    openModal('newMessageModal');
}

function deleteMessage() {
    const id = document.getElementById('message-detail-id').value;
    document.querySelectorAll(`[data-id="${id}"]`).forEach(el => el.remove());
    closeModal('messageDetailModal');
    showMessage('success', 'Message supprimé de l\'interface', 'messenger-message');
}
/* ========== CALENDAR SECTION ========== */
function setupCalendar() {
    const calendarEl = document.getElementById('calendar');
    if (!calendarEl) return;

    const calendar = new FullCalendar.Calendar(calendarEl, {
        locale: 'fr',
        initialView: 'dayGridMonth',
        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: 'dayGridMonth,listMonth'
        },
        height: 'auto',
        navLinks: true,
        editable: true,
        dayMaxEvents: true,
        events: {
            url: 'api/calendar_employe.php',
            method: 'GET',
            failure: function() {
                showMessage('error', 'Erreur de chargement des événements', 'calendar-message');
            }
        },
        eventClick: function(info) {
            showEventDetails(info.event);
        },
        dateClick: function(info) {
            openAddEventModal(info.dateStr);
        },
        eventDidMount: function(info) {
    if (info.event.extendedProps.is_holiday) {
        info.el.style.backgroundColor = '#4CAF50';
        info.el.style.borderColor = '#4CAF50';
    } else {
        info.el.style.backgroundColor = '#2196F3'; // 🔵 Bleu pour les notes
        info.el.style.borderColor = '#2196F3';
    }
}

    });

    calendar.render();
    window.calendar = calendar;

    const eventForm = document.getElementById('eventForm');
    if (eventForm) {
        eventForm.addEventListener('submit', function(e) {
            e.preventDefault();
            saveEvent();
        });
    }
}

function openAddEventModal(date = null) {
    const form = document.getElementById('eventForm');
    form.reset();
    
    if (date) {
        document.getElementById('event-date').value = date;
        document.getElementById('event-end-date').value = date;
    }
    
    const oldIdInput = document.getElementById('event-id');
    if (oldIdInput) {
        oldIdInput.remove();
    }
    
    openModal('addEventModal');
}

async function saveEvent() {
    const form = document.getElementById('eventForm');
    const formData = new FormData();

    // Ajout des champs au formData
    formData.append('title', form.title.value);
    formData.append('description', form.description.value);
    formData.append('start_date', form.start_date.value);
    formData.append('end_date', form.end_date.value);
    formData.append('csrf_token', form.querySelector('input[name="csrf_token"]').value); // ✅ CSRF

    // 🔍 Log avant l'envoi pour debug
    console.log({
        title: form.title.value,
        description: form.description.value,
        start_date: form.start_date.value,
        end_date: form.end_date.value,
        csrf_token: form.querySelector('input[name="csrf_token"]').value
    });

    try {
        const res = await fetch('api/calendar_employe.php', {
            method: 'POST',
            body: formData
        });

        const result = await res.json();

        if (res.ok && result.success) {
            showMessage('success', 'Événement ajouté avec succès', 'calendar-message');
            closeModal('addEventModal');
            form.reset();
            window.calendar.refetchEvents();
        } else {
            showMessage('error', result.error || 'Erreur lors de l\'ajout', 'calendar-message');
        }
    } catch (e) {
        console.error('Erreur:', e);
        showMessage('error', 'Erreur réseau', 'calendar-message');
    }
}


function showEventDetails(event) {
    document.getElementById('event-detail-title').textContent = event.title;
    document.getElementById('event-detail-description').textContent = 
        event.extendedProps.description || 'Aucune description';
    document.getElementById('event-detail-start').textContent = 
        event.start ? formatDateTime(event.start) : '-';
    document.getElementById('event-detail-end').textContent = 
        event.end ? formatDateTime(event.end) : '-';
    document.getElementById('event-detail-type').textContent = 
        event.extendedProps.is_holiday ? 'Jour férié' : 'Événement';
    
    document.getElementById('edit-event-btn').onclick = () => {
    console.log("Modification demandée pour :", event);
    editEvent(event);
};
;
    document.getElementById('delete-event-btn').onclick = () => deleteEvent(event.id);
    
    openModal('eventDetailModal');
}

function editEvent(event) {
    const form = document.getElementById('eventForm');
    form.reset();

    document.getElementById('event-title').value = event.title;
    document.getElementById('event-description').value = event.extendedProps.description || '';

    const formatForInput = (date) => {
        if (!date) return '';
        const d = new Date(date);
        return d.toISOString().slice(0, 16);
    };

    document.getElementById('event-date').value = formatForInput(event.start);
    document.getElementById('event-end-date').value = formatForInput(event.end);

    let idInput = document.getElementById('event-id');
    if (!idInput) {
        idInput = document.createElement('input');
        idInput.type = 'hidden';
        idInput.id = 'event-id';
        idInput.name = 'id';
        form.appendChild(idInput);
    }
    idInput.value = event.id;

    closeModal('eventDetailModal'); // fermer l'ancienne modale
    openModal('addEventModal');     // ouvrir celle de modification
}


async function deleteEvent(eventId) {
    if (!confirm('Supprimer cet événement ?')) return;
    
    try {
        const res = await fetch(`api/calendar_employe.php?id=${eventId}`, {
            method: 'DELETE'
        });
        
        const result = await res.json();

        if (res.ok && result.success) {
            showMessage('success', 'Événement supprimé', 'calendar-message');
            window.calendar.refetchEvents();
            closeModal('eventDetailModal');
        } else {
            showMessage('error', result.message || 'Erreur lors de la suppression', 'calendar-message');
        }
    } catch (e) {
        console.error('Erreur:', e);
        showMessage('error', 'Erreur réseau', 'calendar-message');
    }
}

/* ========== UTILITY FUNCTIONS ========== */
function formatDate(dateString) {
    if (!dateString) return 'N/A';
    const date = new Date(dateString);
    return date.toLocaleDateString('fr-FR', {
        year: 'numeric',
        month: 'long',
        day: 'numeric'
    });
}

function formatDateTime(dateString) {
    if (!dateString) return 'N/A';
    const date = new Date(dateString);
    return date.toLocaleString('fr-FR', {
        year: 'numeric',
        month: 'long',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
}

function showMessage(type, text, containerId) {
    const container = document.getElementById(containerId);
    if (!container) return;
    
    container.textContent = text;
    container.className = 'message';
    container.classList.add(type);
    
    setTimeout(() => {
        container.textContent = '';
        container.className = 'message';
    }, 5000);
}

function openModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.style.display = 'flex';
    }
}

function closeModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.style.display = 'none';
    }
}

function setupEditContactModalTrigger() {
    const trigger = document.getElementById('edit-contact-trigger');
    if (trigger) {
        trigger.addEventListener('click', () => {
            openModal('editContactModal');
        });
    }
}
function setupPhoneForm() {
    const form = document.getElementById('phone-form');
    if (!form) return;

    form.addEventListener('submit', function (e) {
        e.preventDefault();

        const telephone = document.getElementById("new-telephone").value.trim();
        const password = document.getElementById("password-phone").value;
        const csrf_token = form.querySelector('input[name="csrf_token"]').value;

        if (!telephone || !password || !csrf_token) {
            showMessage('error', 'Tous les champs sont requis', 'phone-message');
            return;
        }

        fetch("api/settings_employe.php", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({
                action: "update_telephone",
                telephone,
                password,
                csrf_token
            })
        })
        .then(res => res.json())
        .then(data => {
            const msg = document.getElementById("phone-message");
            if (data.success) {
                msg.className = "message success";
                msg.textContent = data.message;
                form.reset();
                loadProfileData(); // recharge le profil
            } else {
                msg.className = "message error";
                msg.textContent = data.error || "Une erreur s’est produite.";
            }
        })
        .catch(err => {
            console.error(err);
            const msg = document.getElementById("phone-message");
            msg.className = "message error";
            msg.textContent = "Erreur réseau.";
        });
    });
}


function setupAddressForm() {
    const form = document.getElementById('address-form');
    if (!form) return;

    form.addEventListener('submit', function (e) {
        e.preventDefault();

        const adresse = document.getElementById("new-adresse").value.trim();
        const password = document.getElementById("password-address").value;
        const csrf_token = form.querySelector('input[name="csrf_token"]').value;

        if (!adresse || !password || !csrf_token) {
            showMessage('error', 'Tous les champs sont requis', 'address-message');
            return;
        }

        fetch("api/settings_employe.php", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({
                action: "update_adresse",
                adresse,
                password,
                csrf_token
            })
        })
        .then(res => res.json())
        .then(data => {
            const msg = document.getElementById("address-message");
            if (data.success) {
                msg.className = "message success";
                msg.textContent = data.message;
                form.reset();
                loadProfileData();
            } else {
                msg.className = "message error";
                msg.textContent = data.error || "Une erreur s’est produite.";
            }
        })
        .catch(err => {
            console.error(err);
            const msg = document.getElementById("address-message");
            msg.className = "message error";
            msg.textContent = "Erreur réseau.";
        });
    });
}

function goToParametres() {
    // Ferme la modale
    closeModal('profileModal');

    // Active l'élément sidebar "Paramètres"
    const targetMenu = document.querySelector('.side-menu li[data-target="parametres"]');
    const allMenus = document.querySelectorAll('.side-menu li[data-target]');
    const allSections = document.querySelectorAll('.content-section');

    allMenus.forEach(item => item.classList.remove('active'));
    allSections.forEach(sec => sec.classList.remove('active'));

    if (targetMenu) {
        targetMenu.classList.add('active');
    }

    const paramSection = document.getElementById('parametres');
    if (paramSection) {
        paramSection.classList.add('active');
    }
}



// Exposer les fonctions nécessaires au scope global
window.closeModal = closeModal;
window.openModal = openModal;
window.deleteDocument = deleteDocument;
window.openNewMessageModal = openNewMessageModal;
window.replyToMessage = replyToMessage;
window.deleteMessage = deleteMessage;
window.openAddEventModal = openAddEventModal;
