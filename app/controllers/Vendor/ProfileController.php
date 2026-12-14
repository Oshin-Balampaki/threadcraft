<?php
declare(strict_types=1);

namespace App\Controllers\Vendor;

use App\Core\Auth;
use App\Core\Session;
use App\Core\Validator;
use App\Models\Vendor;

/** Vendor\ProfileController - business details. */
final class ProfileController extends VendorController
{
    public function edit(): void
    {
        $vid     = Auth::requireVendor();
        $vendors = new Vendor();
        $errors  = [];

        if ($this->isPost()) {
            $this->guardPost();
            $owner    = ['full_name' => $this->post('full_name', 120), 'phone' => $this->post('phone', 20)];
            $business = [
                'business_name' => $this->post('business_name', 150),
                'business_type' => $this->post('business_type', 60),
                'address'       => $this->post('address', 255),
            ];

            if (!Validator::minLength($owner['full_name'], 2) || !Validator::minLength($business['business_name'], 2)
                || !Validator::minLength($business['address'], 5) || !in_array($business['business_type'], Vendor::TYPES, true)
                || !Validator::phone($owner['phone'])) {
                $errors[] = 'Please complete every field with valid details.';
            } else {
                $vendors->updateDetails($vid, $owner, $business);
                Session::set('vendor_name', $business['business_name']);
                $this->flash('success', 'Your business details were saved.');
                $this->redirect('vendor/profile.php');
            }
        }

        $this->render('vendor/profile', ['errors' => $errors, 'types' => Vendor::TYPES, 'v' => $vendors->details($vid)], 'Business details');
    }
}
