/**
 * Sidebar Hamburguesa - SGIVPOS
 * Sistema responsivo de navegación mobile-first
 */

document.addEventListener('DOMContentLoaded', function() {
    // Elementos del sidebar
    const sidebar = document.getElementById('adminSidebar');
    const sidebarToggle = document.getElementById('sidebarToggle');
    const navbarHamburger = document.querySelector('.navbar-hamburger');
    const navbarMenu = document.querySelector('.navbar-menu');
    const sidebarOverlay = document.querySelector('.sidebar-overlay');
    
    // Toggle del sidebar mediante botón de la navbar
    if (navbarHamburger) {
        navbarHamburger.addEventListener('click', function(e) {
            e.preventDefault();

            if (navbarMenu) {
                navbarMenu.classList.toggle('open');
            }

            if (sidebar) {
                sidebar.classList.toggle('open');
            }
        });
    }
    
    // Toggle del sidebar mediante el botón interno
    if (sidebarToggle) {
        sidebarToggle.addEventListener('click', function(e) {
            e.preventDefault();
            if (sidebar) {
                sidebar.classList.toggle('open');
            }
        });
    }
    
    // Cerrar sidebar al hacer click en el overlay
    if (sidebarOverlay) {
        sidebarOverlay.addEventListener('click', function() {
            if (sidebar) {
                sidebar.classList.remove('open');
            }
        });
    }
    
    // Cerrar sidebar al hacer click en un enlace
    const sidebarLinks = document.querySelectorAll('.sidebar-menu a');
    sidebarLinks.forEach(link => {
        link.addEventListener('click', function() {
            if (sidebar && window.innerWidth <= 1024) {
                sidebar.classList.remove('open');
            }
        });
    });
    
    // Cerrar sidebar al presionar ESC
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && sidebar) {
            sidebar.classList.remove('open');
        }
    });
    
    // Marcar enlace activo en el sidebar
    const currentPage = window.location.pathname.split('/').pop() || 'dashboard.php';
    sidebarLinks.forEach(link => {
        const href = link.getAttribute('href').split('/').pop();
        if (href === currentPage || href === '') {
            link.classList.add('active');
        }
    });
    
    // Cerrar sidebar cuando se redimensiona la ventana a tamaño desktop
    window.addEventListener('resize', function() {
        if (window.innerWidth > 768 && sidebar) {
            sidebar.classList.remove('open');
        }
    });
});

/**
 * Función para mostrar/ocultar el hamburger en responsive
 */
function actualizarNavbar() {
    const navbar = document.querySelector('.navbar');
    const navbarHamburger = document.querySelector('.navbar-hamburger');
    const navbarMenu = document.querySelector('.navbar-menu');
    
    if (window.innerWidth <= 768) {
        if (navbarHamburger) navbarHamburger.style.display = 'flex';
        if (navbarMenu) navbarMenu.style.display = 'none';
    } else {
        if (navbarHamburger) navbarHamburger.style.display = 'none';
        if (navbarMenu) navbarMenu.style.display = 'flex';
    }
}

// Ejecutar al cargar
window.addEventListener('load', actualizarNavbar);
window.addEventListener('resize', actualizarNavbar);
