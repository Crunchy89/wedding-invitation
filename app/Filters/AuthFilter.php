<?php

namespace App\Filters;

use App\Services\AuthService;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class AuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (! session('admin_logged_in') || session('admin_role') !== 'couple') {
            return redirect()->to('/admin/login')->with('error', 'Silakan masuk untuk melanjutkan.');
        }

        if (! (new AuthService())->coupleIsActive()) {
            (new AuthService())->logout();

            return redirect()->to('/admin/login')->with(
                'error',
                'Akun Anda nonaktif karena tanggal pernikahan sudah lewat.'
            );
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
