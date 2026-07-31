<?php
require_once __DIR__ . '/config/config.php';
$config = obtenerConfiguracion();
$nombre = htmlspecialchars($config['nombre_institucion'] ?? 'Escuelita de Fútbol');
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Sin conexión — <?= $nombre ?></title>
<link rel="manifest" href="<?= BASE_URL ?>manifest.php">
<meta name="theme-color" content="#1565c0">
<style>
  @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap');
  *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
  :root {
    --blue:    #1565c0;
    --blue-dk: #0d47a1;
    --gold:    #c9a227;
    --bg:      #f0f4fa;
    --text:    #1a2733;
    --muted:   #64748b;
  }
  html, body {
    height: 100%;
    font-family: 'Inter', system-ui, sans-serif;
    background: var(--bg);
    color: var(--text);
    -webkit-font-smoothing: antialiased;
  }
  body {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    min-height: 100vh;
    padding: 24px 16px;
    background: radial-gradient(circle at 20% 10%, #1e3a8a 0%, #0d47a1 40%, #1565c0 70%, #0f172a 100%);
  }

  .card {
    background: rgba(255,255,255,0.96);
    backdrop-filter: blur(20px);
    -webkit-backdrop-filter: blur(20px);
    border-radius: 28px;
    padding: 48px 40px;
    max-width: 480px;
    width: 100%;
    text-align: center;
    box-shadow: 0 32px 64px rgba(0,0,0,0.35);
    border: 1px solid rgba(255,255,255,0.5);
    animation: floatUp 0.6s cubic-bezier(0.16,1,0.3,1);
  }
  @keyframes floatUp {
    from { opacity:0; transform: translateY(24px); }
    to   { opacity:1; transform: translateY(0); }
  }

  .icon-wrapper {
    width: 100px;
    height: 100px;
    margin: 0 auto 24px;
    position: relative;
  }
  .icon-wrapper img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    border-radius: 50%;
    border: 4px solid #e3f2fd;
    box-shadow: 0 8px 24px rgba(21,101,192,0.2);
  }
  .icon-wrapper .badge-offline {
    position: absolute;
    bottom: 0; right: 0;
    width: 32px; height: 32px;
    background: #ef4444;
    border-radius: 50%;
    border: 3px solid white;
    display: flex; align-items: center; justify-content: center;
    font-size: 14px; color: white;
  }

  .wifi-anim {
    width: 80px;
    height: 80px;
    margin: 0 auto 24px;
    position: relative;
    display: flex;
    align-items: center;
    justify-content: center;
  }
  .wifi-anim svg {
    width: 80px;
    height: 80px;
    animation: pulse 2s ease-in-out infinite;
  }
  @keyframes pulse {
    0%, 100% { opacity: 1; transform: scale(1); }
    50%       { opacity: 0.6; transform: scale(0.95); }
  }

  h1 {
    font-size: 22px;
    font-weight: 800;
    color: var(--text);
    margin-bottom: 10px;
    line-height: 1.2;
  }
  p {
    color: var(--muted);
    font-size: 15px;
    line-height: 1.6;
    margin-bottom: 8px;
  }

  .divider { width: 40px; height: 3px; background: var(--blue); border-radius: 4px; margin: 20px auto; }

  .tips {
    background: #f0f4fa;
    border-radius: 14px;
    padding: 16px 20px;
    margin: 20px 0;
    text-align: left;
  }
  .tips-title {
    font-size: 12px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 1px;
    color: var(--blue);
    margin-bottom: 10px;
  }
  .tip {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    margin-bottom: 8px;
    font-size: 13px;
    color: var(--muted);
  }
  .tip:last-child { margin-bottom: 0; }
  .tip-icon { font-size: 16px; flex-shrink: 0; margin-top: 1px; }

  .btn-retry {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    width: 100%;
    padding: 14px 24px;
    background: linear-gradient(135deg, #1565c0 0%, #1e88e5 100%);
    color: white;
    font-family: inherit;
    font-size: 15px;
    font-weight: 700;
    border: none;
    border-radius: 14px;
    cursor: pointer;
    text-decoration: none;
    box-shadow: 0 8px 24px rgba(21,101,192,0.35);
    transition: all 0.25s ease;
    margin-top: 8px;
  }
  .btn-retry:hover {
    transform: translateY(-2px);
    box-shadow: 0 12px 28px rgba(21,101,192,0.45);
  }
  .btn-retry:active { transform: translateY(0); }
  .btn-retry.spinning .retry-icon { animation: spin 1s linear infinite; }
  @keyframes spin { to { transform: rotate(360deg); } }

  .footer-note {
    margin-top: 24px;
    font-size: 12px;
    color: rgba(255,255,255,0.55);
    text-align: center;
  }

  @media (max-width: 480px) {
    .card { padding: 36px 24px; border-radius: 22px; }
    h1 { font-size: 20px; }
  }
</style>
</head>
<body>

<div class="card">

  <?php if (!empty($config['logo'])): ?>
    <div class="icon-wrapper">
      <img src="<?= URL_UPLOADS_LOGO . htmlspecialchars($config['logo']) ?>" alt="Logo">
      <div class="badge-offline">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" width="14" height="14">
          <line x1="1" y1="1" x2="23" y2="23"/>
          <path d="M16.72 11.06A10.94 10.94 0 0 1 19 12.55M5 12.55a10.94 10.94 0 0 1 5.17-2.39M10.71 5.05A16 16 0 0 1 22.56 9M1.42 9a15.91 15.91 0 0 1 4.7-2.88M8.53 16.11a6 6 0 0 1 6.95 0M12 20h.01"/>
        </svg>
      </div>
    </div>
  <?php else: ?>
    <div class="wifi-anim">
      <svg viewBox="0 0 24 24" fill="none" stroke="#ef4444" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
        <path d="M1 6s4.5-4 11-4 11 4 11 4"/>
        <path d="M5 10s2.5-2.5 7-2.5S19 10 19 10"/>
        <path d="M8.5 13.5S10 12 12 12s3.5 1.5 3.5 1.5"/>
        <line x1="1" y1="1" x2="23" y2="23" stroke="#ef4444"/>
        <circle cx="12" cy="17" r="1" fill="#ef4444"/>
      </svg>
    </div>
  <?php endif; ?>

  <h1>Sin conexión a internet</h1>
  <p>Para acceder a <strong><?= $nombre ?></strong> necesitás conexión a internet, ya que los datos se guardan en el servidor.</p>

  <div class="divider"></div>

  <div class="tips">
    <div class="tips-title">Qué podés hacer</div>
    <div class="tip">
      <span class="tip-icon">📶</span>
      <span>Verificá que tu WiFi o datos móviles estén activos</span>
    </div>
    <div class="tip">
      <span class="tip-icon">✈️</span>
      <span>Asegurate de no estar en modo avión</span>
    </div>
    <div class="tip">
      <span class="tip-icon">🔄</span>
      <span>Intentá recargar la página una vez que recuperes la señal</span>
    </div>
  </div>

  <button class="btn-retry" id="btnRetry" onclick="retryConnection()">
    <svg class="retry-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" width="18" height="18">
      <polyline points="23 4 23 10 17 10"/>
      <path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/>
    </svg>
    <span>Reintentar conexión</span>
  </button>
</div>

<p class="footer-note">© <?= date('Y') ?> <?= $nombre ?></p>

<script>
function retryConnection() {
    const btn = document.getElementById('btnRetry');
    btn.classList.add('spinning');
    btn.querySelector('span').textContent = 'Verificando conexión…';
    btn.disabled = true;

    // Hacer un fetch real al servidor para verificar conectividad
    fetch(window.location.href, { method: 'HEAD', cache: 'no-store' })
        .then(() => {
            // Tenemos conexión: volver a la página anterior o al inicio
            window.history.length > 1 ? window.history.back() : (window.location.href = '<?= BASE_URL ?>portal/');
        })
        .catch(() => {
            btn.classList.remove('spinning');
            btn.querySelector('span').textContent = 'Sin conexión aún. Intentá de nuevo';
            btn.disabled = false;
        });
}

// Auto-retry cuando el navegador detecte que volvió la conexión
window.addEventListener('online', () => {
    window.history.length > 1 ? window.history.back() : (window.location.href = '<?= BASE_URL ?>portal/');
});
</script>

</body>
</html>
