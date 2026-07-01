<?php
declare(strict_types=1);

const APP_NAME = 'StockFlow';
define('APP_ROOT', dirname(__DIR__));

$envBaseUrl = getenv('STOCKFLOW_BASE_URL');
define('APP_URL', $envBaseUrl !== false && $envBaseUrl !== ''
    ? rtrim($envBaseUrl, '/')
    : '/' . basename(APP_ROOT));

const DB_HOST = 'localhost';
const DB_NAME = 'stockflow_db';
const DB_USER = 'root';
const DB_PASS = '';
const DB_CHARSET = 'utf8mb4';
