<?php
// logout.php - securely log the user out and redirect to index.php
session_start();

// Unset all session variables
$_SESSION = [];

// If there's a session cookie, delete it (best practice)
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

// Destroy the session data on the server
session_destroy();

// Regenerate a new clean session id (prevent fixation)
session_start();
session_regenerate_id(true);
session_destroy();

// Redirect back to login page
header("Location: index.php");
exit();
?>
