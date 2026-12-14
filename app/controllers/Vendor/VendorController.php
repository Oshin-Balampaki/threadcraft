<?php
declare(strict_types=1);

namespace App\Controllers\Vendor;

use App\Core\Controller;

/** VendorController - base class for every Vendor Section controller (sets the vendor layout). */
abstract class VendorController extends Controller
{
    protected string $area = 'vendor';
}
