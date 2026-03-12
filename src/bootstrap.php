<?php

session_start();

require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/helpers.php';

$config = require __DIR__ . '/config.php';

$database = new Database(
    $config['db_host'],
    $config['db_name'],
    $config['db_user'],
    $config['db_password']
);
$database->initializeSchema();