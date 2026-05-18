document.addEventListener('DOMContentLoaded', function() {
    initApp();
});

function initApp() {
    setupSidebar();
    setupDarkMode();
    setupModals();
    setupForms();
    setupInteractions();
    setupMessenger();
    loadInitialData();
    setupNotifications();
    setupEmployeeSearch();
    setupLeaveSearch();
    setupDocumentSearch();
    setupDocumentFilters();
    initTasks();
    setupProfile();
    setupLeaveFilters();
    setupPagination();
    setupCalendar();
    
}

/* ========== GESTION DES TÂCHES ========== */
function initTasks() {
    const addTaskBtn = document.getElementById('add-task-btn');
    const saveTaskBtn = document.getElementById('save-task-btn');
    const taskInput = document.getElementById('task-input');
    const newTaskInput = document.getElementById('new-task-input');

    loadTasks();

    if (addTaskBtn) {
        addTaskBtn.addEventListener('click', () => {
            taskInput.style.display = 'flex';
            newTaskInput.focus();
        });
    }

    if (saveTaskBtn) {
        saveTaskBtn.addEventListener('click', (e) => {
            e.preventDefault();
            const taskText = newTaskInput.value.trim();
            if (taskText) {
                addTask(taskText);
                newTaskInput.value = '';
                taskInput.style.display = 'none';
            }
        });
    }

    if (newTaskInput) {
        newTaskInput.addEventListener('keypress', (e) => {
            if (e.key === 'Enter') {
                saveTaskBtn.click();
            }
        });
    }
}

function loadTasks() {
    const tasks = getTasksFromStorage();
    renderTasks(tasks);
}

function getTasksFromStorage() {
    const tasks = localStorage.getItem('rh_tasks');
    return tasks ? JSON.parse(tasks) : [];
}

function saveTasksToStorage(tasks) {
    localStorage.setItem('rh_tasks', JSON.stringify(tasks));
}

function addTask(text) {
    const tasks = getTasksFromStorage();
    tasks.push({
        id: Date.now(),
        text: text,
        completed: false,
        createdAt: new Date().toISOString()
    });
    saveTasksToStorage(tasks);
    renderTasks(tasks);
}

function renderTasks(tasks) {
    const todoList = document.getElementById('todo-list');
    if (!todoList) return;

    todoList.innerHTML = '';

    if (tasks.length === 0) {
        todoList.innerHTML = '<li class="no-tasks">Aucune action à effectuer</li>';
        return;
    }

    tasks.forEach(task => {
        const li = document.createElement('li');
        li.className = task.completed ? 'completed' : '';
        li.dataset.id = task.id;

        li.innerHTML = `
            <span>${task.text}</span>
            <div>
                <i class='bx ${task.completed ? 'bx-check-circle' : 'bx-circle'}'></i>
                <i class='bx bx-trash'></i>
            </div>
        `;

        li.querySelector('.bx-trash').addEventListener('click', () => deleteTask(task.id));
        li.querySelector('.bx:not(.bx-trash)').addEventListener('click', () => toggleTask(task.id));

        todoList.appendChild(li);
    });
}

function toggleTask(id) {
    const tasks = getTasksFromStorage();
    const updatedTasks = tasks.map(task => 
        task.id === id ? {...task, completed: !task.completed} : task
    );
    saveTasksToStorage(updatedTasks);
    renderTasks(updatedTasks);
}

function deleteTask(id) {
    if (confirm('Supprimer cette tâche ?')) {
        const tasks = getTasksFromStorage();
        const updatedTasks = tasks.filter(task => task.id !== id);
        saveTasksToStorage(updatedTasks);
        renderTasks(updatedTasks);
    }
}

/* ========== FONCTIONS EXISTANTES ========== */
function setupSidebar() {
    const allSideMenu = document.querySelectorAll('#sidebar .side-menu li');
    const contentSections = document.querySelectorAll('.content-section');
    const menuBar = document.querySelector('#content nav .bx.bx-menu');
    const sidebar = document.getElementById('sidebar');

    document.getElementById('dashboard').classList.add('active');

    allSideMenu.forEach(item => {
        item.addEventListener('click', () => {
            allSideMenu.forEach(i => i.classList.remove('active'));
            item.classList.add('active');
            
            const target = item.getAttribute('data-target');
            contentSections.forEach(section => {
                section.classList.remove('active');
            });
            document.getElementById(target).classList.add('active');
        });
    });

    if (menuBar && sidebar) {
        menuBar.addEventListener('click', () => {
            sidebar.classList.toggle('hide');
        });
    }

    window.addEventListener('resize', adjustSidebar);
    adjustSidebar();
}

function adjustSidebar() {
    const sidebar = document.getElementById('sidebar');
    if (window.innerWidth <= 768) {
        sidebar.classList.add('hide');
    } else {
        sidebar.classList.remove('hide');
    }
}

function setupDarkMode() {
    const switchMode = document.getElementById('switch-mode');
    
    if (switchMode) {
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
}

function setupModals() {
    window.addEventListener('click', (event) => {
        if (event.target.classList.contains('modal')) {
            event.target.style.display = 'none';
        }
    });
}

function setupForms() {
    // 🔹 Ajout employé
    const addEmployeeForm = document.getElementById('addEmployeeForm');
    if (addEmployeeForm) {
        addEmployeeForm.addEventListener('submit', function(e) {
            e.preventDefault();
            addNewEmployee();
        });
    }

    // 🔹 Checkbox création de compte utilisateur
    const createAccountCheckbox = document.getElementById('create-user-account');
    if (createAccountCheckbox) {
        createAccountCheckbox.addEventListener('change', function() {
            document.getElementById('user-account-fields').style.display = 
                this.checked ? 'block' : 'none';
        });
    }

    // 🔹 Upload document
    const uploadDocumentForm = document.getElementById('uploadDocumentForm');
    if (uploadDocumentForm) {
        uploadDocumentForm.addEventListener('submit', function(e) {
            e.preventDefault();
            uploadDocument();
        });
    }

    // 🔹 Modifier affectation employé
    const editEmployeeForm = document.getElementById('editEmployeeForm');
    if (editEmployeeForm) {
        editEmployeeForm.addEventListener('submit', function(e) {
            e.preventDefault();
            updateEmployee();
        });
    }

    // 🔹 Formulaire de changement de mot de passe
    const passwordForm = document.getElementById('password-form');
    if (passwordForm) {
        passwordForm.addEventListener('submit', function(e) {
            e.preventDefault();
            changePassword();
        });
    }

    // 🔹 Formulaire de changement d'email
    const emailForm = document.getElementById('email-form');
    if (emailForm) {
        emailForm.addEventListener('submit', async function(e) {
            e.preventDefault();

            const newEmail = document.getElementById('new-email').value.trim();
            const confirmEmail = document.getElementById('confirm-email').value.trim();
            const password = document.getElementById('password-confirm').value;

            if (newEmail !== confirmEmail) {
                showError('Les emails ne correspondent pas.');
                return;
            }

            try {
                const res = await fetch('api/profile.php', {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        new_email: newEmail,
                        password: password
                    })
                });

                const result = await res.json();

                if (res.ok && result.success) {
                    showSuccess('Email mis à jour avec succès');
                    emailForm.reset();
                } else {
                    showError(result.message || 'Erreur lors de la mise à jour');
                }
            } catch (err) {
                console.error(err);
                showError('Erreur réseau');
            }
        });
    }
    const eventForm = document.getElementById('eventForm');
