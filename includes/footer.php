            </div><!-- /.page-content -->
        </div><!-- /.main-content -->
    </div><!-- /.app-wrapper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
    <script src="<?= BASE_URL ?>assets/js/script.js"></script>

    <!-- PWA: Banner de instalación (solo aparece si el navegador lo soporta) -->
    <div id="pwaInstallBanner" style="
        display:none; position:fixed; bottom:20px; left:50%; transform:translateX(-50%);
        background:linear-gradient(135deg,#1565c0,#1e88e5); color:#fff;
        border-radius:16px; padding:14px 20px; box-shadow:0 8px 32px rgba(21,101,192,.45);
        z-index:9999; font-family:inherit; max-width:calc(100vw - 32px); width:400px;
        display:none; align-items:center; gap:14px; animation:slideUp .4s ease;">
        <img src="<?= BASE_URL ?>assets/icons/icon-192x192.png" width="44" height="44" style="border-radius:10px;flex-shrink:0;" alt="">
        <div style="flex:1;min-width:0;">
            <div style="font-weight:700;font-size:14px;line-height:1.2;">Instalá la app</div>
            <div style="font-size:12px;opacity:.85;margin-top:2px;">Accedé más rápido sin abrir el navegador</div>
        </div>
        <button id="pwaInstallBtn" style="background:rgba(255,255,255,.25);border:1px solid rgba(255,255,255,.4);color:#fff;font-size:13px;font-weight:700;padding:8px 16px;border-radius:10px;cursor:pointer;white-space:nowrap;flex-shrink:0;">
            Instalar
        </button>
        <button id="pwaInstallDismiss" style="background:none;border:none;color:rgba(255,255,255,.6);cursor:pointer;font-size:20px;line-height:1;padding:0 2px;flex-shrink:0;">×</button>
    </div>
    <style>
        @keyframes slideUp { from{opacity:0;transform:translateX(-50%) translateY(16px)} to{opacity:1;transform:translateX(-50%) translateY(0)} }
    </style>

    <!-- Registro del Service Worker + lógica de instalación -->
    <script>
    (function() {
        // Registrar Service Worker
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('<?= BASE_URL ?>sw.js', { scope: '<?= BASE_URL ?>' })
                    .then(reg => console.log('[PWA] SW registrado:', reg.scope))
                    .catch(err => console.warn('[PWA] SW error:', err));
            });
        }

        // Banner de instalación
        let deferredPrompt;
        const banner = document.getElementById('pwaInstallBanner');
        const btnInstall = document.getElementById('pwaInstallBtn');
        const btnDismiss = document.getElementById('pwaInstallDismiss');

        window.addEventListener('beforeinstallprompt', e => {
            e.preventDefault();
            deferredPrompt = e;
            // Mostrar solo si el usuario no lo descartó antes
            if (!sessionStorage.getItem('pwa_dismissed')) {
                setTimeout(() => { banner.style.display = 'flex'; }, 3000);
            }
        });

        if (btnInstall) {
            btnInstall.addEventListener('click', async () => {
                banner.style.display = 'none';
                if (!deferredPrompt) return;
                deferredPrompt.prompt();
                const { outcome } = await deferredPrompt.userChoice;
                console.log('[PWA] Instalación:', outcome);
                deferredPrompt = null;
            });
        }

        if (btnDismiss) {
            btnDismiss.addEventListener('click', () => {
                banner.style.display = 'none';
                sessionStorage.setItem('pwa_dismissed', '1');
            });
        }
    })();
    </script>
</body>
</html>

