<?php
// Vendor logout - unsets only the vendor session variables.
require_once __DIR__ . '/../includes/functions.php';

unset($_SESSION['vendor_id'], $_SESSION['vendor_name']);
session_regenerate_id(true);
flash('info', 'You have been logged out of the vendor area.');
redirect('vendor/login.php');