if (eventForm) {
    eventForm.addEventListener('submit', function(e) {
        e.preventDefault();
        saveEvent();
    });
}
}


function setupInteractions() {
    document.addEventListener('click', function(e) {
        if (e.target.closest('.btn-approve')) {
            e.preventDefault();
            const leaveId = e.target.closest('tr').getAttribute('data-id');
            approveLeaveRequest(leaveId);
        }

        if (e.target.closest('.btn-reject')) {
            e.preventDefault();
            const leaveId = e.target.closest('tr').getAttribute('data-id');
            rejectLeaveRequest(leaveId);
        }

        if (e.target.closest('.btn-edit')) {
            e.preventDefault();
            const employeeId = e.target.closest('tr').getAttribute('data-id');
            editEmployee(employeeId);
        }

        if (e.target.closest('.btn-delete')) {
            e.preventDefault();
            const employeeId = e.target.closest('tr').getAttribute('data-id');
            deleteEmployee(employeeId);
        }

        if (e.target.closest('.btn-info')) {
            e.preventDefault();
            const row = e.target.closest('tr');
            const id = row.getAttribute('data-id');

            const table = row.closest('table');
            if (table && table.id === 'employees-table') {
                showEmployeeDetails(id);
            } else if (table && table.id === 'leaves-table') {
                showLeaveDetails(id);
            }
        }

        if (e.target.closest('.btn-documents')) {
            e.preventDefault();
            const employeeId = e.target.closest('tr').getAttribute('data-id');
            viewEmployeeDocuments(employeeId);
        }

        if (e.target.closest('#profileIcon')) {
            e.preventDefault();
            loadProfileData();
        }
    });
    document.getElementById('delete-event-btn')?.addEventListener('click', deleteEvent);
}

function setupProfile() {
    const profileIcon = document.getElementById('profileIcon');
    if (profileIcon) {
        profileIcon.addEventListener('click', function(e) {
            e.preventDefault();
            openModal('profileModal');
        });
    }
}

function setupLeaveFilters() {
    const typeFilter = document.getElementById('leave-type-filter');
    const statusFilter = document.getElementById('leave-status-filter');
    const monthFilter = document.getElementById('leave-month-filter');

    if (typeFilter) {
        typeFilter.addEventListener('change', fetchFilteredLeaves);
    }

    if (statusFilter) {
        statusFilter.addEventListener('change', fetchFilteredLeaves);
    }

    if (monthFilter) {
        monthFilter.addEventListener('change', fetchFilteredLeaves);
    }
}

function setupDocumentFilters() {
    const typeFilter = document.getElementById('document-type-filter');
    if (typeFilter) {
        typeFilter.addEventListener('change', fetchFilteredDocuments);
    }
}

function setupPagination() {
    const prevPage = document.getElementById('prev-page');
    const nextPage = document.getElementById('next-page');
    const prevLeavePage = document.getElementById('prev-leave-page');
    const nextLeavePage = document.getElementById('next-leave-page');

    if (prevPage && nextPage) {
        prevPage.addEventListener('click', () => changePage('employees', -1));
        nextPage.addEventListener('click', () => changePage('employees', 1));
    }

    if (prevLeavePage && nextLeavePage) {
        prevLeavePage.addEventListener('click', () => changePage('leaves', -1));
        nextLeavePage.addEventListener('click', () => changePage('leaves', 1));
    }
}

let currentEmployeesPage = 1;
let currentLeavesPage = 1;

function changePage(type, direction) {
    if (type === 'employees') {
        currentEmployeesPage += direction;
        if (currentEmployeesPage < 1) currentEmployeesPage = 1;
        document.getElementById('page-info').textContent = `Page ${currentEmployeesPage}`;
        fetchEmployees(currentEmployeesPage);
    } else if (type === 'leaves') {
        currentLeavesPage += direction;
        if (currentLeavesPage < 1) currentLeavesPage = 1;
        document.getElementById('leave-page-info').textContent = `Page ${currentLeavesPage}`;
        fetchFilteredLeaves();
    }
}

function loadInitialData() {
    fetchEmployees();
    fetchPendingLeaves();
    fetchRecentDocuments();
    fetchDashboardStats();
    fetchSelectOptions('grades', 'emp-grade');
    fetchSelectOptions('postes', 'emp-poste');
    fetchSelectOptions('services', 'emp-service');
     fetchSelectOptions('services', 'service-filter');
}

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
        const response = await fetch('api/notifications.php');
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
        console.error('Erreur chargement notifications:', error);
    }
}

async function markAsRead(notificationId) {
    try {
        await fetch(`api/notifications.php?id=${notificationId}`, {
            method: 'PUT'
        });
        loadNotifications();
    } catch (error) {
        console.error('Erreur:', error);
    }
}


function updateNotificationCount(count) {
    const notificationCount = document.querySelector('.notification .num');
    if (notificationCount) {
        notificationCount.textContent = count;
        notificationCount.style.display = count > 0 ? 'flex' : 'none';
    }
}

