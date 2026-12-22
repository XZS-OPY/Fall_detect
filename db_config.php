<?php
// Credentials must be injected by the deployment environment.
function fall_db_config(): array
{
    $user = getenv('FALL_DB_USER');
    $pass = getenv('FALL_DB_PASSWORD');
    $port = getenv('FALL_DB_PORT');
    if ($user === false || $user === '' || strtolower($user) === 'root' ||
        $pass === false || $pass === '') {
        throw new RuntimeException('Database credentials are not configured.');
    }
    $port = $port === false || $port === '' ? 3306 : filter_var($port, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1, 'max_range' => 65535]
    ]);
    if ($port === false) {
        throw new RuntimeException('Invalid database port.');
    }
    return [
        'host' => getenv('FALL_DB_HOST') ?: '127.0.0.1',
        'port' => $port,
        'user' => $user,
        'pass' => $pass,
        'dbname' => getenv('FALL_DB_NAME') ?: 'fall_detect',
    ];
}
