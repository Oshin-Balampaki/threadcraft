<?php
// Front controller: hands the request to CheckoutController::checkout().
require __DIR__ . '/app/bootstrap.php';

(new App\Controllers\CheckoutController())->checkout();
