<?php
// Front controller: hands the request to CustomerController::reports().
require __DIR__ . '/app/bootstrap.php';

(new App\Controllers\CustomerController())->reports();
