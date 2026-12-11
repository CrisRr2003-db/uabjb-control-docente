document.addEventListener('DOMContentLoaded', function () {

    // =========================
    // Fecha actual
    // =========================
    const currentDate = document.getElementById('currentDate');

    if (currentDate) {
        const today = new Date();

        currentDate.textContent = today.toLocaleDateString('es-BO', {
            weekday: 'long',
            day: '2-digit',
            month: 'long',
            year: 'numeric'
        });
    }

    // =========================
    // Menú móvil
    // =========================
    const sidebar = document.getElementById('sidebar');
    const menuToggle = document.getElementById('menuToggle');
    const mobileOverlay = document.getElementById('mobileOverlay');

    function closeMobileMenu() {
        if (sidebar) sidebar.classList.remove('open');
        if (mobileOverlay) mobileOverlay.classList.remove('active');
    }

    if (menuToggle) {
        menuToggle.addEventListener('click', function () {
            sidebar.classList.toggle('open');
            mobileOverlay.classList.toggle('active');
        });
    }

    if (mobileOverlay) {
        mobileOverlay.addEventListener('click', closeMobileMenu);
    }

    // =========================
    // Navegación visual
    // =========================
    const pageTitle = document.getElementById('pageTitle');

    const pageNames = {
        dashboard: 'Panel principal',
        docentes: 'Gestión de docentes',
        aulas: 'Gestión de aulas',
        materias: 'Gestión de materias',
        horarios: 'Gestión de horarios',
        qr: 'Administración de códigos QR',
        asistencias: 'Control de asistencias',
        reportes: 'Reportes del sistema',
        configuracion: 'Configuración'
    };

    function showPage(page) {
        // Marca activo solo a los botones con data-page (no toca los <a>)
        document.querySelectorAll('button.nav-item').forEach(function (item) {
            item.classList.toggle('active', item.dataset.page === page);
        });

        if (pageTitle) {
            pageTitle.textContent = pageNames[page] || 'Panel principal';
        }

        closeMobileMenu();
    }

    // ✅ CAMBIO CLAVE: solo botones, ignora los <a href="...">
    document.querySelectorAll('button.nav-item').forEach(function (button) {

        button.addEventListener('click', function () {

            const page = button.dataset.page;

            // Si el botón no tiene data-page, no hacemos nada
            if (!page) return;

            showPage(page);
        });
    });

    // =========================
    // Accesos rápidos (data-open-page)
    // =========================
    const quickButtons = document.querySelectorAll('[data-open-page]');

    quickButtons.forEach(function (button) {
        button.addEventListener('click', function () {
            showPage(button.dataset.openPage);
        });
    });

});