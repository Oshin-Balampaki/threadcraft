<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;

/** AdminController - base class for the admin dashboard controllers. */
abstract class AdminController extends Controller
{
    protected string $area = 'admin';
}
