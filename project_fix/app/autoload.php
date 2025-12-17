<?php
spl_autoload_register(function($class){
    $prefix = 'App\\';
    $base_dir = __DIR__ . '/';
    if (strncmp($class, $prefix, strlen($prefix)) !== 0) return;
    $relative = substr($class, strlen($prefix));
    $file = $base_dir . str_replace('\\','/',$relative) . '.php';
    if (file_exists($file)) require $file;
    else echo "AUTOLOAD: file not found -> $file";
});