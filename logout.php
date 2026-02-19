<?php
// ====================================================================
// --- FILE: logout.php ---
// DESCRIPTION:
// This script logs the user out by destroying their session and
// redirecting them to the login page.
// ====================================================================

// Start the session
session_start();
 
// Unset all of the session variables
$_SESSION = array();
 
// Destroy the session.
session_destroy();
 
// Redirect to the login page
// The 'login.php' path is relative to the root directory where this file will be placed.
header("location: index.php");
exit;
?>
