<?php
// Front controller: hands the request to Vendor\AuthController::login().
require __DIR__ . '/../app/bootstrap.php';

(new App\Controllers\Vendor\AuthController())->login();
