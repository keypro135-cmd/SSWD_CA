<?php

// Here we connect to the database
// First check that PHP can work with MySQL
if (!extension_loaded('mysqli')) {
    http_response_code(500);
    exit('The PHP mysqli extension is not enabled.');
}

// Check that the settings file is there
if (!is_file(__DIR__ . '/config.php')) {
    http_response_code(500);
    exit('config.php is missing.');
}

// Load the settings for this computer
require __DIR__ . '/config.php';

// Open the connection, the pages use it as $conn
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = new mysqli($dbHost, $dbUser, $dbPassword, $dbName, (int) $dbPort);

    // So that names with special letters are saved correctly
    $conn->set_charset('utf8mb4');
} catch (mysqli_sql_exception $exception) {
    http_response_code(500);
    exit('MySQL connection failed. Error code: ' . $exception->getCode() . PHP_EOL);
}
