<?php

namespace App\Controllers\Owner;

use App\Controllers\BaseController;
use App\Models\UserModel;

/**
 * Platform owner profile viewing and updates.
 */
class Profile extends BaseController
{
    /**
     * Show the logged-in owner profile form.
     *
     * @return string|ResponseInterface
     */
    public function index()
    {
        $userId = (int) session('owner_id');
        $user   = model(UserModel::class)->find($userId);

        if ($user === null || ($user['role'] ?? '') !== 'owner') {
            return redirect()->to('/owner/login')->with('error', 'Sesi owner tidak valid.');
        }

        return view('owner/profile', [
            'title'    => 'Profil',
            'ownerNav' => 'profile',
            'user'     => $user,
        ]);
    }

    /**
     * Update the owner profile name and optional password.
     *
     * @return ResponseInterface
     */
    public function update()
    {
        $userId = (int) session('owner_id');
        $user   = model(UserModel::class)->find($userId);

        if ($user === null || ($user['role'] ?? '') !== 'owner') {
            return redirect()->to('/owner/login')->with('error', 'Sesi owner tidak valid.');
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
        session()->set('owner_name', $data['name']);

        return redirect()->to('/owner/profile')->with('success', 'Profil diperbarui.');
    }
}
