<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Session;
use App\Core\Validator;
use App\Models\Model;
use App\Models\User;
use PDOException;

/** AuthController - customer registration, login and logout. */
final class AuthController extends Controller
{
    public function login(): void
    {
        if (Auth::customerId() !== null) {
            $this->redirect('dashboard.php');
        }
        $error = '';
        $email = '';

        if ($this->isPost()) {
            $this->guardPost();
            $email    = strtolower($this->post('email', 190));
            $password = (string) ($_POST['password'] ?? '');

            $user = Auth::attempt($email, $password, 'customer');
            if ($user) {
                Session::set('user_id', (int) $user['user_id']);
                Session::set('user_name', $user['full_name']);
                $this->flash('success', 'Welcome back, ' . $user['full_name'] . '!');

                // Only allow redirects to known customer pages.
                $allowed = ['checkout.php', 'cart.php', 'dashboard.php', 'orders.php', 'reports.php', 'profile.php'];
                $next = (string) Session::pull('after_login', 'dashboard.php');
                $this->redirect(in_array($next, $allowed, true) ? $next : 'dashboard.php');
            }
            $error = Auth::lockedMessage();
        }
        $this->render('auth/login', ['error' => $error, 'email' => $email], 'Log in');
    }

    public function register(): void
    {
        if (Auth::customerId() !== null) {
            $this->redirect('dashboard.php');
        }
        $errors = [];
        $old = ['full_name' => '', 'email' => '', 'phone' => ''];

        if ($this->isPost()) {
            $this->guardPost();
            $old['full_name'] = $this->post('full_name', 120);
            $old['email']     = strtolower($this->post('email', 190));
            $old['phone']     = $this->post('phone', 20);
            $password         = (string) ($_POST['password'] ?? '');
            $confirm          = (string) ($_POST['confirm'] ?? '');

            if (!Validator::minLength($old['full_name'], 2)) $errors[] = 'Please enter your full name.';
            if (!Validator::email($old['email']))            $errors[] = 'Please enter a valid email address.';
            if (!Validator::phone($old['phone']))            $errors[] = 'Please enter a valid phone number.';
            if (!Validator::password($password))             $errors[] = 'Password must be at least 8 characters and include a letter and a number.';
            if ($password !== $confirm)                      $errors[] = 'Passwords do not match.';

            if (!$errors) {
                try {
                    $newId = (new User())->create($old['email'], $password, $old['full_name'], $old['phone'], 'customer');
                    Session::regenerate();
                    Session::set('user_id', $newId);
                    Session::set('user_name', $old['full_name']);
                    $this->flash('success', 'Welcome to ThreadCraft, ' . $old['full_name'] . '! Your account is ready.');
                    $this->redirect((string) Session::pull('after_login', 'dashboard.php'));
                } catch (PDOException $e) {
                    $errors[] = Model::isDuplicate($e)
                        ? 'That email is already registered. Try logging in instead.'
                        : 'Sorry, we could not create your account. Please try again.';
                }
            }
        }
        $this->render('auth/register', ['errors' => $errors, 'old' => $old], 'Create account');
    }

    public function logout(): void
    {
        Session::forget('user_id', 'user_name', 'last_orders');
        Session::regenerate();
        $this->flash('info', 'You have been logged out.');
        $this->redirect('index.php');
    }
}
