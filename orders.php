<?php
// Front controller: hands the request to CustomerController::orders().
require __DIR__ . '/app/bootstrap.php';

(new App\Controllers\CustomerController())->orders();
