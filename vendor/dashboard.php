<?php
// Front controller: hands the request to Vendor\DashboardController::index().
require __DIR__ . '/../app/bootstrap.php';

(new App\Controllers\Vendor\DashboardController())->index();
