<?php
// Front controller: hands the request to Vendor\AuthController::register().
require __DIR__ . '/../app/bootstrap.php';

(new App\Controllers\Vendor\AuthController())->register();