function setupEmployeeSearch() {
    const searchInput = document.getElementById('employee-search');
    const serviceFilter = document.getElementById('service-filter');

    // 🔍 Recherche par nom/prénom dans le tableau affiché
    if (searchInput) {
        searchInput.addEventListener('input', function () {
            const term = this.value.trim().toLowerCase();
            const rows = document.querySelectorAll('#employees-table tbody tr');

            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(term) ? '' : 'none';
            });
        });
    }

    // 🧩 Filtrage par service (recharge les données côté serveur)
    if (serviceFilter) {
        serviceFilter.addEventListener('change', () => {
            currentEmployeesPage = 1;
            fetchEmployees(currentEmployeesPage);
        });
    }
}


function setupDocumentSearch() {
    const searchInput = document.getElementById('document-search');
    
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            const term = this.value.trim().toLowerCase();
            const rows = document.querySelectorAll('#documents-table tbody tr');
            
            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(term) ? '' : 'none';
            });
        });
    }
}


/* ========== FONCTIONS API ========== */
async function fetchEmployees(page = 1, perPage = 10) {
    try {
        const selectedService = document.getElementById('service-filter')?.value || '';
        let url = `api/employees.php?page=${page}&per_page=${perPage}`;
        if (selectedService) {
            url += `&service_id=${selectedService}`;
        }

        const response = await fetch(url);
        const res = await response.json();

        if (!res.success) {
            throw new Error(res.message || 'Erreur API');
        }

        const employees = res.data?.employees ?? [];
        const total = res.data?.total ?? 0;

        if (!Array.isArray(employees)) {
            throw new Error('Le champ "employees" n\'est pas un tableau');
        }

        const tbody = document.querySelector('#employees-table tbody');
        tbody.innerHTML = '';

        employees.forEach(emp => {
            const row = document.createElement('tr');
            row.setAttribute('data-id', emp.id);
            row.innerHTML = `
                <td>${emp.matricule}</td>
                <td>${emp.nom}</td>
                <td>${emp.prenom}</td>
                <td>${emp.grade || 'N/A'}</td>
                <td>${emp.poste || 'N/A'}</td>
                <td>${emp.service || 'N/A'}</td>
                <td class="actions">
                    <button class="btn-edit"><i class='bx bx-edit'></i></button>
                    <button class="btn-delete"><i class='bx bx-trash'></i></button>
                    <button class="btn-info"><i class='bx bx-info-circle'></i></button>
                </td>
            `;
            tbody.appendChild(row);
        });

        document.getElementById('page-info').textContent = `Page ${page}`;
        document.getElementById('prev-page').disabled = page <= 1;

    } catch (error) {
        console.error('Erreur lors du chargement des employés :', error);
        showError('Impossible de charger la liste des employés');
    }
}


async function fetchFilteredLeaves() {
    try {
        const type = document.getElementById('leave-type-filter').value;
        const status = document.getElementById('leave-status-filter').value;
        const month = document.getElementById('leave-month-filter').value;
        
        let url = `api/leaves.php?page=${currentLeavesPage}`;
        if (type) url += `&type=${type}`;
        if (status) url += `&status=${status}`;
        if (month) url += `&month=${month}`;
        
        const response = await fetch(url);
        const { data: leaves, total } = await response.json();
        
        const tbody = document.querySelector('#leaves-table tbody');
        tbody.innerHTML = '';
        
        leaves.forEach(leave => {
            const row = document.createElement('tr');
            row.setAttribute('data-id', leave.id);
            row.innerHTML = `
                <td>${leave.id}</td>
                <td>${leave.employee_name || `${leave.nom} ${leave.prenom}`}</td>
                <td>${leave.type}</td>
                <td>${formatDate(leave.date_debut)} - ${formatDate(leave.date_fin)}</td>
                <td>${leave.jours_pris}</td>
                <td><span class="status ${leave.statut.replace(' ', '-')}">${leave.statut}</span></td>
                <td class="actions">
                    ${leave.statut === 'en attente' ? `
                        <button class="btn-approve" data-id="${leave.id}"><i class='bx bx-check'></i></button>
                        <button class="btn-reject" data-id="${leave.id}"><i class='bx bx-x'></i></button>
                    ` : ''}
                    <button class="btn-info" data-id="${leave.id}"><i class='bx bx-info-circle'></i></button>
                </td>
            `;
            tbody.appendChild(row);
        });

        // Update pagination info
        document.getElementById('leave-page-info').textContent = `Page ${currentLeavesPage}`;
        document.getElementById('prev-leave-page').disabled = currentLeavesPage <= 1;
    } catch (error) {
        console.error('Erreur lors du chargement des congés:', error);
        showError('Impossible de charger les demandes de congé');
    }
}

async function fetchPendingLeaves() {
    currentLeavesPage = 1;
    document.getElementById('leave-status-filter').value = 'en attente';
    fetchFilteredLeaves();
}

async function fetchRecentDocuments() {
    try {
        const type = document.getElementById('document-type-filter').value;
        let url = 'api/documents.php?limit=10';
        if (type) url += `&type=${type}`;
        
        const response = await fetch(url);
        const documents = await response.json();
        
        const tbody = document.querySelector('#documents-table tbody');
        tbody.innerHTML = '';
        
        documents.forEach(doc => {
            const row = document.createElement('tr');
            row.setAttribute('data-id', doc.id);
            row.innerHTML = `
                <td>${doc.nom} ${doc.prenom}</td>
                <td>${doc.type}</td>
                <td>${doc.nom_document}</td>
                <td>${formatFileSize(doc.taille)}</td>
                <td>${formatDateTime(doc.created_at)}</td>
                <td class="actions">
                    <a href="uploads/${doc.chemin}" class="btn-download" download><i class='bx bx-download'></i></a>
                    <button class="btn-delete"><i class='bx bx-trash'></i></button>
                </td>
            `;
            tbody.appendChild(row);
        });
    } catch (error) {
        console.error('Erreur lors du chargement des documents:', error);
        showError('Impossible de charger les documents');
    }
}

