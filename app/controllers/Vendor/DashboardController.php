<?php
declare(strict_types=1);

namespace App\Controllers\Vendor;

use App\Core\Auth;
use App\Core\Session;
use App\Models\Report;

/** Vendor\DashboardController - every query is filtered by the vendor_id stored in the session. */
final class DashboardController extends VendorController
{
    public function index(): void
    {
        $vid = Auth::requireVendor();
        [$prod, $ord, $unitsSold, $recent] = (new Report())->vendorDashboard($vid);

        $this->render('vendor/dashboard', [
            'vendorName' => (string) Session::get('vendor_name', ''),
            'prod' => $prod, 'ord' => $ord, 'unitsSold' => $unitsSold, 'recent' => $recent,
        ], 'Vendor dashboard');
    }
}
