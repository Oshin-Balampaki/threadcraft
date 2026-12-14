<?php
// Customer logout - clears the customer session variables and rotates the session id.
require_once __DIR__ . '/includes/functions.php';

unset($_SESSION['user_id'], $_SESSION['user_name'], $_SESSION['last_orders']);
session_regenerate_id(true);
flash('info', 'You have been logged out.');
redirect('index.php');
