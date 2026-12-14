<?php
// Front controller: hands the request to AuthController::login().
require __DIR__ . '/app/bootstrap.php';

(new App\Controllers\AuthController())->login();
