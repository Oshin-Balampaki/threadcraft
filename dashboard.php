<?php
// Front controller: hands the request to CustomerController::dashboard().
require __DIR__ . '/app/bootstrap.php';

(new App\Controllers\CustomerController())->dashboard();
