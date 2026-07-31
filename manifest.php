<?php
/**
 * EFI — manifest.json dinámico
 * Genera el Web App Manifest con el nombre de la institución desde la BD.
 */
require_once __DIR__ . '/config/config.php';

$config = obtenerConfiguracion();
$nombre = $config['nombre_institucion'] ?? 'Escuelita de Fútbol';
$base   = rtrim(BASE_URL, '/');

$manifest = [
    'name'             => $nombre,
    'short_name'       => $nombre,
    'description'      => 'Sistema de gestión de ' . $nombre . '. Consultá cuotas, alumnos y pagos.',
    'start_url'        => $base . '/portal/',
    'scope'            => $base . '/',
    'display'          => 'standalone',
    'orientation'      => 'portrait',
    'background_color' => '#1565c0',
    'theme_color'      => '#1565c0',
    'lang'             => 'es',
    'dir'              => 'ltr',
    'categories'       => ['education', 'sports'],
    'icons'            => [
        [
            'src'     => $base . '/assets/icons/icon-192x192.png',
            'sizes'   => '192x192',
            'type'    => 'image/png',
            'purpose' => 'any',
        ],
        [
            'src'     => $base . '/assets/icons/icon-512x512.png',
            'sizes'   => '512x512',
            'type'    => 'image/png',
            'purpose' => 'any',
        ],
        [
            'src'     => $base . '/assets/icons/maskable-icon-512x512.png',
            'sizes'   => '512x512',
            'type'    => 'image/png',
            'purpose' => 'maskable',
        ],
    ],
    'shortcuts' => [
        [
            'name'        => 'Portal del Tutor',
            'short_name'  => 'Portal',
            'description' => 'Accedé al portal de tutores y cuotas',
            'url'         => $base . '/portal/',
            'icons'       => [['src' => $base . '/assets/icons/icon-192x192.png', 'sizes' => '192x192']],
        ],
        [
            'name'        => 'Panel de Administración',
            'short_name'  => 'Admin',
            'description' => 'Accedé al panel administrativo',
            'url'         => $base . '/dashboard',
            'icons'       => [['src' => $base . '/assets/icons/icon-192x192.png', 'sizes' => '192x192']],
        ],
    ],
];

header('Content-Type: application/manifest+json; charset=utf-8');
header('Cache-Control: public, max-age=3600');
echo json_encode($manifest, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
