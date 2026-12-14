<?php
require_once __DIR__ . '/../includes/functions.php';

unset($_SESSION['admin_id'], $_SESSION['admin_name']);
session_regenerate_id(true);
flash('info', 'You have been logged out of the admin area.');
redirect('admin/login.php');
