<?php
// Central init for STGO Joven
require_once __DIR__ . '/security.php';

// Start session and set security headers
start_secure_session();
send_security_headers();

// Load DB connection convenience
require_once __DIR__ . '/../Config/Conexión.php';

// Define a base URL constant (adjust if deployed under a subpath)
if (!defined('BASE_URL')) {
  $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
  $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
  $scriptDir = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
  define('BASE_URL', $protocol . '://' . $host . $scriptDir . '/');
}
