<?php
// Front controller: hands the request to CustomerController::profile().
require __DIR__ . '/app/bootstrap.php';

(new App\Controllers\CustomerController())->profile();
