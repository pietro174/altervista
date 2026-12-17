<?php
// Include auth functions and log the user out
require_once "auth.php";
doLogout();

// Redirect to login page
header("Location: login.php");
exit();
