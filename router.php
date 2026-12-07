<?php
declare(strict_types=1);
// Router for the PHP development server. Only front controller and public assets are served.
$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/');
if ($path === '/' || $path === '/index.php') {
    require __DIR__ . '/index.php';
    return true;
}
$asset = str_contains($path, chr(0)) ? false : realpath(__DIR__ . $path);
if ($asset && str_starts_with($asset, realpath(__DIR__ . '/public') . DIRECTORY_SEPARATOR)
    && is_file($asset) && in_array(strtolower(pathinfo($asset, PATHINFO_EXTENSION)), ['css','js','png','svg','webp','jpg','jpeg','woff','woff2','ico'], true)) {
    return false;
}
http_response_code(404);
echo 'Page introuvable.';
