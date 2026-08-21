<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\UserModel;

/**
 * Couple admin profile viewing and updates.
 */
class Profile extends BaseController
{
    /**
     * Show the logged-in couple profile form.
     *
     * @return string|ResponseInterface
     */
    public function index()
    {
        $userId = (int) session('admin_id');
        $user   = model(UserModel::class)->find($userId);

        if ($user === null || ($user['role'] ?? '') !== 'couple') {
            return redirect()->to('/admin/login')->with('error', 'Sesi pasangan tidak valid.');
        }

        return view('admin/profile', [
            'title' => 'Profil',
            'user'  => $user,
        ]);
    }

    /**
     * Update the couple profile name and optional password.
     *
     * @return ResponseInterface
     */
    public function update()
    {
        $userId = (int) session('admin_id');
        $user   = model(UserModel::class)->find($userId);

        if ($user === null || ($user['role'] ?? '') !== 'couple') {
            return redirect()->to('/admin/login')->with('error', 'Sesi pasangan tidak valid.');
        }

        $rules = [
            'name' => 'required|min_length[2]|max_length[120]',
        ];

        $password = (string) $this->request->getPost('password');
        if ($password !== '') {
            $rules['password']         = 'required|min_length[6]';
            $rules['password_confirm'] = 'required|matches[password]';
        }

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $data = [
            'name' => (string) $this->request->getPost('name'),
        ];

        if ($password !== '') {
            $data['password'] = password_hash($password, PASSWORD_DEFAULT);
        }

        model(UserModel::class)->update($userId, $data);
        session()->set('admin_name', $data['name']);

        return redirect()->to('/admin/profile')->with('success', 'Profil diperbarui.');
    }
}
