<?php
declare(strict_types=1);

namespace App\Controllers\Vendor;

use App\Core\Auth;
use App\Core\ReportRange;
use App\Models\Product;
use App\Models\Report;

/** Vendor\ReportController - report log for a daily / weekly / monthly / custom range. */
final class ReportController extends VendorController
{
    public function index(): void
    {
        $vid    = Auth::requireVendor();
        $range  = ReportRange::fromQuery($_GET);
        $win    = $range->window();
        $report = new Report();

        $this->render('vendor/reports', [
            'range'        => $range->toArray(),
            'added'        => $report->vendorProductsAdded($vid, $win),
            'sold'         => $report->vendorSold($vid, $win),
            'soldItems'    => $report->vendorSoldItems($vid, $win),
            'mostViewed'   => (new Product())->topViewedForVendor($vid),
            'transactions' => $report->vendorTransactions($vid, $win),
        ], 'Vendor reports');
    }
}