async function fetchFilteredDocuments() {
    try {
        const type = document.getElementById('document-type-filter')?.value || '';
        let url = 'api/documents.php?limit=50';
        if (type) {
            url += `&type=${encodeURIComponent(type)}`;
        }

        const response = await fetch(url);
        const documents = await response.json();

        const tbody = document.querySelector('#documents-table tbody');
        tbody.innerHTML = '';

        documents.forEach(doc => {
            const row = document.createElement('tr');
            row.setAttribute('data-id', doc.id);
            row.innerHTML = `
                <td>${doc.nom} ${doc.prenom}</td>
                <td>${doc.type}</td>
                <td>${doc.nom_document}</td>
                <td>${formatFileSize(doc.taille)}</td>
                <td>${formatDateTime(doc.created_at)}</td>
                <td class="actions">
                    <a href="uploads/${doc.chemin}" class="btn-download" download>
                        <i class='bx bx-download'></i>
                    </a>
                    <button class="btn-delete"><i class='bx bx-trash'></i></button>
                </td>
            `;
            tbody.appendChild(row);
        });
    } catch (error) {
        console.error('Erreur lors du filtrage des documents:', error);
        showError('Impossible d\'appliquer le filtre');
    }
}


async function fetchDashboardStats() {
    try {
        const response = await fetch('api/stats.php');
        const stats = await response.json();
        
        document.getElementById('total-employees').textContent = stats.total_employees;
        document.getElementById('pending-leaves').textContent = stats.pending_leaves;
        document.getElementById('current-leaves').textContent = stats.current_leaves;
    } catch (error) {
        console.error('Erreur lors du chargement des statistiques:', error);
        showError('Impossible de charger les statistiques du dashboard');
    }
}

async function loadProfileData() {
    try {
        const response = await fetch('api/profile.php');
        const profile = await response.json();
        
        document.getElementById('profile-modal-name').textContent = `${profile.nom} ${profile.prenom}`;
        document.getElementById('profile-modal-role').textContent = profile.role;
        document.getElementById('profile-modal-email').textContent = profile.email;
        document.getElementById('profile-modal-joined').textContent = formatDate(profile.created_at);
        document.getElementById('profile-modal-lastlogin').textContent = profile.last_login ? formatDateTime(profile.last_login) : 'Jamais';
        
        if (profile.photo) {
            document.getElementById('profile-modal-photo').src = profile.photo;
        }
        
        openModal('profileModal');
    } catch (error) {
        console.error('Erreur lors du chargement du profil:', error);
        showError('Impossible de charger les données du profil');
    }
}

async function addNewEmployee() {
    const form = document.getElementById('addEmployeeForm');
    const formData = new FormData(form);
    
    try {
        const response = await fetch('api/employees.php', {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        
        if (response.ok) {
            showSuccess('Employé ajouté avec succès');
            closeModal('addEmployeeModal');
            form.reset();
            fetchEmployees();
        } else {
            showError(result.message || 'Erreur lors de l\'ajout de l\'employé');
        }
    } catch (error) {
        console.error('Erreur:', error);
        showError('Une erreur est survenue lors de l\'ajout de l\'employé');
    }
}

async function editEmployee(employeeId) {
    try {
        const response = await fetch(`api/employees.php?id=${employeeId}`);
        const res = await response.json();
        const employee = res.data;

        // Remplir les champs du formulaire de modification
        document.getElementById('edit-emp-id').value = employee.id;
        document.getElementById('edit-emp-matricule').value = employee.matricule;
        document.getElementById('edit-emp-cin').value = employee.cin || '';
        document.getElementById('edit-emp-nom').value = employee.nom;
        document.getElementById('edit-emp-prenom').value = employee.prenom;
        document.getElementById('edit-emp-date-naissance').value = employee.date_naissance || '';
        document.getElementById('edit-emp-date-embauche').value = employee.date_embauche;
        document.getElementById('edit-emp-telephone').value = employee.telephone || '';
        document.getElementById('edit-emp-adresse').value = employee.adresse || '';

        // Charger les options des select
        await fetchSelectOptions('grades', 'edit-emp-grade');
        await fetchSelectOptions('postes', 'edit-emp-poste');
        await fetchSelectOptions('services', 'edit-emp-service');

        // Sélectionner les bonnes valeurs
        if (employee.grade_id) {
            document.getElementById('edit-emp-grade').value = employee.grade_id;
        }
        if (employee.poste_id) {
            document.getElementById('edit-emp-poste').value = employee.poste_id;
        }
        if (employee.service_id) {
            document.getElementById('edit-emp-service').value = employee.service_id;
        }

        // Ouvrir la modale
        openModal('editEmployeeModal');
    } catch (error) {
        console.error('Erreur lors de la récupération des détails de l\'employé:', error);
        showError('Impossible de charger les détails de l\'employé');
    }
}


async function updateEmployee() {
    const form = document.getElementById('editEmployeeForm');
    const employeeId = document.getElementById('edit-emp-id').value;
    const formData = new FormData(form);

    try {
        const response = await fetch(`api/employees.php?id=${employeeId}`, {
            method: 'POST',
            headers: {
                'X-HTTP-Method-Override': 'PUT'
            },
            body: formData
        });

        const res = await response.json();

        if (response.ok && res.success) {
            showSuccess(res.message || 'Employé mis à jour avec succès');
            closeModal('editEmployeeModal');
            fetchEmployees(); // recharger la liste
        } else {
            showError(res.message || 'Erreur lors de la mise à jour');
        }
    } catch (error) {
        console.error('Erreur lors de la mise à jour :', error);
        showError('Une erreur est survenue lors de la mise à jour de l\'employé');
    }
}


async function deleteEmployee(employeeId) {
    if (!confirm('Êtes-vous sûr de vouloir supprimer cet employé ? Cette action est irréversible.')) {
        return;
    }
    
    try {
        const response = await fetch(`api/employees.php?id=${employeeId}`, {
            method: 'DELETE'
        });
        
        const result = await response.json();
        
        if (response.ok) {
            showSuccess('Employé supprimé avec succès');
            fetchEmployees();
        } else {
            showError(result.message || 'Erreur lors de la suppression de l\'employé');
        }
    } catch (error) {
        console.error('Erreur:', error);
        showError('Une erreur est survenue lors de la suppression de l\'employé');
    }
}

async function showEmployeeDetails(employeeId) {
    try {
        const response = await fetch(`api/employees.php?id=${employeeId}`);
        const res = await response.json();
        const employee = res.data;

        
        // Fill the details modal
        document.getElementById('emp-detail-matricule').textContent = employee.matricule;
        document.getElementById('emp-detail-nom').textContent = `${employee.nom} ${employee.prenom}`;
        document.getElementById('emp-detail-cin').textContent = employee.cin || 'N/A';
        document.getElementById('emp-detail-naissance').textContent = employee.date_naissance ? formatDate(employee.date_naissance) : 'N/A';
        document.getElementById('emp-detail-grade').textContent = employee.grade || 'N/A';
        document.getElementById('emp-detail-poste').textContent = employee.poste || 'N/A';
        document.getElementById('emp-detail-service').textContent = employee.service || 'N/A';
        document.getElementById('emp-detail-embauche').textContent = formatDate(employee.date_embauche);
        document.getElementById('emp-detail-telephone').textContent = employee.telephone || 'N/A';
        document.getElementById('emp-detail-adresse').textContent = employee.adresse || 'N/A';
        
        // User account details
        if (employee.user_id) {
            document.getElementById('emp-detail-email').textContent = employee.email || 'N/A';
            document.getElementById('emp-detail-role').textContent = employee.role || 'N/A';
            document.getElementById('emp-detail-lastlogin').textContent = employee.last_login ? formatDateTime(employee.last_login) : 'Jamais';
        } else {
            document.getElementById('emp-detail-email').textContent = 'Pas de compte';
            document.getElementById('emp-detail-role').textContent = 'N/A';
            document.getElementById('emp-detail-lastlogin').textContent = 'N/A';
        }
        
        // Leave balances
        document.getElementById('emp-detail-solde-annuel').textContent = employee.solde_annuel || '0';
        document.getElementById('emp-detail-solde-maladie').textContent = employee.solde_maladie || '0';
        document.getElementById('emp-detail-solde-maternite').textContent = employee.solde_maternite || '0';
        
        // Photo
        if (employee.photo) {
            document.getElementById('emp-detail-photo').src = employee.photo;
        }
        
        openModal('employeeModal');
    } catch (error) {
        console.error('Erreur lors de la récupération des détails de l\'employé:', error);
        showError('Impossible de charger les détails de l\'employé');
    }
}

async function viewEmployeeDocuments(employeeId) {
    try {
        const response = await fetch(`api/documents.php?employee_id=${employeeId}`);
        const documents = await response.json();
        
        // Here you would typically show these documents in a modal or another view
        console.log('Documents:', documents);
        showSuccess(`${documents.length} documents trouvés pour cet employé`);
    } catch (error) {
        console.error('Erreur lors de la récupération des documents:', error);
        showError('Impossible de charger les documents de l\'employé');
    }
}

async function viewEmployeeLeaves(employeeId) {
    try {
        const response = await fetch(`api/leaves.php?employee_id=${employeeId}`);
        const leaves = await response.json();
        
        // Here you would typically show these leaves in a modal or another view
        console.log('Congés:', leaves);
        showSuccess(`${leaves.length} demandes de congé trouvées pour cet employé`);
    } catch (error) {
        console.error('Erreur lors de la récupération des congés:', error);
        showError('Impossible de charger les congés de l\'employé');
    }
}

async function approveLeaveRequest(leaveId) {
    if (!confirm('Approuver cette demande de congé ?')) {
        return;
    }
    
    try {
        const response = await fetch(`api/leaves.php?id=${leaveId}`, {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                status: 'approuvé'
            })
        });
        
        const result = await response.json();
        
        if (response.ok) {
            showSuccess('Demande de congé approuvée avec succès');
            fetchFilteredLeaves();
        } else {
            showError(result.message || 'Erreur lors de l\'approbation de la demande');
        }
    } catch (error) {
        console.error('Erreur:', error);
        showError('Une erreur est survenue lors de l\'approbation de la demande');
    }
}

