<?php
// Load local .env file if present (for local development)
$envFile = __DIR__ . '/../.env';
if (!is_file($envFile)) {
    $envFile = __DIR__ . '/.env';
}
if (is_file($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
            continue;
        }
        list($k, $v) = explode('=', $line, 2);
        $k = trim($k);
        $v = trim($v, " \t\n\r\0\x0B\"'");
        if ($k !== '' && getenv($k) === false) {
            putenv("{$k}={$v}");
            $_ENV[$k] = $v;
        }
    }
}

$dev_data = array('id'=>'-1','firstname'=>'Developer','lastname'=>'','username'=>'dev_oretnom','password'=>'5da283a2d990e8d8512cf967df5bc0d0','last_login'=>'','date_updated'=>'','date_added'=>'');

if (!defined('base_url')) {
    $envUrl = getenv('BASE_URL') ?: getenv('RENDER_EXTERNAL_URL');
    if (!empty($envUrl)) {
        $computedBaseUrl = rtrim($envUrl, '/') . '/';
    } elseif (!empty($_SERVER['HTTP_HOST'])) {
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');
        $scheme = $isHttps ? 'https' : 'http';
        $computedBaseUrl = $scheme . '://' . $_SERVER['HTTP_HOST'] . '/';
    } else {
        $computedBaseUrl = 'http://localhost/';
    }
    define('base_url', $computedBaseUrl);
}

if (!defined('base_app')) define('base_app', str_replace('\\', '/', __DIR__) . '/');

// Cloudflare D1 configuration (set via Render environment variables or local .env)
if (!defined('CF_ACCOUNT_ID')) define('CF_ACCOUNT_ID', getenv('CF_ACCOUNT_ID') ?: '');
if (!defined('CF_DATABASE_ID')) define('CF_DATABASE_ID', getenv('CF_DATABASE_ID') ?: '');
if (!defined('CF_API_TOKEN')) define('CF_API_TOKEN', getenv('CF_API_TOKEN') ?: '');

// Legacy constants kept defined for compatibility
if (!defined('DB_SERVER')) define('DB_SERVER', 'cloudflare-d1');
if (!defined('DB_USERNAME')) define('DB_USERNAME', '');
if (!defined('DB_PASSWORD')) define('DB_PASSWORD', '');
if (!defined('DB_NAME')) define('DB_NAME', getenv('CF_DATABASE_NAME') ?: 'acms');
?>
