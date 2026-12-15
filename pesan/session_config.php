<?php
// ==========================================================================
// session_config.php
// Centralized, hardened session bootstrap. Every protected admin page
// includes THIS instead of calling session_start() directly, so all of
// them automatically get the same secure cookie settings and idle timeout,
// instead of each file having to remember to configure this itself.
// ==========================================================================

// Cookie params must be set BEFORE session_start() - PHP locks them in
// once the session actually begins.
session_set_cookie_params([
    'lifetime' => 0,        // cookie disappears when the browser is closed
    'path'     => '/',
    'httponly' => true,     // blocks JavaScript (document.cookie) from reading this cookie,
                             // so an XSS bug elsewhere on the site can't steal the admin session
    'samesite' => 'Lax',    // stops the cookie being sent on most cross-site requests,
                             // which is what makes CSRF attacks against the dashboard possible
    'secure'   => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off', // only sent over HTTPS, if the site is served over HTTPS
]);

session_start();

// --------------------------------------------------------------------
// Idle timeout: if the admin walks away from the dashboard and leaves it
// open, force a fresh login after 30 minutes of inactivity. This is a
// deliberately simple check (one timestamp in the session) rather than
// anything more elaborate, since a single admin dashboard doesn't need
// more than that.
// --------------------------------------------------------------------
$idle_timeout_seconds = 1800; // 30 minutes

if (isset($_SESSION['admin_logged_in']) && isset($_SESSION['last_activity'])) {
    if ((time() - $_SESSION['last_activity']) > $idle_timeout_seconds) {
        $_SESSION = [];
        session_destroy();
        header("Location: login.php?timeout=1");
        exit;
    }
}

$_SESSION['last_activity'] = time();
?>