async function rejectLeaveRequest(leaveId) {
    const reason = prompt('Veuillez saisir la raison du refus :');
    if (reason === null) return;
    
    try {
        const response = await fetch(`api/leaves.php?id=${leaveId}`, {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                status: 'refusé',
                reason: reason
            })
        });
        
        const result = await response.json();
        
        if (response.ok) {
            showSuccess('Demande de congé refusée avec succès');
            fetchFilteredLeaves();
        } else {
            showError(result.message || 'Erreur lors du refus de la demande');
        }
    } catch (error) {
        console.error('Erreur:', error);
        showError('Une erreur est survenue lors du refus de la demande');
    }
}

async function showLeaveDetails(leaveId) {
    try {
        const response = await fetch(`api/leaves.php?id=${leaveId}`);
        const { data: leave } = await response.json();

        
        // Fill the leave details modal
        document.getElementById('leave-detail-id').textContent = leave.id;
        document.getElementById('leave-detail-employee').textContent = leave.employee_name || `${leave.nom} ${leave.prenom}`;
        document.getElementById('leave-detail-type').textContent = leave.type;
        document.getElementById('leave-detail-period').textContent = `${formatDate(leave.date_debut)} - ${formatDate(leave.date_fin)}`;
        document.getElementById('leave-detail-days').textContent = leave.jours_pris;
        document.getElementById('leave-detail-status').textContent = leave.statut;
        document.getElementById('leave-detail-status').className = `status ${leave.statut.replace(' ', '-')}`;
        document.getElementById('leave-detail-reason').textContent = leave.motif || 'N/A';
       const justificatifCell = document.getElementById('leave-detail-justificatif');
if (leave.justificatif) {
    justificatifCell.innerHTML = `
        <a href="uploads/${leave.justificatif}" target="_blank" download>
            Voir le fichier
        </a>`;
} else {
    justificatifCell.textContent = 'Aucun';
}

        document.getElementById('leave-detail-created').textContent = formatDateTime(leave.created_at);
        document.getElementById('leave-detail-processed-by').textContent = leave.processed_by_name || 'N/A';
        document.getElementById('leave-detail-processed-at').textContent = leave.processed_at ? formatDateTime(leave.processed_at) : 'N/A';
        
        // Set up actions based on status
        const actionsDiv = document.getElementById('leave-actions');
        actionsDiv.innerHTML = '';
        
        if (leave.statut === 'en attente') {
            const approveBtn = document.createElement('button');
            approveBtn.className = 'btn-approve';
            approveBtn.innerHTML = '<i class="bx bx-check"></i> Approuver';
            approveBtn.onclick = () => approveLeaveRequest(leave.id);
            
            const rejectBtn = document.createElement('button');
            rejectBtn.className = 'btn-reject';
            rejectBtn.innerHTML = '<i class="bx bx-x"></i> Refuser';
            rejectBtn.onclick = () => rejectLeaveRequest(leave.id);
            
            actionsDiv.appendChild(approveBtn);
            actionsDiv.appendChild(rejectBtn);
        }
        
        openModal('leaveModal');
    } catch (error) {
        console.error('Erreur lors de la récupération des détails du congé:', error);
        showError('Impossible de charger les détails du congé');
    }
}
 
