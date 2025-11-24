<?php
// Security helpers for STGO Joven
// Start a session with secure cookie params
function start_secure_session()
{
  if (session_status() === PHP_SESSION_ACTIVE) {
    return;
  }

  $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
  $cookieParams = session_get_cookie_params();

  // Use same lifetime/path/domain but enforce httponly and samesite
  session_set_cookie_params([
    'lifetime' => $cookieParams['lifetime'],
    'path' => $cookieParams['path'],
    'domain' => $cookieParams['domain'],
    'secure' => $secure,
    'httponly' => true,
    'samesite' => 'Lax'
  ]);

  session_start();
}

// Send basic security-related headers (adjust CSP to your needs)
function send_security_headers()
{
  header('X-Frame-Options: SAMEORIGIN');
  header('X-Content-Type-Options: nosniff');
  header('Referrer-Policy: no-referrer-when-downgrade');
  header("Permissions-Policy: geolocation=()");
  // Content-Security-Policy (CSP): ajustar según recursos externos reales.
  // Esta política es intencionalmente permisiva con https: y data: para permitir
  // fuentes externas, CDN y imágenes en data URIs; en producción, restringir al dominio y CDN.
  header("Content-Security-Policy: default-src 'self' https: data:; script-src 'self' 'unsafe-inline' https:; style-src 'self' 'unsafe-inline' https:; img-src 'self' data: https:; font-src 'self' https:;");
}

// Short helper to escape output
function esc($str)
{
  return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

// Redirect to login if not authenticated (helper)
function require_login_redirect()
{
  if (!isset($_SESSION['usuario_id'])) {
    header('Location: auth/login.php');
    exit;
  }
}

// CSRF helpers (basic): store token in session and verify on POST
function generate_csrf_token()
{
  if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
  }
  return $_SESSION['csrf_token'];
}

function verify_csrf_token($token)
{
  if (empty($_SESSION['csrf_token']) || empty($token)) {
    return false;
  }
  return hash_equals($_SESSION['csrf_token'], $token);
}
