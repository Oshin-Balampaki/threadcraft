<?php
// Front controller: hands the request to Vendor\ProductController::form().
require __DIR__ . '/../app/bootstrap.php';

(new App\Controllers\Vendor\ProductController())->form();