function setupLeaveSearch() {
    const searchInput = document.getElementById('leave-search');

    if (searchInput) {
        searchInput.addEventListener('input', function () {
            const term = this.value.trim().toLowerCase();
            const rows = document.querySelectorAll('#leaves-table tbody tr');

            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(term) ? '' : 'none';
            });
        });
    }
}

async function uploadDocument() {
    const form = document.getElementById('uploadDocumentForm');
    const formData = new FormData(form);
    
    try {
        const response = await fetch('api/documents.php', {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        
        if (response.ok) {
            showSuccess('Document uploadé avec succès');
            closeModal('uploadDocumentModal');
            form.reset();
            fetchRecentDocuments();
        } else {
            showError(result.message || 'Erreur lors de l\'upload du document');
        }
    } catch (error) {
        console.error('Erreur:', error);
        showError('Une erreur est survenue lors de l\'upload du document');
    }
}

async function deleteDocument(documentId) {
    if (!confirm('Êtes-vous sûr de vouloir supprimer ce document ? Cette action est irréversible.')) {
        return;
    }
    
    try {
        const response = await fetch(`api/documents.php?id=${documentId}`, {
            method: 'DELETE'
        });
        
        const result = await response.json();
        
        if (response.ok) {
            showSuccess('Document supprimé avec succès');
            closeModal('documentModal');
            fetchRecentDocuments();
        } else {
            showError(result.message || 'Erreur lors de la suppression du document');
        }
    } catch (error) {
        console.error('Erreur:', error);
        showError('Une erreur est survenue lors de la suppression du document');
    }
}

async function showDocumentDetails(documentId) {
    try {
        const response = await fetch(`api/documents.php?id=${documentId}`);
        const document = await response.json();
        
        // Fill the document details modal
        document.getElementById('doc-detail-employee').textContent = `${document.nom} ${document.prenom}`;
        document.getElementById('doc-detail-type').textContent = document.type;
        document.getElementById('doc-detail-name').textContent = document.nom_document;
        document.getElementById('doc-detail-size').textContent = formatFileSize(document.taille);
        document.getElementById('doc-detail-date').textContent = formatDateTime(document.created_at);
        document.getElementById('doc-detail-uploader').textContent = document.uploaded_by_name || 'N/A';
        
        // Set download link
        const downloadLink = document.getElementById('doc-download-link');
        downloadLink.href = `uploads/${document.chemin}`;
        downloadLink.setAttribute('download', document.nom_document);
        
        // Set delete function
        window.deleteDocument = function() {
            deleteDocument(document.id);
        };
        
        openModal('documentModal');
    } catch (error) {
        console.error('Erreur lors de la récupération des détails du document:', error);
        showError('Impossible de charger les détails du document');
    }
}

async function showNotifications() {
    try {
        const response = await fetch('api/notifications.php');
        const notifications = await response.json();
        
        const notificationList = document.getElementById('notification-list');
        notificationList.innerHTML = '';
        
        if (notifications.length === 0) {
            notificationList.innerHTML = '<p>Aucune notification</p>';
        } else {
            notifications.forEach(notif => {
                const item = document.createElement('div');
                item.className = `notification-item ${notif.is_read ? '' : 'unread'}`;
                item.innerHTML = `
                    <div class="notification-header">
                        <strong>${notif.titre}</strong>
                        <span class="notification-time">${formatDateTime(notif.created_at)}</span>
                    </div>
                    <p>${notif.message}</p>
                    ${notif.lien ? `<a href="${notif.lien}" class="notification-link">Voir plus</a>` : ''}
                `;
                notificationList.appendChild(item);
            });
        }
        
        // Update notification count to 0
        updateNotificationCount(0);
        
        openModal('notificationModal');
    } catch (error) {
        console.error('Erreur lors de la récupération des notifications:', error);
        showError('Impossible de charger les notifications');
    }
}

async function changePassword() {
    const currentPassword = document.getElementById('current-password').value;
    const newPassword = document.getElementById('new-password').value;
    const confirmPassword = document.getElementById('confirm-password').value;
    
    if (newPassword !== confirmPassword) {
        showError('Les nouveaux mots de passe ne correspondent pas');
        return;
    }
    
    try {
        const response = await fetch('api/profile.php', {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                current_password: currentPassword,
                new_password: newPassword
            })
        });
        
        const result = await response.json();
        
        if (response.ok) {
            showSuccess('Mot de passe changé avec succès');
            document.getElementById('security-form').reset();
        } else {
            showError(result.message || 'Erreur lors du changement de mot de passe');
        }
    } catch (error) {
        console.error('Erreur:', error);
        showError('Une erreur est survenue lors du changement de mot de passe');
    }
}

async function fetchSelectOptions(entity, selectId) {
    try {
        const response = await fetch(`api/${entity}.php`);
        const data = await response.json();
        
        const select = document.getElementById(selectId);
        if (!select) return;
        
        select.innerHTML = `<option value="">Sélectionner...</option>`;
        
        data.forEach(item => {
            const option = document.createElement('option');
            option.value = item.id;
            option.textContent = item.nom || item.libelle || `${item.nom} ${item.prenom}`;
            select.appendChild(option);
        });
    } catch (error) {
        console.error(`Erreur lors du chargement des ${entity}:`, error);
    }
}

/* ========== FONCTIONS UTILITAIRES ========== */
function formatDate(dateString) {
    if (!dateString) return 'N/A';
    const date = new Date(dateString);
    return date.toLocaleDateString('fr-FR');
}

function formatDateTime(datetimeString) {
    if (!datetimeString) return 'N/A';
    const date = new Date(datetimeString);
    return date.toLocaleString('fr-FR');
}

function formatFileSize(bytes) {
    if (!bytes) return '0 Bytes';
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
}

function showSuccess(message) {
    const flash = document.createElement('div');
    flash.className = 'flash-message flash-success';
    flash.innerHTML = message;
    document.body.appendChild(flash);
    
    setTimeout(() => {
        flash.remove();
    }, 3000);
}

