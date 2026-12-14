<?php
// Front controller: hands the request to Vendor\AuthController::logout().
require __DIR__ . '/../app/bootstrap.php';

(new App\Controllers\Vendor\AuthController())->logout();
