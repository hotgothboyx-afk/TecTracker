<?php
/**
 * Database Connection File (db.php)
 * 
 * TEC Department Certification Tracker
 * Prince George's Community College
 * 
 * This file establishes the connection to the PostgreSQL database
 * using PDO (PHP Data Objects) for secure database interactions.
 * All database credentials are loaded from environment variables.
 */

/* ---- Load database connection parameters from environment ---- */
$db_url = getenv('DATABASE_URL');

/* ---- Parse the DATABASE_URL into its components ---- */
$db_parts = parse_url($db_url);

$host = $db_parts['host'];
$port = isset($db_parts['port']) ? $db_parts['port'] : 5432;
$dbname = ltrim($db_parts['path'], '/');
$user = $db_parts['user'];
$pass = $db_parts['pass'];

/* ---- Parse query string for additional options like sslmode ---- */
$query_params = [];
if (isset($db_parts['query'])) {
    parse_str($db_parts['query'], $query_params);
}
$sslmode = $query_params['sslmode'] ?? 'disable';

/* ---- Create PDO connection string (DSN) ---- */
$dsn = "pgsql:host=$host;port=$port;dbname=$dbname;sslmode=$sslmode";

try {
    /**
     * Establish database connection using PDO
     * - ERRMODE_EXCEPTION: Throws exceptions on errors for proper error handling
     * - FETCH_ASSOC: Returns results as associative arrays by default
     */
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $e) {
    /* ---- Display error and stop execution if connection fails ---- */
    die("Database connection failed: " . $e->getMessage());
}
?>
