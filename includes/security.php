<?php
declare(strict_types=1);

/**
 * OWASP A05: Security Misconfiguration
 * - secure session cookie flags
 * - basic security headers
 */
function startSecureSession(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) return;

    // NOTE: set true if you are serving over HTTPS
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => $isHttps,       // true in production (HTTPS)
        'httponly' => true,
        'samesite' => 'Lax'
    ]);

    session_start();

    // Regenerate once per session
    if (empty($_SESSION['_regen'])) {
        session_regenerate_id(true);
        $_SESSION['_regen'] = 1;
    }
}

function sendSecurityHeaders(): void
{
    header('X-Frame-Options: DENY');                 // clickjacking protection
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: no-referrer');
    header('Permissions-Policy: geolocation=()');

    // Simple CSP (safe default)
    header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline';");
}

function h(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}