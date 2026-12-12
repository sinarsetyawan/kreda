<?php

namespace App\Controllers;

use App\Libraries\TwoFactorAuth;
use App\Models\UserModel;

class TwoFactor extends BaseController
{
    protected UserModel $userModel;
    protected TwoFactorAuth $twoFactor;

    public function __construct()
    {
        $this->userModel = new UserModel();
        $this->twoFactor = new TwoFactorAuth();
    }

    /**
     * Halaman setup 2FA (wajib) — tampil setelah password benar tapi user belum punya 2FA aktif.
     */
    public function setup()
    {
        $userId = session('pending_2fa_setup_user_id');

        if (! $userId) {
            return redirect()->to('/login');
        }

        $user = $this->userModel->find($userId);

        if ($user === null) {
            session()->remove('pending_2fa_setup_user_id');

            return redirect()->to('/login');
        }

        // Generate secret baru sekali saja per sesi setup, simpan sementara di session
        // (belum ditulis ke DB sampai user berhasil verifikasi kode pertamanya).
        $secret = session('pending_2fa_secret');

        if (! $secret) {
            $secret = $this->twoFactor->generateSecret();
            session()->set('pending_2fa_secret', $secret);
        }

        $qrCodeDataUri = $this->twoFactor->getQrCodeDataUri($secret, $user['username']);

        return view('auth/setup_2fa', [
            'qrCodeDataUri' => $qrCodeDataUri,
            'manualKey'     => $secret,
        ]);
    }

    /**
     * Verifikasi kode pertama dari proses setup. Jika valid, 2FA resmi diaktifkan
     * (secret dienkripsi & disimpan, recovery codes digenerate) lalu user langsung login.
     */
    public function confirmSetup()
    {
        $userId = session('pending_2fa_setup_user_id');
        $secret = session('pending_2fa_secret');

        if (! $userId || ! $secret) {
            return redirect()->to('/login');
        }

        $user = $this->userModel->find($userId);

        if ($user === null) {
            session()->remove(['pending_2fa_setup_user_id', 'pending_2fa_secret']);

            return redirect()->to('/login');
        }

        $code = (string) $this->request->getPost('code');

        if (! $this->twoFactor->verifyCode($secret, $code)) {
            return redirect()->back()->with('error', 'Kode tidak valid. Pastikan waktu di HP Anda sudah sinkron, lalu coba lagi.');
        }

        $recoveryCodes = $this->twoFactor->generateRecoveryCodes();

        $this->userModel->enableTwoFactor(
            $user['id'],
            $this->twoFactor->encryptSecret($secret),
            $this->twoFactor->hashRecoveryCodes($recoveryCodes)
        );

        session()->remove('pending_2fa_secret');
        session()->set('just_activated_recovery_codes', $recoveryCodes);

        (new Login())->completeLogin($user);

        return redirect()->to('/login/setup-2fa/recovery-codes');
    }

    /**
     * Tampilkan recovery codes satu kali setelah aktivasi 2FA berhasil.
     */
    public function recoveryCodes()
    {
        $codes = session('just_activated_recovery_codes');

        if (! $codes || ! session('isLoggedIn')) {
            return redirect()->to('/dashboard');
        }

        session()->remove('just_activated_recovery_codes');

        return view('auth/setup_2fa_recovery', ['codes' => $codes]);
    }

    /**
     * Halaman input kode TOTP (login rutin, user sudah punya 2FA aktif).
     */
    public function verify()
    {
        if (! session('pending_2fa_user_id')) {
            return redirect()->to('/login');
        }

        return view('auth/verify_2fa');
    }

    /**
     * Proses verifikasi kode TOTP (atau recovery code sebagai alternatif).
     */
    public function verifyCode()
    {
        $userId = session('pending_2fa_user_id');

        if (! $userId) {
            return redirect()->to('/login');
        }

        $user = $this->userModel->find($userId);

        if ($user === null || (int) $user['two_factor_enabled'] !== 1) {
            session()->remove('pending_2fa_user_id');

            return redirect()->to('/login');
        }

        $code = (string) $this->request->getPost('code');

        $secret = $this->twoFactor->decryptSecret($user['two_factor_secret']);

        if ($this->twoFactor->verifyCode($secret, $code)) {
            (new Login())->completeLogin($user);

            return redirect()->to('/dashboard');
        }

        // Bukan kode TOTP valid — coba sebagai recovery code sekali pakai.
        [$recoveryValid, $remainingHashedCodes] = $this->twoFactor->verifyAndConsumeRecoveryCode(
            $user['two_factor_recovery_codes'],
            $code
        );

        if ($recoveryValid) {
            $this->userModel->updateRecoveryCodes($user['id'], $remainingHashedCodes);
            (new Login())->completeLogin($user);

            return redirect()->to('/dashboard')
                             ->with('success', 'Anda login menggunakan recovery code. Kode tersebut kini sudah tidak berlaku.');
        }

        return redirect()->back()->with('error', 'Kode tidak valid. Coba lagi atau gunakan salah satu recovery code Anda.');
    }
}
