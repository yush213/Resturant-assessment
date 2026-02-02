<?php
/**
 * Logout Page
 * Handles user logout
 */

session_start();
session_destroy();
header('Location: login.php');
exit;
