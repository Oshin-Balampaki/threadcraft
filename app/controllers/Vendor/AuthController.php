<?php
declare(strict_types=1);

namespace App\Controllers\Vendor;

use App\Core\Auth;
use App\Core\Session;
use App\Core\Validator;
use App\Models\Model;
use App\Models\User;
use App\Models\Vendor;
use PDOException;

/** Vendor\AuthController - vendor registration, login and logout. */
final class AuthController extends VendorController
{
    public function register(): void
    {
        if (Auth::vendorId() !== null) {
            $this->redirect('vendor/dashboard.php');
        }

        $errors = [];
        $old = ['full_name' => '', 'email' => '', 'phone' => '', 'business_name' => '', 'business_type' => '', 'address' => ''];

        if ($this->isPost()) {
            $this->guardPost();
            foreach (['full_name' => 120, 'phone' => 20, 'business_name' => 150, 'business_type' => 60, 'address' => 255] as $k => $max) {
                $old[$k] = $this->post($k, $max);
            }
            $old['email'] = strtolower($this->post('email', 190));
            $password = (string) ($_POST['password'] ?? '');
            $confirm  = (string) ($_POST['confirm'] ?? '');

            if (!Validator::minLength($old['full_name'], 2))              $errors[] = 'Please enter the owner\'s full name.';
            if (!Validator::email($old['email']))                         $errors[] = 'Please enter a valid email address.';
            if (!Validator::phone($old['phone']))                         $errors[] = 'Please enter a valid phone number.';
            if (!Validator::minLength($old['business_name'], 2))          $errors[] = 'Please enter your business name.';
            if (!in_array($old['business_type'], Vendor::TYPES, true))    $errors[] = 'Please choose a business type.';
            if (!Validator::minLength($old['address'], 5))                $errors[] = 'Please enter your business address.';
            if (!Validator::password($password))                          $errors[] = 'Password must be at least 8 characters and include a letter and a number.';
            if ($password !== $confirm)                                   $errors[] = 'Passwords do not match.';

            if (!$errors) {
                try {
                    (new Vendor())->register(
                        ['email' => $old['email'], 'full_name' => $old['full_name'], 'phone' => $old['phone']],
                        $password,
                        $old
                    );
                    $this->flash('success', 'Your vendor account has been created. Please log in to start selling.');
                    $this->redirect('vendor/login.php');
                } catch (PDOException $e) {
                    $errors[] = Model::isDuplicate($e)
                        ? 'That email is already registered.'
                        : 'Sorry, we could not create your vendor account. Please try again.';
                }
            }
        }
        $this->render('vendor/register', ['errors' => $errors, 'old' => $old, 'types' => Vendor::TYPES], 'Register your business');
    }

    public function login(): void
    {
        if (Auth::vendorId() !== null) {
            $this->redirect('vendor/dashboard.php');
        }
        $error = '';
        $email = '';

        if ($this->isPost()) {
            $this->guardPost();
            $email    = strtolower($this->post('email', 190));
            $password = (string) ($_POST['password'] ?? '');

            $user = Auth::attempt($email, $password, 'vendor');
            if ($user) {
                $vendor = (new Vendor())->findByUser((int) $user['user_id']);
                if (!$vendor || $vendor['status'] !== 'active') {
                    $error = 'This vendor account is suspended. Please contact the ThreadCraft admin.';
                } else {
                    Session::set('vendor_id', (int) $vendor['vendor_id']);
                    Session::set('vendor_name', $vendor['business_name']);
                    $this->flash('success', 'Welcome back, ' . $vendor['business_name'] . '!');
                    $this->redirect('vendor/dashboard.php');
                }
            } else {
                $error = Auth::lockedMessage();
            }
        }
        $this->render('vendor/login', ['error' => $error, 'email' => $email], 'Vendor login');
    }

    public function logout(): void
    {
        Session::forget('vendor_id', 'vendor_name');
        Session::regenerate();
        $this->flash('info', 'You have been logged out of the vendor area.');
        $this->redirect('vendor/login.php');
    }
}
