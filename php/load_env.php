<?php
$environmentFile = dirname(__DIR__) . DIRECTORY_SEPARATOR . '.env';
$environmentKeys = [
    'APP_ENV',
    'DB_HOST',
    'DB_USER',
    'DB_PASSWORD',
    'DB_NAME',
    'ADMIN_API_TOKEN'
];

if (is_file($environmentFile) && is_readable($environmentFile)) {
    $environmentLines = file($environmentFile, FILE_IGNORE_NEW_LINES);

    if ($environmentLines === false) {
        error_log('[survey] Unable to read the project environment file.');
    } else {
        foreach ($environmentLines as $lineNumber => $line) {
            if ($lineNumber === 0) {
                $line = preg_replace('/^\xEF\xBB\xBF/', '', $line);
            }
            $line = trim($line);
            if ($line === '' || $line[0] === '#') {
                continue;
            }

            if (strncmp($line, 'export ', 7) === 0) {
                $line = substr($line, 7);
            }

            $separator = strpos($line, '=');
            if ($separator === false) {
                continue;
            }

            $key = trim(substr($line, 0, $separator));
            if (!in_array($key, $environmentKeys, true) || getenv($key) !== false) {
                continue;
            }

            $value = trim(substr($line, $separator + 1));
            $valueLength = strlen($value);
            if (
                $valueLength >= 2 &&
                (($value[0] === '"' && $value[$valueLength - 1] === '"') ||
                    ($value[0] === "'" && $value[$valueLength - 1] === "'"))
            ) {
                $value = substr($value, 1, -1);
            }

            putenv($key . '=' . $value);
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
        }
    }
}