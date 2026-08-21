<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Services\AuthService;
use App\Services\CoupleService;
use App\Services\LoginGuardService;
use App\Services\PasswordResetService;

/**
 * Couple admin authentication: login, register, password reset, and logout.
 */
class Auth extends BaseController
{
    /**
     * Show the couple admin login form.
     *
     * @return string|ResponseInterface
     */
    public function login()
    {
        if (session('admin_logged_in') && session('admin_role') === 'couple') {
            return redirect()->to('/admin');
        }

        $email  = (string) (old('username') ?? old('email') ?? '');
        $status = $email !== ''
            ? (new AuthService())->lockStatus($email)
            : ['locked' => false, 'retry_after' => 0, 'remaining' => LoginGuardService::MAX_ATTEMPTS];

        return view('admin/login', [
            'lockStatus' => $status,
        ]);
    }

    /**
     * Attempt couple admin login with lockout handling.
     *
     * @return ResponseInterface
     */
    public function attempt()
    {
        $email    = (string) ($this->request->getPost('username') ?: $this->request->getPost('email'));
        $password = (string) $this->request->getPost('password');
        $auth     = new AuthService();
        $ip       = $this->request->getIPAddress() ?: 'unknown';

        $status = $auth->lockStatus($email, $ip);
        if ($status['locked']) {
            return redirect()->back()->withInput()->with(
                'error',
                $this->lockedMessage((int) $status['retry_after'])
            );
        }

        $result = $auth->attempt($email, $password, $ip);
        if ($result === true) {
            return redirect()->to('/admin')->with('success', 'Selamat datang kembali.');
        }
        if ($result === 'expired') {
            return redirect()->back()->withInput()->with(
                'error',
                'Akun Anda tidak aktif karena tanggal pernikahan sudah lewat.'
            );
        }
        if ($result === 'locked') {
            $status = $auth->lockStatus($email, $ip);

            return redirect()->back()->withInput()->with(
                'error',
                $this->lockedMessage((int) $status['retry_after'])
            );
        }

        $status = $auth->lockStatus($email, $ip);
        $left   = (int) $status['remaining'];

        $msg = 'Username atau kata sandi salah.';
        if ($left > 0) {
            $msg .= ' Sisa ' . $left . ' percobaan sebelum dikunci selama 5 menit.';
        }

        return redirect()->back()->withInput()->with('error', $msg);
    }

    /**
     * Show the forgot-password form.
     *
     * @return string|ResponseInterface
     */
    public function forgot()
    {
        if (session('admin_logged_in') && session('admin_role') === 'couple') {
            return redirect()->to('/admin');
        }

        return view('admin/forgot');
    }

    /**
     * Send a password reset email when the address is registered.
     *
     * @return ResponseInterface
     */
    public function sendReset()
    {
        $rules = [
            'email' => 'required|valid_email|max_length[191]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $email = (string) $this->request->getPost('email');

        try {
            (new PasswordResetService())->requestReset($email);
        } catch (\Throwable) {
            // Still show generic success to avoid leaking internals
        }

        return redirect()->to('/admin/login')->with(
            'success',
            'Jika email tersebut terdaftar sebagai akun pasangan, tautan reset telah dikirim. Periksa kotak masuk Anda (dan writable/emails saat pengembangan).'
        );
    }

    /**
     * Show the password reset form for a valid token.
     *
     * @param string $token Password reset token
     *
     * @return string|ResponseInterface
     */
    public function resetForm(string $token)
    {
        $valid = (new PasswordResetService())->findValidToken($token);
        if ($valid === null) {
            return redirect()->to('/admin/forgot')->with(
                'error',
                'Tautan reset ini tidak valid atau sudah kedaluwarsa. Silakan minta yang baru.'
            );
        }

        return view('admin/reset', [
            'token' => $token,
            'email' => $valid['email'],
        ]);
    }

    /**
     * Apply a new password using a valid reset token.
     *
     * @param string $token Password reset token
     *
     * @return ResponseInterface
     */
    public function resetPassword(string $token)
    {
        $rules = [
            'password'         => 'required|min_length[6]',
            'password_confirm' => 'required|matches[password]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }

        $reset = new PasswordResetService();
        $valid = $reset->findValidToken($token);
        if ($valid === null) {
            return redirect()->to('/admin/forgot')->with(
                'error',
                'Tautan reset ini tidak valid atau sudah kedaluwarsa. Silakan minta yang baru.'
            );
        }

        try {
            $reset->resetPassword($token, (string) $this->request->getPost('password'));
        } catch (\Throwable $e) {
            return redirect()->to('/admin/forgot')->with('error', $e->getMessage());
        }

        (new LoginGuardService())->clear(
            $valid['email'],
            $this->request->getIPAddress() ?: 'unknown'
        );

        return redirect()->to('/admin/login')->with('success', 'Kata sandi diperbarui. Anda bisa masuk sekarang.');
    }

    /**
     * Show the couple registration form.
     *
     * @return string|ResponseInterface
     */
    public function register()
    {
        if (session('admin_logged_in') && session('admin_role') === 'couple') {
            return redirect()->to('/admin');
        }

        return view('admin/register');
    }

    /**
     * Create a new couple account and log them in.
     *
     * @return ResponseInterface
     */
    public function store()
    {
        $rules = [
            'name'         => 'required|min_length[2]|max_length[120]',
            'email'        => 'required|valid_email|max_length[191]',
            'password'     => 'required|min_length[6]',
            'groom_name'   => 'required|max_length[120]',
            'bride_name'   => 'required|max_length[120]',
            'wedding_date' => 'required|valid_date',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        try {
            $result = (new CoupleService())->register([
                'name'            => $this->request->getPost('name'),
                'email'           => $this->request->getPost('email'),
                'password'        => $this->request->getPost('password'),
                'groom_name'      => $this->request->getPost('groom_name'),
                'bride_name'      => $this->request->getPost('bride_name'),
                'wedding_date'    => $this->request->getPost('wedding_date'),
                'pricing_plan_id' => null,
            ]);
        } catch (\Throwable $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        (new AuthService())->loginByUserId($result['user_id']);

        return redirect()
            ->to('/admin')
            ->with('success', 'Akun dibuat. Lengkapi undangan, lalu terbitkan saat siap.');
    }

    /**
     * Log out the couple admin session.
     *
     * @return ResponseInterface
     */
    public function logout()
    {
        (new AuthService())->logout();

        return redirect()->to('/admin/login')->with('success', 'Berhasil keluar.');
    }

    /**
     * Build a lockout message with remaining wait time.
     *
     * @param int $retryAfter Seconds until login may be retried
     *
     * @return string
     */
    protected function lockedMessage(int $retryAfter): string
    {
        $mins = max(1, (int) ceil($retryAfter / 60));

        return 'Terlalu banyak kata sandi salah. Login dikunci sekitar ' . $mins
            . ' menit. Coba lagi nanti atau reset kata sandi Anda.';
    }
}
