<?php
/**
 * EFI — Sistema de Gestión de Escuelita de Fútbol
 * Funciones de soporte para PWA e Iconografía
 */

function actualizarIconosPWA() {
    $projectRoot = dirname(__DIR__); // config/ → ESCUELITA/
    $dirIconos   = $projectRoot . '/assets/icons/';
    if (!is_dir($dirIconos)) {
        @mkdir($dirIconos, 0775, true);
    }

    $config   = obtenerConfiguracion();
    $logoFile = $config['logo'] ?? '';
    $rutaLogo = $projectRoot . '/uploads/logo/' . $logoFile;
    $rutaDefault = $projectRoot . '/assets/icons/default-logo.png';

    $srcImg = null;
    if (!empty($logoFile) && file_exists($rutaLogo)) {
        $srcImg = cargarImagenGD($rutaLogo);
    }

    // Si no se puede cargar el logo, usar el default
    if (!$srcImg && file_exists($rutaDefault)) {
        $srcImg = cargarImagenGD($rutaDefault);
    }

    if (!$srcImg) {
        // Crear un canvas de fallback de 512x512 si todo lo demás falla
        $srcImg = imagecreatetruecolor(512, 512);
        $blue = imagecolorallocate($srcImg, 21, 101, 192); // #1565c0
        imagefill($srcImg, 0, 0, $blue);
    }

    // Generar iconos
    $icon192 = redimensionarCuadrado($srcImg, 192);
    $icon512 = redimensionarCuadrado($srcImg, 512);
    $maskable = crearIconoEnmascarable($srcImg, 512, '#1565c0');
    $appleTouch = redimensionarCuadrado($srcImg, 180);

    // Guardar
    imagepng($icon192, $dirIconos . 'icon-192x192.png');
    imagepng($icon512, $dirIconos . 'icon-512x512.png');
    imagepng($maskable, $dirIconos . 'maskable-icon-512x512.png');
    imagepng($appleTouch, $dirIconos . 'apple-touch-icon.png');

    // Liberar memoria
    imagedestroy($srcImg);
    imagedestroy($icon192);
    imagedestroy($icon512);
    imagedestroy($maskable);
    imagedestroy($appleTouch);
}

function cargarImagenGD($ruta) {
    $info = @getimagesize($ruta);
    if (!$info) return false;
    $mime = $info['mime'];
    switch ($mime) {
        case 'image/jpeg':
        case 'image/jpg':
            return @imagecreatefromjpeg($ruta);
        case 'image/png':
            return @imagecreatefrompng($ruta);
        case 'image/webp':
            return @imagecreatefromwebp($ruta);
        default:
            return false;
    }
}

function redimensionarCuadrado($srcImg, $targetSize) {
    $srcWidth = imagesx($srcImg);
    $srcHeight = imagesy($srcImg);
    
    $dstImg = imagecreatetruecolor($targetSize, $targetSize);
    
    // Preservar transparencia
    imagealphablending($dstImg, false);
    imagesavealpha($dstImg, true);
    
    if ($srcWidth > $srcHeight) {
        $srcX = round(($srcWidth - $srcHeight) / 2);
        $srcY = 0;
        $srcSize = $srcHeight;
    } else {
        $srcX = 0;
        $srcY = round(($srcHeight - $srcWidth) / 2);
        $srcSize = $srcWidth;
    }
    
    imagecopyresampled($dstImg, $srcImg, 0, 0, $srcX, $srcY, $targetSize, $targetSize, $srcSize, $srcSize);
    return $dstImg;
}

function crearIconoEnmascarable($srcImg, $targetSize = 512, $bgColorHex = '#1565c0') {
    $hex = str_replace('#', '', $bgColorHex);
    if (strlen($hex) == 3) {
        $r = hexdec(substr($hex, 0, 1) . substr($hex, 0, 1));
        $g = hexdec(substr($hex, 1, 1) . substr($hex, 1, 1));
        $b = hexdec(substr($hex, 2, 1) . substr($hex, 2, 1));
    } else {
        $r = hexdec(substr($hex, 0, 2));
        $g = hexdec(substr($hex, 2, 2));
        $b = hexdec(substr($hex, 4, 2));
    }
    
    $dstImg = imagecreatetruecolor($targetSize, $targetSize);
    $bgColor = imagecolorallocate($dstImg, $r, $g, $b);
    imagefill($dstImg, 0, 0, $bgColor);
    
    $logoSize = round($targetSize * 0.70); // 70% de espacio seguro
    $resizedLogo = redimensionarCuadrado($srcImg, $logoSize);
    
    $offset = round(($targetSize - $logoSize) / 2);
    
    imagealphablending($dstImg, true);
    imagecopy($dstImg, $resizedLogo, $offset, $offset, 0, 0, $logoSize, $logoSize);
    
    imagedestroy($resizedLogo);
    return $dstImg;
}
