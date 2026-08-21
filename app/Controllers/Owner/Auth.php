<?php

namespace App\Controllers\Owner;

use App\Controllers\BaseController;
use App\Services\AuthService;

/**
 * Platform owner authentication: login and logout.
 */
class Auth extends BaseController
{
    /**
     * Show the owner login form.
     *
     * @return string|ResponseInterface
     */
    public function login()
    {
        if (session('owner_logged_in')) {
            return redirect()->to('/owner');
        }

        return view('owner/login');
    }

    /**
     * Attempt owner login.
     *
     * @return ResponseInterface
     */
    public function attempt()
    {
        $email    = (string) ($this->request->getPost('username') ?: $this->request->getPost('email'));
        $password = (string) $this->request->getPost('password');

        if ((new AuthService())->attemptOwner($email, $password)) {
            return redirect()->to('/owner')->with('success', 'Selamat datang kembali.');
        }

        return redirect()->back()->withInput()->with('error', 'Username atau kata sandi owner tidak valid.');
    }

    /**
     * Log out the owner session.
     *
     * @return ResponseInterface
     */
    public function logout()
    {
        (new AuthService())->logout();

        return redirect()->to('/owner/login')->with('success', 'Berhasil keluar.');
    }
}
