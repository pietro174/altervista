<?php
require_once "config.php";

/**
 * Returns true if the user is logged in.
 */
function isLoggedIn(): bool {
    return isset($_SESSION['user_id']) && isset($_SESSION['username']);
}

/**
 * Counts how many users are registered in the database.
 */
function countUsers(): int {
    global $link;
    $stmt = mysqli_prepare($link, "SELECT COUNT(*) FROM `" . DB_PREFIX . "users`");
    if (!$stmt) {
        return 0;
    }
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_array($result);
    mysqli_stmt_close($stmt);
    return (int) ($row ? $row[0] : 0);
}

/**
 * Forces the user to log in.
 * If no users are registered yet (first access), redirects to register.php,
 * otherwise redirects to login.php.
 */
function requireLogin(): int {
    if (!isLoggedIn()) {
        if (countUsers() === 0) {
            header("Location: register.php");
        } else {
            header("Location: login.php");
        }
        exit();
    }
    return (int) $_SESSION['user_id'];
}

/**
 * Logs the user in by setting session variables.
 */
function doLogin(int $userId, string $username): void {
    $_SESSION['user_id'] = $userId;
    $_SESSION['username'] = $username;
}

/**
 * Logs the user out by destroying the session.
 */
function doLogout(): void {
    $_SESSION = [];
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    session_destroy();
}

?>