function showError(message) {
    const flash = document.createElement('div');
    flash.className = 'flash-message flash-error';
    flash.innerHTML = message;
    document.body.appendChild(flash);
    
    setTimeout(() => {
        flash.remove();
    }, 3000);
}

/* ========== FONCTIONS MODALES ========== */
function openModal(modalId) {
    document.getElementById(modalId).style.display = 'flex';
}

function closeModal(modalId) {
    document.getElementById(modalId).style.display = 'none';
}

function openAddEmployeeModal() {
    fetchSelectOptions('grades', 'emp-grade');
    fetchSelectOptions('postes', 'emp-poste');
    fetchSelectOptions('services', 'emp-service');
    openModal('addEmployeeModal');
}


function openSettingsTab() {
    closeModal('profileModal');
    document.querySelector('[data-target="settings"]').click();
}

async function openUploadDocumentModal() {
    try {
        const response = await fetch('api/employees.php?simple=1');
        const data = await response.json();

        const select = document.getElementById('doc-employee');
        select.innerHTML = `<option value="">Sélectionner un employé</option>`;
        data.forEach(emp => {
            const option = document.createElement('option');
            option.value = emp.id;
            option.textContent = `${emp.nom} ${emp.prenom}`;
            select.appendChild(option);
        });

        openModal('uploadDocumentModal');
    } catch (error) {
        console.error('Erreur lors du chargement des employés:', error);
        showError('Impossible de charger la liste des employés');
    }
}


// Fonctions pour la messagerie
function setupMessenger() {
    // Gestion des onglets
    document.querySelectorAll('.message-tabs button').forEach(tab => {
        tab.addEventListener('click', function() {
            document.querySelectorAll('.message-tabs button').forEach(t => t.classList.remove('active'));
            this.classList.add('active');
            
            document.querySelectorAll('.message-list').forEach(list => {
                list.style.display = 'none';
            });
            
            document.getElementById(`${this.dataset.tab}-messages`).style.display = 'block';
            
            if (this.dataset.tab === 'inbox') {
                fetchInboxMessages();
            } else {
                fetchSentMessages();
            }
        });
    });
    
    // Charger les messages initiaux
    fetchInboxMessages();
}

async function fetchInboxMessages() {
    try {
        const response = await fetch('api/messages.php?type=inbox');
        const messages = await response.json();

        const inbox = document.getElementById('inbox-messages');
        inbox.innerHTML = '';

        if (messages.length === 0) {
            inbox.innerHTML = '<p>Aucun message reçu</p>';
            return;
        }

        const hiddenMessages = JSON.parse(localStorage.getItem('hidden_messages')) || [];

        messages
            .filter(msg => !hiddenMessages.includes(msg.id.toString()))
            .forEach((msg, index) => {
                const messageEl = document.createElement('div');
                messageEl.className = `message-item ${msg.is_read ? '' : 'unread'}`;
                messageEl.style.backgroundColor = index % 2 === 0 ? '#ffffff' : '#f5f5f5';
                messageEl.innerHTML = `
                    <div class="message-header">
                        <span class="sender">${msg.sender_name}</span>
                        <span class="date">${formatDateTime(msg.created_at)}</span>
                    </div>
                    <div class="message-subject">${msg.subject}</div>
                    <div class="message-preview">${msg.content.substring(0, 100)}...</div>
                `;
                messageEl.addEventListener('click', () => showMessageDetails(msg.id, 'inbox'));
                inbox.appendChild(messageEl);
            });
    } catch (error) {
        console.error('Erreur:', error);
        showError('Impossible de charger les messages');
    }
}


async function fetchSentMessages() {
    try {
        const response = await fetch('api/messages.php?type=sent');
        const messages = await response.json();

        const sent = document.getElementById('sent-messages');
        sent.innerHTML = '';

        if (messages.length === 0) {
            sent.innerHTML = '<p>Aucun message envoyé</p>';
            return;
        }

        const hiddenMessages = JSON.parse(localStorage.getItem('hidden_messages')) || [];

        messages
            .filter(msg => !hiddenMessages.includes(msg.id.toString()))
            .forEach((msg, index) => {
                const messageEl = document.createElement('div');
                messageEl.className = 'message-item';
                messageEl.style.backgroundColor = index % 2 === 0 ? '#ffffff' : '#f5f5f5';
                messageEl.innerHTML = `
                    <div class="message-header">
                        <span class="receiver">${msg.receiver_name}</span>
                        <span class="date">${formatDateTime(msg.created_at)}</span>
                    </div>
                    <div class="message-subject">${msg.subject}</div>
                    <div class="message-preview">${msg.content.substring(0, 100)}...</div>
                `;
                messageEl.addEventListener('click', () => showMessageDetails(msg.id, 'sent'));
                sent.appendChild(messageEl);
            });
    } catch (error) {
        console.error('Erreur:', error);
        showError('Impossible de charger les messages envoyés');
    }
}


function openNewMessageModal() {
    openModal('newMessageModal');
}


async function sendMessage() {
    const form = document.getElementById('newMessageForm');
    const receiverEmail = document.getElementById('receiver-email').value.trim();
    const subject = document.getElementById('message-subject').value.trim();
    const content = document.getElementById('message-content').value.trim();

    if (!receiverEmail || !subject || !content) {
        showError('Tous les champs sont requis');
        return;
    }

    const formData = new FormData();
    formData.append('receiver_email', receiverEmail);
    formData.append('subject', subject);
    formData.append('content', content);

    try {
        const response = await fetch('api/messages.php', {
            method: 'POST',
            body: formData
        });

        const result = await response.json();

        if (response.ok && result.success) {
            showSuccess('Message envoyé avec succès');
            closeModal('newMessageModal');
            form.reset();
            fetchSentMessages();
        } else {
            showError(result.message || 'Erreur lors de l\'envoi du message');
        }
    } catch (error) {
        console.error('Erreur:', error);
        showError('Une erreur est survenue lors de l\'envoi du message');
    }
}

