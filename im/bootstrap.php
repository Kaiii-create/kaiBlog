<?php

define('IM_ROOT_PATH', dirname(__DIR__));

if (!defined('APP_PATH')) {
    define('APP_PATH', IM_ROOT_PATH . '/application/');
}
if (!defined('ROOT_PATH')) {
    define('ROOT_PATH', IM_ROOT_PATH . '/');
}

require IM_ROOT_PATH . '/thinkphp/base.php';
require IM_ROOT_PATH . '/application/common.php';

\think\Config::set(require APP_PATH . 'config.php');
\think\Config::set(require APP_PATH . 'database.php', 'database');
\think\Config::set(require APP_PATH . 'route.php', 'route');
\think\Config::set(require APP_PATH . 'tags.php', 'tags');

if (!function_exists('im_build_class_map')) {
    function im_build_class_map($rootDir)
    {
        $classMap = array();
        if (!is_dir($rootDir)) {
            return $classMap;
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($rootDir, RecursiveDirectoryIterator::SKIP_DOTS)
        );

        foreach ($iterator as $fileInfo) {
            if (!$fileInfo->isFile()) {
                continue;
            }
            if (strtolower($fileInfo->getExtension()) !== 'php') {
                continue;
            }

            $className = $fileInfo->getBasename('.php');
            if (!isset($classMap[$className])) {
                $classMap[$className] = $fileInfo->getPathname();
            }
        }

        return $classMap;
    }
}

if (!function_exists('im_class_map')) {
    function im_class_map()
    {
        static $classMap = null;
        if ($classMap === null) {
            $classMap = im_build_class_map(__DIR__ . '/src');
        }

        return $classMap;
    }
}

spl_autoload_register(function ($className) {
    $classMap = im_class_map();
    if (!isset($classMap[$className])) {
        return;
    }

    require_once $classMap[$className];
});
