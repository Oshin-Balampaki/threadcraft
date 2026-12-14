<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Session;

/** Admin\AuthController - admin login (accounts are created in the database, no public sign-up). */
final class AuthController extends AdminController
{
    public function login(): void
    {
        if (Auth::adminId() !== null) {
            $this->redirect('admin/dashboard.php');
        }
        $error = '';
        $email = '';

        if ($this->isPost()) {
            $this->guardPost();
            $email    = strtolower($this->post('email', 190));
            $password = (string) ($_POST['password'] ?? '');

            $user = Auth::attempt($email, $password, 'admin');
            if ($user) {
                Session::set('admin_id', (int) $user['user_id']);
                Session::set('admin_name', $user['full_name']);
                $this->flash('success', 'Welcome, ' . $user['full_name'] . '.');
                $this->redirect('admin/dashboard.php');
            }
            $error = Auth::lockedMessage();
        }
        $this->render('admin/login', ['error' => $error, 'email' => $email], 'Admin login');
    }

    public function logout(): void
    {
        Session::forget('admin_id', 'admin_name');
        Session::regenerate();
        $this->flash('info', 'You have been logged out of the admin area.');
        $this->redirect('admin/login.php');
    }
}
