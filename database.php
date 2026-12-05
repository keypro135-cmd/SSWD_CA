<?php

// Check that PHP can connect to MySQL.
if (!extension_loaded('mysqli')) {
    http_response_code(500);
    exit('The PHP mysqli extension is not enabled.');
}

// Load the connection settings for this computer.
if (!is_file(__DIR__ . '/config.php')) {
    http_response_code(500);
    exit('config.php is missing.');
}

require __DIR__ . '/config.php';

// Open the connection that index.php uses to load bookings.
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = new mysqli($dbHost, $dbUser, $dbPassword, $dbName, (int) $dbPort);

    // Keep guest names with accents and other characters intact.
    $conn->set_charset('utf8mb4');
} catch (mysqli_sql_exception $exception) {
    http_response_code(500);
    exit('MySQL connection failed. Error code: ' . $exception->getCode() . PHP_EOL);
}
