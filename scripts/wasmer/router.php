<?php

/*
 * Router for the PHP built-in web server on Wasmer Edge.
 *
 * The server sends each request to this file. The file returns false for
 * existing public files, so that the server sends them as static assets.
 * The file sends all other requests to the Laravel front controller.
 *
 * The package file system can be read-only. If the storage directory is not
 * writable, this file moves Laravel storage to a temporary directory.
 */

$publicPath = __DIR__.'/public';

$uri = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/');

if ($uri !== '/' && ! str_contains($uri, '..') && is_file($publicPath.$uri)) {
    // Vite assets have a content hash in the file name, so a browser can keep
    // them for one year. stage.sh writes a gzip copy of each text asset. Send
    // that copy to a browser that accepts gzip, so the download is smaller.
    if (str_starts_with($uri, '/build/')) {
        $types = [
            'js' => 'text/javascript; charset=utf-8',
            'css' => 'text/css; charset=utf-8',
            'svg' => 'image/svg+xml',
            'json' => 'application/json',
            'woff2' => 'font/woff2',
        ];
        $extension = strtolower(pathinfo($uri, PATHINFO_EXTENSION));
        $file = $publicPath.$uri;
        $gzip = str_contains($_SERVER['HTTP_ACCEPT_ENCODING'] ?? '', 'gzip') && is_file($file.'.gz');

        if (isset($types[$extension])) {
            header('Content-Type: '.$types[$extension]);
            header('Cache-Control: public, max-age=31536000, immutable');
            header('Vary: Accept-Encoding');

            if ($gzip) {
                $file .= '.gz';
                header('Content-Encoding: gzip');
            }

            header('Content-Length: '.filesize($file));
            readfile($file);

            return true;
        }
    }

    return false;
}

if (! isset($_SERVER['LARAVEL_STORAGE_PATH']) && ! is_writable(__DIR__.'/storage/framework')) {
    $storagePath = sys_get_temp_dir().'/itera-storage';

    foreach (['app/private', 'app/public', 'framework/cache/data', 'framework/sessions', 'framework/views', 'logs'] as $directory) {
        if (! is_dir($storagePath.'/'.$directory)) {
            @mkdir($storagePath.'/'.$directory, 0755, true);
        }
    }

    $_SERVER['LARAVEL_STORAGE_PATH'] = $storagePath;
}

$_SERVER['SCRIPT_FILENAME'] = $publicPath.'/index.php';
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['PHP_SELF'] = '/index.php';

require $publicPath.'/index.php';
