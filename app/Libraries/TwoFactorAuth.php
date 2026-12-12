<?php

namespace App\Libraries;

use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Writer\PngWriter;
use PragmaRX\Google2FA\Google2FA;

/**
 * Wrapper untuk TOTP (Google Authenticator) + QR code + enkripsi secret.
 */
class TwoFactorAuth
{
    protected Google2FA $engine;

    public function __construct()
    {
        $this->engine = new Google2FA();
    }

    public function generateSecret(): string
    {
        return $this->engine->generateSecretKey();
    }

    /**
     * Bangun otpauth:// URI standar (kompatibel Google Authenticator, Authy, dst) lalu
     * render sebagai QR code PNG dalam bentuk data URI (tanpa perlu simpan file fisik).
     */
    public function getQrCodeDataUri(string $secret, string $label, string $issuer = 'ADIFA'): string
    {
        $otpauthUri = sprintf(
            'otpauth://totp/%s:%s?secret=%s&issuer=%s&algorithm=SHA1&digits=6&period=30',
            rawurlencode($issuer),
            rawurlencode($label),
            $secret,
            rawurlencode($issuer)
        );

        $result = (new Builder())->build(
            writer: new PngWriter(),
            data: $otpauthUri,
            size: 260,
            margin: 12,
        );

        return $result->getDataUri();
    }

    /**
     * Verifikasi kode 6 digit dari aplikasi authenticator. Window=1 memberi toleransi
     * ±30 detik untuk mengantisipasi selisih jam antara server dan HP user.
     */
    public function verifyCode(string $secret, string $code): bool
    {
        $code = trim($code);

        if ($code === '' || ! ctype_digit($code)) {
            return false;
        }

        return (bool) $this->engine->verifyKey($secret, $code, 1);
    }

    /**
     * @return string[] Kode plaintext — hanya ditampilkan sekali ke user saat generate.
     */
    public function generateRecoveryCodes(int $count = 10): array
    {
        $codes = [];

        for ($i = 0; $i < $count; $i++) {
            $codes[] = sprintf(
                '%s-%s',
                strtoupper(bin2hex(random_bytes(3))),
                strtoupper(bin2hex(random_bytes(3)))
            );
        }

        return $codes;
    }

    /**
     * @param string[] $plainCodes
     */
    public function hashRecoveryCodes(array $plainCodes): string
    {
        return json_encode(array_map(
            static fn (string $code): string => password_hash($code, PASSWORD_BCRYPT),
            $plainCodes
        ));
    }

    /**
     * Cek input terhadap daftar recovery code ter-hash. Jika cocok, kode itu dikonsumsi
     * (dihapus dari daftar) supaya tidak bisa dipakai dua kali.
     *
     * @return array{0: bool, 1: string} [valid, sisaHashedCodesJson]
     */
    public function verifyAndConsumeRecoveryCode(?string $hashedCodesJson, string $input): array
    {
        $input       = strtoupper(trim($input));
        $hashedCodes = json_decode((string) $hashedCodesJson, true) ?: [];

        foreach ($hashedCodes as $index => $hash) {
            if (password_verify($input, $hash)) {
                unset($hashedCodes[$index]);

                return [true, json_encode(array_values($hashedCodes))];
            }
        }

        return [false, (string) $hashedCodesJson];
    }

    public function encryptSecret(string $secret): string
    {
        $encrypter = \Config\Services::encrypter();

        return base64_encode($encrypter->encrypt($secret));
    }

    public function decryptSecret(string $encryptedSecret): string
    {
        $encrypter = \Config\Services::encrypter();

        return $encrypter->decrypt(base64_decode($encryptedSecret));
    }
}
