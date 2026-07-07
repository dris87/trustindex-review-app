<?php

/*
 * Router for PHP's built-in web server (`php -S`).
 *
 * The built-in server has no front-controller rewrite like Nginx/Apache, so we
 * emulate it: existing static files under public/ are served as-is, everything
 * else is dispatched through Symfony's front controller (public/index.php).
 *
 * This is used only for the Docker/dev web server — production would sit behind
 * a real web server with proper rewrite rules.
 */

$uri = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
$file = __DIR__.$uri;

// Returning false tells the built-in server to serve the file itself.
if ('/' !== $uri && is_file($file)) {
    return false;
}

$_SERVER['SCRIPT_NAME'] = '/index.php';
require __DIR__.'/index.php';
