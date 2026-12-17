<?php
// delete_all.php
// Cancella TUTTI i dipendenti dalla tabella employees.
// Richiede login.

require_once "auth.php";
requireLogin();
require_once "config.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: index.php");
    exit;
}

$sql = "DELETE FROM `" . DB_PREFIX . "employees`";
if (mysqli_query($link, $sql)) {
    $deleted = mysqli_affected_rows($link);
    header("Location: index.php?deleted=" . (int) $deleted);
} else {
    header("Location: index.php?delete_error=1");
}

mysqli_close($link);
exit;
