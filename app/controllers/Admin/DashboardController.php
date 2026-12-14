<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Models\Report;

/** Admin\DashboardController - platform-wide totals. */
final class DashboardController extends AdminController
{
    public function index(): void
    {
        Auth::requireAdmin();
        [$counts, $topVendors, $recent] = (new Report())->adminDashboard();
        $this->render('admin/dashboard', ['counts' => $counts, 'topVendors' => $topVendors, 'recent' => $recent], 'Admin dashboard');
    }
}
