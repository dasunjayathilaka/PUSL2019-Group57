<?php


define('DB_HOST', '127.0.0.1');
define('DB_PORT', 3306);
define('DB_NAME', 'ai_freelance_platform');
define('DB_USER', 'root');
define('DB_PASS', '');

define('APP_NAME', 'AI Freelance Hub');
define('CURRENCY', '$');

// Work out the URL path of the project folder so links work no matter
// what the folder inside htdocs is called (e.g. /ai-freelance-platform).
$projectRoot = str_replace('\\', '/', realpath(__DIR__ . '/..'));
$docRoot     = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '');
$basePath    = ($docRoot !== '' && strpos($projectRoot, $docRoot) === 0)
    ? substr($projectRoot, strlen($docRoot))
    : '';
define('BASE_URL', rtrim($basePath, '/'));

date_default_timezone_set('Asia/Colombo');
