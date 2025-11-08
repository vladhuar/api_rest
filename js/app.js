class UserManager {
    constructor() {
        this.apiUrl = 'api/usuarios.php';
        this.currentEditId = null;
        this.init();
    }
    
    init() {
        this.loadUsers();
        this.setupEventListeners();
    }
    
    setupEventListeners() {
        document.getElementById('user-form').addEventListener('submit', (e) => {
            e.preventDefault();
            this.saveUser();
        });
        
        document.getElementById('cancel-btn').addEventListener('click', () => {
            this.cancelEdit();
        });
    }
    
    // 📍 Cargar todos los usuarios (GET)
    async loadUsers() {
        try {
            const response = await fetch(this.apiUrl);
            const result = await response.json();
            
            if (result.success) {
                this.displayUsers(result.data);
            } else {
                this.showError('Error al cargar usuarios: ' + result.message);
            }
        } catch (error) {
            this.showError('Error de conexión: ' + error.message);
        }
    }
    
    // 📍 Mostrar usuarios en la tabla
    displayUsers(users) {
        const tbody = document.getElementById('users-tbody');
        const loading = document.getElementById('loading');
        
        loading.style.display = 'none';
        
        if (users.length === 0) {
            tbody.innerHTML = '<tr><td colspan="6">No hay usuarios registrados</td></tr>';
            return;
        }
        
        tbody.innerHTML = users.map(user => `
            <tr>
                <td>${user.id}</td>
                <td>${user.nombre}</td>
                <td>${user.email}</td>
                <td>${user.telefono || 'N/A'}</td>
                <td>${new Date(user.fecha_creacion).toLocaleDateString()}</td>
                <td class="actions">
                    <button class="btn-edit" onclick="userManager.editUser(${user.id})">✏️ Editar</button>
                    <button class="btn-delete" onclick="userManager.deleteUser(${user.id})">🗑️ Eliminar</button>
                </td>
            </tr>
        `).join('');
    }
    
    // 📍 Guardar usuario (POST/PUT)
    async saveUser() {
        const userData = {
            nombre: document.getElementById('nombre').value,
            email: document.getElementById('email').value,
            telefono: document.getElementById('telefono').value
        };
        
        // Validación simple
        if (!userData.nombre || !userData.email) {
            this.showError('Nombre y email son requeridos');
            return;
        }
        
        try {
            let response;
            
            if (this.currentEditId) {
                // Actualizar usuario existente (PUT)
                response = await fetch(`${this.apiUrl}/${this.currentEditId}`, {
                    method: 'PUT',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(userData)
                });
            } else {
                // Crear nuevo usuario (POST)
                response = await fetch(this.apiUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(userData)
                });
            }
            
            const result = await response.json();
            
            if (result.success) {
                this.showSuccess(result.message);
                this.resetForm();
                this.loadUsers();
            } else {
                this.showError(result.message);
            }
        } catch (error) {
            this.showError('Error de conexión: ' + error.message);
        }
    }
    
    // 📍 Editar usuario (GET por ID + preparar formulario)
    async editUser(id) {
        try {
            const response = await fetch(`${this.apiUrl}/${id}`);
            const result = await response.json();
            
            if (result.success) {
                const user = result.data;
                this.currentEditId = user.id;
                
                // Llenar formulario con datos del usuario
                document.getElementById('user-id').value = user.id;
                document.getElementById('nombre').value = user.nombre;
                document.getElementById('email').value = user.email;
                document.getElementById('telefono').value = user.telefono || '';
                
                // Cambiar interfaz a modo edición
                document.getElementById('form-title').textContent = '✏️ Editar Usuario';
                document.getElementById('submit-btn').textContent = 'Actualizar Usuario';
                document.getElementById('cancel-btn').style.display = 'inline-block';
                
                // Scroll al formulario
                document.querySelector('.form-section').scrollIntoView({ behavior: 'smooth' });
            } else {
                this.showError('Error al cargar usuario: ' + result.message);
            }
        } catch (error) {
            this.showError('Error de conexión: ' + error.message);
        }
    }
    
    // 📍 Eliminar usuario (DELETE)
    async deleteUser(id) {
        if (!confirm('¿Estás seguro de que quieres eliminar este usuario?')) {
            return;
        }
        
        try {
            const response = await fetch(`${this.apiUrl}/${id}`, {
                method: 'DELETE'
            });
            
            const result = await response.json();
            
            if (result.success) {
                this.showSuccess(result.message);
                this.loadUsers();
            } else {
                this.showError(result.message);
            }
        } catch (error) {
            this.showError('Error de conexión: ' + error.message);
        }
    }
    
    // 📍 Cancelar edición
    cancelEdit() {
        this.currentEditId = null;
        this.resetForm();
    }
    
    // 📍 Resetear formulario
    resetForm() {
        document.getElementById('user-form').reset();
        document.getElementById('user-id').value = '';
        document.getElementById('form-title').textContent = '➕ Agregar Nuevo Usuario';
        document.getElementById('submit-btn').textContent = 'Guardar Usuario';
        document.getElementById('cancel-btn').style.display = 'none';
        this.currentEditId = null;
    }
    
    showSuccess(message) {
        alert('✅ ' + message);
    }
    
    showError(message) {
        alert('❌ ' + message);
    }
}

// Inicializar la aplicación
const userManager = new UserManager();

function luis(){}