async function showMessageDetails(messageId, type) {
    try {
        const response = await fetch(`api/messages.php?id=${messageId}`);
        const message = await response.json();
        
        // Remplir les détails du message
        document.getElementById('message-detail-subject').textContent = message.subject;
        document.getElementById('message-detail-from').textContent = message.sender_name;
        document.getElementById('message-detail-to').textContent = message.receiver_name;
        document.getElementById('message-detail-date').textContent = formatDateTime(message.created_at);
        document.getElementById('message-detail-content').textContent = message.content;
        document.getElementById('message-detail-id').value = message.id;

        // Marquer comme lu si c'est un message reçu
        if (type === 'inbox' && !message.is_read) {
            await fetch(`api/messages.php?id=${messageId}`, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    is_read: true
                })
            });
        }
        
        openModal('messageDetailModal');
    } catch (error) {
        console.error('Erreur:', error);
        showError('Impossible de charger le message');
    }
}
function replyToMessage() {
    const senderEmail = document.getElementById('message-detail-from')?.textContent;
    if (!senderEmail) {
        showError("Impossible de récupérer l'email de l'expéditeur");
        return;
    }

    // Préremplir le champ destinataire avec l'expéditeur
    document.getElementById('receiver-email').value = senderEmail;

    // Ouvrir la modale de nouveau message
    openModal('newMessageModal');

    // Fermer la modale de détail
    closeModal('messageDetailModal');
}

function deleteMessage() {
    if (!confirm('Voulez-vous vraiment supprimer ce message de votre interface ?')) return;

    // Fermer la modale
    closeModal('messageDetailModal');

    // Supprimer l'affichage du message dans la liste (inbox et sent)
    const id = document.getElementById('message-detail-id')?.value;
    if (!id) return;

    // Supprimer de la boîte de réception
    document.querySelectorAll(`#inbox-messages .message-item`).forEach(msg => {
        if (msg.dataset.id === id) {
            msg.remove();
        }
    });

    // Supprimer de la boîte d'envoi
    document.querySelectorAll(`#sent-messages .message-item`).forEach(msg => {
        if (msg.dataset.id === id) {
            msg.remove();
        }
    });
    // Enregistre l’ID comme masqué dans le localStorage
let hiddenMessages = JSON.parse(localStorage.getItem('hidden_messages')) || [];
if (!hiddenMessages.includes(id)) {
    hiddenMessages.push(id);
    localStorage.setItem('hidden_messages', JSON.stringify(hiddenMessages));
}


    showSuccess('Message masqué de l’interface');
} 
/* ========== GESTION DU CALENDRIER ========== */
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
            url: 'api/calendar.php',
            method: 'GET',
            failure: function() {
                showError('Erreur de chargement des événements');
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
            }
        }
    });

    calendar.render();
    window.calendar = calendar;
}

function openAddEventModal(date = null) {
    const form = document.getElementById('eventForm');
    form.reset();
    
    if (date) {
        document.getElementById('event-date').value = date;
        document.getElementById('event-end-date').value = date;
    }
    
    // Supprimer l'ancien champ ID si existant
    const oldIdInput = document.getElementById('event-id');
    if (oldIdInput) {
        oldIdInput.remove();
    }
    
    openModal('addEventModal');
}

async function saveEvent() {
    const form = document.getElementById('eventForm');
    const formData = new FormData(form);

    try {
        const url = formData.has('id') ? 
            `api/calendar.php?id=${formData.get('id')}` : 
            'api/calendar.php';
            
        const method = formData.has('id') ? 'PUT' : 'POST';

        const res = await fetch(url, {
            method: method,
            body: formData
        });
        
        const result = await res.json();

        if (res.ok && result.success) {
            showSuccess(formData.has('id') ? 
                'Événement mis à jour' : 
                'Événement ajouté avec succès');
                
            closeModal('addEventModal');
            form.reset();
            window.calendar.refetchEvents();
        } else {
            showError(result.message || 'Erreur lors de la sauvegarde');
        }
    } catch (e) {
        console.error('Erreur:', e);
        showError('Erreur réseau');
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
    
    document.getElementById('edit-event-btn').onclick = () => editEvent(event);
    document.getElementById('delete-event-btn').onclick = () => deleteEvent(event.id);
    
    openModal('eventDetailModal');
}

function editEvent(event) {
    const form = document.getElementById('eventForm');
    form.reset();
    
    document.getElementById('event-title').value = event.title;
    document.getElementById('event-description').value = event.extendedProps.description || '';
    
    // Format des dates pour l'input datetime-local
    const formatForInput = (date) => {
        if (!date) return '';
        const d = new Date(date);
        return d.toISOString().slice(0, 16);
    };
    
    document.getElementById('event-date').value = formatForInput(event.start);
    document.getElementById('event-end-date').value = formatForInput(event.end);
    
    // Créer ou mettre à jour le champ caché pour l'ID
    let idInput = document.getElementById('event-id');
    if (!idInput) {
        idInput = document.createElement('input');
        idInput.type = 'hidden';
        idInput.id = 'event-id';
        idInput.name = 'id';
        form.appendChild(idInput);
    }
    idInput.value = event.id;
    
    // Cocher la case si c'est un jour férié
    document.getElementById('is-holiday').checked = event.extendedProps.is_holiday || false;
    
    closeModal('eventDetailModal');
    openModal('addEventModal');
}

async function deleteEvent(eventId) {
    if (!confirm('Supprimer cet événement ?')) return;
    
    try {
        const res = await fetch(`api/calendar.php?id=${eventId}`, {
            method: 'DELETE'
        });
        
        const result = await res.json();

        if (res.ok && result.success) {
            showSuccess('Événement supprimé');
            window.calendar.refetchEvents();
            closeModal('eventDetailModal');
        } else {
            showError(result.message || 'Erreur lors de la suppression');
        }
    } catch (e) {
        console.error('Erreur:', e);
        showError('Erreur réseau');
    }
}
function openAddEventModal(date = null) {
    const form = document.getElementById('eventForm');
    form.reset();

    if (date) {
        // Convertir date (format YYYY-MM-DD) en format datetime-local (YYYY-MM-DDTHH:MM)
        const dateTimeLocal = date + 'T00:00';

        document.getElementById('event-date').value = dateTimeLocal;
        document.getElementById('event-end-date').value = dateTimeLocal;
    }

    // Supprimer ancien champ ID s’il existe
    const oldIdInput = document.getElementById('event-id');
    if (oldIdInput) {
        oldIdInput.remove();
    }

    openModal('addEventModal');
}

