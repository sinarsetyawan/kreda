<?php

namespace App\Controllers;

use App\Models\UserModel;
use App\Models\PasswordResetModel;

class Login extends BaseController
{
    protected UserModel $userModel;
    protected PasswordResetModel $resetModel;

    public function __construct()
    {
        $this->userModel  = new UserModel();
        $this->resetModel = new PasswordResetModel();
    }

    /**
     * Tampilkan halaman login
     */
    public function index()
    {
        // Jika sudah login, redirect ke dashboard
        if (session('isLoggedIn')) {
            return redirect()->to('/dashboard');
        }

        return view('auth/login');
    }

    /**
     * Proses autentikasi
     */
    public function authenticate()
    {
        $rules = [
            'login'    => 'required|min_length[3]',
            'password' => 'required|min_length[6]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()
                             ->withInput()
                             ->with('errors', $this->validator->getErrors());
        }

        $login    = $this->request->getPost('login');
        $password = $this->request->getPost('password');

        $user = $this->userModel->findByUsernameOrEmail($login);

        if ($user === null || ! password_verify($password, $user['password'])) {
            return redirect()->back()
                             ->withInput()
                             ->with('error', 'Username/email atau password salah.');
        }

        // Password benar — lanjut ke verifikasi 2FA (wajib untuk semua user).
        if ((int) ($user['two_factor_enabled'] ?? 0) === 1) {
            session()->set('pending_2fa_user_id', $user['id']);

            return redirect()->to('/login/verify-2fa');
        }

        // Belum pernah setup 2FA — wajib aktivasi dulu sebelum bisa masuk dashboard.
        session()->set('pending_2fa_setup_user_id', $user['id']);

        return redirect()->to('/login/setup-2fa');
    }

    /**
     * Set session login penuh setelah password + 2FA (atau recovery code) lolos.
     */
    public function completeLogin(array $user): void
    {
        session()->remove(['pending_2fa_user_id', 'pending_2fa_setup_user_id', 'pending_2fa_secret']);

        session()->set([
            'isLoggedIn'   => true,
            'user_id'      => $user['id'],
            'username'     => $user['username'],
            'email'        => $user['email'],
            'nama_lengkap' => $user['nama_lengkap'],
            'role'         => $user['role'],
            'cabang_id'    => $user['cabang_id'] ?? null,
        ]);

        $this->userModel->updateLastLogin($user['id']);
    }

    /**
     * Logout
     */
    public function logout()
    {
        session()->destroy();
        return redirect()->to('/login')->with('success', 'Anda telah berhasil logout.');
    }

    /**
     * Tampilkan halaman lupa password
     */
    public function forgotPassword()
    {
        if (session('isLoggedIn')) {
            return redirect()->to('/dashboard');
        }

        return view('auth/forgot_password');
    }

    /**
     * Proses permintaan reset: kirim link + token ke email.
     * Pesan respons selalu sama (anti enumeration).
     */
    public function sendResetLink()
    {
        $rules = ['email' => 'required|valid_email'];

        if (! $this->validate($rules)) {
            return redirect()->back()
                             ->withInput()
                             ->with('errors', $this->validator->getErrors());
        }

        $email = trim((string) $this->request->getPost('email'));
        $user  = $this->userModel->findByEmail($email);

        // Pesan netral — tidak membocorkan apakah email terdaftar atau tidak
        $neutral = 'Jika email terdaftar, silakan cek inbox email Anda.';

        if ($user !== null) {
            $rawToken = $this->resetModel->createToken($user['email']);
            $link     = base_url('reset-password/' . $rawToken);

            $this->sendResetEmail($user, $link);
        }

        return redirect()->to('/login')->with('success', $neutral);
    }

    /**
     * Tampilkan form ubah password berdasarkan token dari email.
     */
    public function resetPassword(string $token)
    {
        $row = $this->resetModel->findValidByToken($token);

        if ($row === null) {
            return redirect()->to('/login')
                             ->with('error', 'Link reset tidak valid atau sudah kadaluarsa.');
        }

        return view('auth/reset_password', ['token' => $token]);
    }

    /**
     * Proses penyimpanan password baru.
     */
    public function updatePassword()
    {
        $rules = [
            'token'            => 'required',
            'password'         => 'required|min_length[6]',
            'password_confirm' => 'required|matches[password]',
        ];

        $messages = [
            'password_confirm' => ['matches' => 'Konfirmasi password tidak cocok.'],
        ];

        if (! $this->validate($rules, $messages)) {
            $token = (string) $this->request->getPost('token');
            return redirect()->to('reset-password/' . $token)
                             ->with('errors', $this->validator->getErrors());
        }

        $token = (string) $this->request->getPost('token');
        $row   = $this->resetModel->findValidByToken($token);

        if ($row === null) {
            return redirect()->to('/login')
                             ->with('error', 'Link reset tidak valid atau sudah kadaluarsa.');
        }

        $user = $this->userModel->findByEmail($row['email']);

        if ($user === null) {
            return redirect()->to('/login')
                             ->with('error', 'Akun tidak ditemukan atau tidak aktif.');
        }

        $this->userModel->update($user['id'], [
            'password' => password_hash($this->request->getPost('password'), PASSWORD_BCRYPT),
        ]);

        $this->resetModel->markUsed((int) $row['id']);

        return redirect()->to('/login')
                         ->with('success', 'Password berhasil diubah. Silakan login dengan password baru Anda.');
    }

    /**
     * Kirim email reset password.
     */
    private function sendResetEmail(array $user, string $link): bool
    {
        $config = config('Email');
        $email  = \Config\Services::email();

        $email->setFrom($config->fromEmail, $config->fromName ?: APP_NAME);
        $email->setTo($user['email']);
        $email->setSubject('Reset Password — ' . APP_NAME);
        $email->setMessage(view('emails/reset_password', [
            'link' => $link,
            'nama' => $user['nama_lengkap'] ?? '',
        ]));

        if (! $email->send(false)) {
            log_message('error', 'Gagal kirim email reset password: ' . $email->printDebugger(['headers']));
            return false;
        }

        return true;
    }
}
