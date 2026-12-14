<?php
// Front controller: hands the request to Admin\AuthController::login().
require __DIR__ . '/../app/bootstrap.php';

(new App\Controllers\Admin\AuthController())->login();
