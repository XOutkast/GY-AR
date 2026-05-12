<?php
// Sätt tidszon för hela applikationen.
date_default_timezone_set('Europe/Stockholm');

# Läs in .env när filen finns och är läsbar.
if (!function_exists('parseEnvFile')) {
    function parseEnvFile($filePath)
    {
        $values = [];
        if (!is_file($filePath) || !is_readable($filePath)) {
            return $values;
        }

        $lines = file($filePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);    
        if ($lines === false) {
            return $values;
        }

        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '#')) {
                continue;
            }

            $parts = explode('=', $trimmed, 2);
            if (count($parts) !== 2) {
                continue;
            }

            $key = trim($parts[0]);
            $value = trim($parts[1]);
            $value = trim($value, "\"'");
            $values[$key] = $value;
        }

        return $values;
    }
}

# Avgör om koden körs lokalt eller på server.
if (!function_exists('isLocalRuntime')) {
    function isLocalRuntime()
    {
        $forcedEnv = strtolower((string)getenv('APP_ENV'));
        if (in_array($forcedEnv, ['server'], true)) {
            return false;
        }

        if (in_array($forcedEnv, ['local'], true)) {
            return true;
        }

        if ($forcedEnv === '' || $forcedEnv === 'auto') {
            if (PHP_SAPI === 'cli') {
                return true;
            }

            $host = strtolower((string)($_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? ''));
            if ($host === '') {
                return true;
            }

            return $host === 'localhost' || $host === '127.0.0.1' || str_starts_with($host, 'localhost:') || str_starts_with($host, '127.0.0.1:');
        }

        return true;
    }
}

# Hämta värden från miljövariabler eller .env.
if (!function_exists('envOrFileValue')) {
    function envOrFileValue($key, $fileConfig, $default = '')
    {
        $value = getenv($key);
        if ($value !== false && $value !== '') {
            return $value;
        }

        if (isset($fileConfig[$key]) && $fileConfig[$key] !== '') {
            return $fileConfig[$key];
        }

        return $default;
    }
}

# Förbered projektets rot och aktiva miljö.
$projectRoot = dirname(__DIR__, 2);
$isLocal = isLocalRuntime();

# Läs konfiguration från .env och välj rätt prefix.
$fileConfig = parseEnvFile($projectRoot . DIRECTORY_SEPARATOR . '.env');
$dbPrefix = $isLocal ? 'LOCAL_' : 'SERVER_';

# Definiera databasinställningar med fallback till miljövariabler.
define('DB_HOST', envOrFileValue('DB_HOST', $fileConfig, envOrFileValue($dbPrefix . 'DB_HOST', $fileConfig, '')));
define('DB_NAME', envOrFileValue('DB_NAME', $fileConfig, envOrFileValue($dbPrefix . 'DB_NAME', $fileConfig, '')));
define('DB_PORT', envOrFileValue('DB_PORT', $fileConfig, envOrFileValue($dbPrefix . 'DB_PORT', $fileConfig, '')));
define('DB_USER', envOrFileValue('DB_USER', $fileConfig, envOrFileValue($dbPrefix . 'DB_USER', $fileConfig, '')));
define('DB_PASS', envOrFileValue('DB_PASS', $fileConfig, envOrFileValue($dbPrefix . 'DB_PASS', $fileConfig, '')));

# Kräv att de viktigaste värdena finns innan anslutning byggs.
$requiredConfig = ['DB_HOST' => DB_HOST, 'DB_NAME' => DB_NAME, 'DB_USER' => DB_USER,];

$missingKeys = [];
foreach ($requiredConfig as $key => $value) {
    if ($value === '') {
        $missingKeys[] = $key;
    }
}

if (!empty($missingKeys)) {
    error_log('Missing DB config keys in .env: ' . implode(', ', $missingKeys));
    die('Database configuration is incomplete. Check .env values.');
}


try {
    // Skapa PDO-anslutningen med utf8mb4 och hårda felregler.
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
    if (DB_PORT !== '') {
        $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4";
    }

    $pdo = new PDO($dsn, DB_USER, DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false,]);
} catch (PDOException $e) {
    // Logga anslutningsfel och stoppa när databasen inte svarar.
    error_log('DB connection failed: ' . $e->getMessage());
    die('Database connection failed. Please try again later.');
}

// Returnera PDO-anslutning till filer som inkluderar denna.
return $pdo;
?>
