<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Product;

/** HomeController - landing page and static pages. */
final class HomeController extends Controller
{
    public function index(): void
    {
        $products = new Product();
        $this->render('shop/home', [
            'recent'      => $products->recent(),
            'viewed'      => $products->mostViewed(),
            'purchased'   => $products->mostPurchased(),
            'recommended' => $products->topRated(),
        ], 'Handcrafted Fashion, Sustainably Made');
    }

    public function privacy(): void
    {
        $this->render('pages/privacy', [], 'Privacy policy');
    }
}
