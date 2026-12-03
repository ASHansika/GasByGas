<?php

define('DB_HOST', 'sql310.infinityfree.com');
define('DB_USER', 'if0_43594684');
define('DB_PASSWORD', 'Tajin12kumara');
define('DB_NAME', 'if0_43594684_gasbygas');

$conn = new mysqli(DB_HOST, DB_USER, DB_PASSWORD, DB_NAME);

if ($conn->connect_error) {
    die("Database connection failed.");
}

$conn->set_charset("utf8mb4");

?>