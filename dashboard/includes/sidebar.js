/* =========================================================
   SIDEBAR TOGGLE & MINI SIDEBAR
========================================================= */

function toggleSidebar() {
    const sidebar = document.querySelector('.sidebar');
    const overlay = document.querySelector('.sidebar-overlay');
    const mainWrapper = document.querySelector('.main-wrapper');

    if (!sidebar) return;

    const isMobile = window.innerWidth <= 992;

    if (isMobile) {
        sidebar.classList.toggle('open');
        overlay?.classList.toggle('active');
    } else {
        sidebar.classList.toggle('collapsed');
        mainWrapper?.classList.toggle('sidebar-collapsed');

        // SALVA O ESTADO
        localStorage.setItem(
            'sidebarCollapsed',
            sidebar.classList.contains('collapsed')
        );
    }

    updateToggleIcon();
}

/* Fechar sidebar quando pressionar ESC */
document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
        const sidebar = document.querySelector('.sidebar');
        const overlay = document.querySelector('.sidebar-overlay');

        if (sidebar?.classList.contains('open')) {
            sidebar.classList.remove('open');
            overlay?.classList.remove('active');
        }
    }
});

/* =========================================================
   INITIALIZE
========================================================= */

document.addEventListener('DOMContentLoaded', function () {

    /* ===== OVERLAY CLICK - CLOSE SIDEBAR ===== */
    const overlay = document.querySelector('.sidebar-overlay');
    if (overlay) {
        overlay.addEventListener('click', function () {
            const sidebar = document.querySelector('.sidebar');
            const overlay = document.querySelector('.sidebar-overlay');

            if (sidebar?.classList.contains('open')) {
                sidebar.classList.remove('open');
                overlay?.classList.remove('active');
            }
        });
    }

    /* ===== TOGGLE BUTTON - DESKTOP & MOBILE ===== */
    const toggleBtn = document.querySelector('.sidebar-toggle-btn');
    if (toggleBtn) {
        toggleBtn.addEventListener('click', function (e) {
            e.preventDefault();
            toggleSidebar();
        });
    }

    /* ===== NAV ITEMS - CLOSE SIDEBAR ON CLICK (MOBILE) ===== */
    const navItems = document.querySelectorAll('.nav-item');
    navItems.forEach(item => {
        item.addEventListener('click', function () {
            if (window.innerWidth <= 992) {
                const sidebar = document.querySelector('.sidebar');
                const overlay = document.querySelector('.sidebar-overlay');

                if (sidebar?.classList.contains('open')) {
                    sidebar.classList.remove('open');
                    overlay?.classList.remove('active');
                }
            }
        });
    });

    /* ===== USER MENU TRIGGER ===== */
    const userMenuTrigger = document.querySelector('.user-menu-trigger');
    const userMenu = document.querySelector('.user-menu');

    if (userMenuTrigger && userMenu) {
        userMenuTrigger.addEventListener('click', function (e) {
            e.stopPropagation();
            userMenu.classList.toggle('active');
        });

        /* Close menu when clicking outside */
        document.addEventListener('click', function (e) {
            if (!userMenu.contains(e.target) && !userMenuTrigger.contains(e.target)) {
                userMenu.classList.remove('active');
            }
        });

        /* Close menu when clicking on a menu item */
        const menuItems = userMenu.querySelectorAll('.user-menu-item');
        menuItems.forEach(item => {
            item.addEventListener('click', function () {
                userMenu.classList.remove('active');
            });
        });
    }

    /* ===== MINI SIDEBAR TOGGLE (MOBILE) ===== */
    const miniToggleBtn = document.querySelector('.mini-sidebar-toggle');
    if (miniToggleBtn) {
        miniToggleBtn.addEventListener('click', function () {
            toggleSidebar();
        });
    }

    /* ===== MINI SIDEBAR USER MENU ===== */
    const miniUserBtn = document.querySelector('.mini-sidebar-user');
    if (miniUserBtn && userMenu) {
        miniUserBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            userMenu.classList.toggle('active');
        });
    }

    /* ===== CLOSE SIDEBAR ON WINDOW RESIZE ===== */
    window.addEventListener('resize', function () {
        const sidebar = document.querySelector('.sidebar');
        const overlay = document.querySelector('.sidebar-overlay');

        if (window.innerWidth > 992) {
            if (sidebar?.classList.contains('open')) {
                sidebar.classList.remove('open');
            }
            if (overlay?.classList.contains('active')) {
                overlay?.classList.remove('active');
            }
        }
    });

    /* ===== SAVE SIDEBAR STATE ===== */
    const sidebar = document.querySelector('.sidebar');
    const mainWrapper = document.querySelector('.main-wrapper');

    if (window.innerWidth > 992) {
        const isCollapsed =
            localStorage.getItem('sidebarCollapsed') === 'true';

        sidebar?.classList.toggle('collapsed', isCollapsed);
        mainWrapper?.classList.toggle('sidebar-collapsed', isCollapsed);
    }

    function updateToggleIcon() {
        const sidebar = document.querySelector('.sidebar');
        const icon = document.querySelector('.sidebar-toggle-btn i');

        if (!sidebar || !icon) return;

        if (sidebar.classList.contains('collapsed')) {
            icon.classList.remove('fa-chevron-left');
            icon.classList.add('fa-chevron-right');
        } else {
            icon.classList.remove('fa-chevron-right');
            icon.classList.add('fa-chevron-left');
        }
    }
});