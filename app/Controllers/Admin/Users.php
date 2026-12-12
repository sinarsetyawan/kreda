<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\UserModel;
use App\Models\CabangModel;

class Users extends BaseController
{
    protected UserModel $userModel;

    public function __construct()
    {
        $this->userModel = new UserModel();
    }

    public function index(): string
    {
        $keyword = $this->request->getGet('q');
        $builder = $this->userModel
            ->select('users.*, master_cabang.nama_cabang')
            ->join('master_cabang', 'master_cabang.id = users.cabang_id', 'left');

        if (! empty($keyword)) {
            $builder->groupStart()
                    ->like('users.username', $keyword)
                    ->orLike('users.email', $keyword)
                    ->orLike('users.nama_lengkap', $keyword)
                    ->groupEnd();
        }

        $users = $builder->orderBy('users.id', 'DESC')->paginate(15);

        return view('admin/users/index', [
            'page_title'    => 'Manajemen User',
            'page_subtitle' => 'Kelola pengguna sistem',
            'users'         => $users,
            'pager'         => $this->userModel->pager,
            'keyword'       => $keyword,
        ]);
    }

    public function create(): string
    {
        return view('admin/users/form', [
            'page_title'    => 'Tambah User',
            'page_subtitle' => 'Buat user baru',
            'user'          => null,
            'cabangs'       => (new CabangModel())->where('is_active', 1)->findAll(),
        ]);
    }

    public function store()
    {
        $rules = [
            'username'     => 'required|min_length[3]|max_length[100]|is_unique[users.username]',
            'email'        => 'required|valid_email|is_unique[users.email]',
            'password'     => 'required|min_length[6]',
            'nama_lengkap' => 'required|max_length[200]',
            'role'         => 'required|in_list[sales,analis,pimpinan,admin,pejabat,superadmin]',
            'cabang_id'    => 'permit_empty|integer',
            'pin'          => 'permit_empty|exact_length[6]|numeric',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $data = [
            'username'       => $this->request->getPost('username'),
            'email'          => $this->request->getPost('email'),
            'password'       => password_hash($this->request->getPost('password'), PASSWORD_BCRYPT),
            'nama_lengkap'   => $this->request->getPost('nama_lengkap'),
            'role'           => $this->request->getPost('role'),
            'cabang_id'      => $this->request->getPost('cabang_id') ?: null,
            'is_active'      => (int) $this->request->getPost('is_active'),
            'is_blacklisted' => 0,
        ];

        if (! empty($this->request->getPost('pin'))) {
            $data['pin'] = password_hash($this->request->getPost('pin'), PASSWORD_BCRYPT);
        }

        $this->userModel->insert($data);
        $newId = $this->userModel->getInsertID();
        audit_log('users', $newId, 'create', null, array_diff_key($data, ['password' => true, 'pin' => true]));

        return redirect()->to('/admin/users')->with('success', 'User berhasil dibuat.');
    }

    public function edit(string $hash): string
    {
        $id   = hid_decode($hash);
        $user = $this->userModel->find($id);
        if ($user === null) {
            return redirect()->to('/admin/users')->with('error', 'User tidak ditemukan.');
        }

        return view('admin/users/form', [
            'page_title'    => 'Edit User',
            'page_subtitle' => 'Perbarui data user',
            'user'          => $user,
            'cabangs'       => (new CabangModel())->where('is_active', 1)->findAll(),
        ]);
    }

    public function update(string $hash)
    {
        $id      = hid_decode($hash);
        $current = $this->userModel->find($id);
        if ($current === null) {
            return redirect()->to('/admin/users')->with('error', 'User tidak ditemukan.');
        }

        $rules = [
            'email'        => "required|valid_email|is_unique[users.email,id,{$id}]",
            'nama_lengkap' => 'required|max_length[200]',
            'role'         => 'required|in_list[sales,analis,pimpinan,admin,pejabat,superadmin]',
            'cabang_id'    => 'permit_empty|integer',
            'pin'          => 'permit_empty|exact_length[6]|numeric',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $data = [
            'email'          => $this->request->getPost('email'),
            'nama_lengkap'   => $this->request->getPost('nama_lengkap'),
            'role'           => $this->request->getPost('role'),
            'cabang_id'      => $this->request->getPost('cabang_id') ?: null,
            'is_active'      => (int) $this->request->getPost('is_active'),
            'is_blacklisted' => (int) $this->request->getPost('is_blacklisted'),
        ];

        if (! empty($this->request->getPost('password'))) {
            $data['password'] = password_hash($this->request->getPost('password'), PASSWORD_BCRYPT);
        }

        if (! empty($this->request->getPost('pin'))) {
            $data['pin'] = password_hash($this->request->getPost('pin'), PASSWORD_BCRYPT);
        }

        $this->userModel->skipValidation(true)->update($id, $data);
        audit_log('users', $id, 'update', $current, array_diff_key($data, ['password' => true, 'pin' => true]));

        return redirect()->to('/admin/users')->with('success', 'User berhasil diperbarui.');
    }

    public function delete(string $hash)
    {
        $id = hid_decode($hash);
        if ($id === (int) session('user_id')) {
            return redirect()->to('/admin/users')->with('error', 'Tidak bisa menghapus akun Anda sendiri.');
        }

        $current = $this->userModel->find($id);
        if ($current === null) {
            return redirect()->to('/admin/users')->with('error', 'User tidak ditemukan.');
        }

        $this->userModel->delete($id);
        audit_log('users', $id, 'delete', $current, null);

        return redirect()->to('/admin/users')->with('success', 'User berhasil dihapus.');
    }

    /**
     * Reset 2FA user (jaga-jaga kehilangan HP & recovery code sekaligus) — user
     * bersangkutan akan diwajibkan setup ulang 2FA pada login berikutnya.
     */
    public function resetTwoFactor(string $hash)
    {
        $id      = hid_decode($hash);
        $current = $this->userModel->find($id);

        if ($current === null) {
            return redirect()->to('/admin/users')->with('error', 'User tidak ditemukan.');
        }

        $this->userModel->disableTwoFactor($id);
        audit_log('users', $id, 'reset_2fa', ['two_factor_enabled' => $current['two_factor_enabled']], ['two_factor_enabled' => 0]);

        return redirect()->to('/admin/users')->with('success', '2FA untuk user "' . $current['username'] . '" berhasil direset. User wajib setup ulang saat login berikutnya.');
    }
}
