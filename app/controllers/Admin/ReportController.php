<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\ReportRange;
use App\Models\Report;

/** Admin\ReportController - platform sales per vendor and per category. */
final class ReportController extends AdminController
{
    public function index(): void
    {
        Auth::requireAdmin();
        $range  = ReportRange::fromQuery($_GET);
        $win    = $range->window();
        $report = new Report();

        $this->render('admin/reports', [
            'range' => $range->toArray(), 'totals' => $report->adminTotals($win),
            'byVendor' => $report->adminByVendor($win), 'byCategory' => $report->adminByCategory($win),
        ], 'Platform reports');
    }
}
