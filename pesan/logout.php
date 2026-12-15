<?php
require_once 'session_config.php';

$_SESSION = array();

// Also clear the actual cookie in the browser, not just the server-side
// session data. Without this, an empty session cookie still hangs around.
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

session_destroy();
header("Location: login.php");
exit;
?>
