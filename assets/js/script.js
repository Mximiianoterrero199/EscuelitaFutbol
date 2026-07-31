document.addEventListener('DOMContentLoaded', function () {

    // ── Sidebar toggle (mobile) ─────────────────────────────────────
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');
    const btnToggle = document.getElementById('btnToggleSidebar');

    function abrirSidebar() {
        sidebar.classList.add('show');
        overlay.classList.add('show');
        document.body.style.overflow = 'hidden';
    }
    function cerrarSidebar() {
        sidebar.classList.remove('show');
        overlay.classList.remove('show');
        document.body.style.overflow = '';
    }

    if (btnToggle) btnToggle.addEventListener('click', abrirSidebar);
    if (overlay)  overlay.addEventListener('click', cerrarSidebar);

    // Cerrar al hacer clic en un nav-link del sidebar en móvil
    if (sidebar) {
        sidebar.querySelectorAll('.nav-link').forEach(function (link) {
            link.addEventListener('click', function () {
                if (window.innerWidth < 992) cerrarSidebar();
            });
        });
    }

    // ── Dark mode ───────────────────────────────────────────────────
    const btnDark = document.getElementById('btnDarkMode');
    const htmlEl  = document.documentElement;
    const temaGuardado = localStorage.getItem('tema') || 'light';
    htmlEl.setAttribute('data-bs-theme', temaGuardado);
    actualizarBotonTema(temaGuardado);

    if (btnDark) {
        btnDark.addEventListener('click', function () {
            const actual = htmlEl.getAttribute('data-bs-theme');
            const nuevo  = actual === 'dark' ? 'light' : 'dark';
            htmlEl.setAttribute('data-bs-theme', nuevo);
            localStorage.setItem('tema', nuevo);
            actualizarBotonTema(nuevo);
        });
    }

    function actualizarBotonTema(tema) {
        if (!btnDark) return;
        btnDark.innerHTML = tema === 'dark'
            ? '<i class="fa-solid fa-sun"></i> <span>Modo Claro</span>'
            : '<i class="fa-solid fa-moon"></i> <span>Modo Oscuro</span>';
    }

    // ── Auto-cierre de alertas flash (5 s) ─────────────────────────
    document.querySelectorAll('.alert.alert-dismissible').forEach(function (alerta) {
        setTimeout(function () {
            try {
                const bsAlert = bootstrap.Alert.getOrCreateInstance(alerta);
                if (bsAlert) bsAlert.close();
            } catch (e) { /* silencioso */ }
        }, 5000);
    });

    // ── Confirmación de eliminación — formularios POST con CSRF ─────
    document.querySelectorAll('.form-eliminar').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            const msg = form.dataset.mensaje || '¿Está seguro de eliminar este registro?';
            if (confirm(msg + '\n\nEsta acción no se puede deshacer.')) {
                form.submit();
            }
        });
    });

    // Legacy: botones de confirmación sin formulario (compatibilidad)
    document.querySelectorAll('.btn-confirmar-eliminar').forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            if (!confirm(btn.dataset.mensaje || '¿Está seguro?')) e.preventDefault();
        });
    });

    // ── Preview de foto antes de subir ─────────────────────────────
    const inputFoto   = document.getElementById('inputFoto');
    const previewFoto = document.getElementById('previewFoto');
    if (inputFoto && previewFoto) {
        inputFoto.addEventListener('change', function () {
            const file = this.files[0];
            if (!file) return;
            const maxMB = 5;
            if (file.size > maxMB * 1024 * 1024) {
                alert('La imagen supera los ' + maxMB + ' MB permitidos.');
                this.value = '';
                return;
            }
            const reader = new FileReader();
            reader.onload = function (e) { previewFoto.src = e.target.result; };
            reader.readAsDataURL(file);
        });
    }

    // ── Buscador en vivo dentro de tablas (data-search-input) ──────
    document.querySelectorAll('[data-search-input]').forEach(function (input) {
        input.addEventListener('keyup', function () {
            const tabla  = document.querySelector(input.dataset.searchInput);
            if (!tabla) return;
            const filtro = input.value.toLowerCase();
            tabla.querySelectorAll('tbody tr').forEach(function (fila) {
                fila.style.display = fila.textContent.toLowerCase().includes(filtro) ? '' : 'none';
            });
        });
    });

    // ── Animación de entrada para tarjetas stat ─────────────────────
    const statCards = document.querySelectorAll('.stat-card');
    if ('IntersectionObserver' in window) {
        const io = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.style.animationPlayState = 'running';
                    io.unobserve(entry.target);
                }
            });
        }, { threshold: 0.15 });
        statCards.forEach(function (c) {
            c.style.animationPlayState = 'paused';
            io.observe(c);
        });
    }
});
