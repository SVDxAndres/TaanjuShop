/* Lógica UI para Direcciones */

// Función para abrir/cerrar el modal
function toggleForm() {
    const drawer = document.getElementById('form-container');
    
    if (drawer.classList.contains('active')) {
        // Cerrar
        drawer.classList.remove('active');
        setTimeout(() => {
            drawer.style.display = 'none';
        }, 300); 
    } else {
        // Abrir
        drawer.style.display = 'flex';
        setTimeout(() => {
            drawer.classList.add('active');
        }, 10);
    }
}

// Cerrar modal al hacer clic afuera
const drawer = document.getElementById('form-container');
if(drawer){
    drawer.addEventListener('click', (e) => {
        if (e.target === e.currentTarget) {
            toggleForm();
        }
    });
}

// Interceptar formularios de eliminación para pedir confirmación
document.querySelectorAll('.delete-form').forEach(form => {
    form.addEventListener('submit', (e) => {
        e.preventDefault(); 

        Swal.fire({
            title: '¿Eliminar dirección?',
            text: "Esta acción no se puede deshacer.",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ef4444', 
            cancelButtonColor: '#6b7280', 
            confirmButtonText: 'Sí, eliminar',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (result.isConfirmed) {
                form.submit(); 
            }
        });
    });
});