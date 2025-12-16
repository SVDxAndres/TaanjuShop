document.addEventListener('DOMContentLoaded', () => {
    
    // 1. Manejo de Alertas Flash (Desvanecerlas suavemente)
    const flashMessages = document.querySelectorAll('.flash-message');
    if (flashMessages.length > 0) {
        setTimeout(() => {
            flashMessages.forEach(msg => {
                msg.style.opacity = '0';
                setTimeout(() => msg.remove(), 500);
            });
        }, 4000); // Se van a los 4 segundos
    }

    // 2. Toggle Sidebar (Para móviles, si lo implementamos luego)
    const toggleBtn = document.getElementById('toggle-sidebar');
    const sidebar = document.querySelector('.admin-sidebar');
    if(toggleBtn && sidebar) {
        toggleBtn.addEventListener('click', () => {
            sidebar.classList.toggle('active');
        });
    }

    // 3. Confirmación Global para Formularios de Borrado
    document.querySelectorAll('.form-delete').forEach(form => {
        form.addEventListener('submit', (e) => {
            e.preventDefault();
            
            // Usando SweetAlert2 (que cargamos en el layout)
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: '¿Estás seguro?',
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
            } else {
                if(confirm("¿Seguro que deseas eliminar?")) form.submit();
            }
        });
    });
});