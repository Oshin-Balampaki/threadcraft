<?php
// Front controller: hands the request to CustomerController::order().
require __DIR__ . '/app/bootstrap.php';

(new App\Controllers\CustomerController())->order();
