<?php

$publicPath = __DIR__.'/public';

$uri = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '');

// Se o arquivo existir dentro de public/, deixa o servidor embutido servir direto
if ($uri !== '/' && file_exists($publicPath.$uri)) {
    return false;
}

// Todo o resto passa pelo index.php (Laravel)
require_once $publicPath.'/index.php';
