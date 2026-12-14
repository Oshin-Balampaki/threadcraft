<?php
// Front controller: hands the request to Vendor\ProfileController::edit().
require __DIR__ . '/../app/bootstrap.php';

(new App\Controllers\Vendor\ProfileController())->edit();
