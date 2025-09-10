<?php

namespace App\Services;

use App\Models\OtpCode;
use App\Models\User;
use Illuminate\Support\Carbon;

class OtpService
{
    public function __construct(protected FonnteService $fonnte) {}

    /** Normalisasi nomor: buang non-digit. Leading 0 dibiarkan (Fonnte pakai countryCode=62) */
    protected function normalizePhone(string $phone): string
    {
        return preg_replace('/\D+/', '', $phone);
    }

    /** Cek apakah boleh kirim OTP lagi (cooldown & limit harian per nomor) */
    public function canSend(string $phone): array
    {
        $phone = $this->normalizePhone($phone);
        $today = Carbon::today();

        // Hitung OTP hari ini utk nomor ini
        $countToday = OtpCode::where('phone', $phone)
            ->whereDate('created_at', $today)
            ->count();

        // OTP terakhir utk cooldown
        $last = OtpCode::where('phone', $phone)
            ->latest('created_at')
            ->first();

        $minWait   = (int) env('OTP_RESEND_SECONDS', 60);
        $maxPerDay = (int) env('OTP_MAX_PER_DAY', 200); // default 200/hari

        if ($countToday >= $maxPerDay) {
            return [false, 'OTP harian telah mencapai batas. Coba besok.'];
        }

        if ($last && $last->last_sent_at && $last->last_sent_at->diffInSeconds(now()) < $minWait) {
            $remain = $minWait - $last->last_sent_at->diffInSeconds(now());
            return [false, "Terlalu sering. Coba lagi dalam {$remain} detik."];
        }

        return [true, null];
    }

    /** Generate & kirim OTP via Fonnte */
    public function sendOtp(string $phone): array
    {
        [$ok, $reason] = $this->canSend($phone);
        if (!$ok) return [false, $reason];

        $phone = $this->normalizePhone($phone);

        $code = (string) random_int(100000, 999999);
        $hash = hash('sha256', $code);

        // ⬇️ Default TTL 30 menit (bisa diubah lewat .env OTP_EXP_MINUTES)
        $expMinutes = (int) env('OTP_EXP_MINUTES', 30);

        $otp = OtpCode::create([
            'phone'        => $phone,
            'code_hash'    => $hash,
            'expires_at'   => now()->addMinutes($expMinutes),
            'attempts'     => 0,
            'resent_count' => 0,
            'last_sent_at' => now(),
            'verified'     => false,
        ]);

        $msg = "*Konek Membership*\nKode OTP Anda: *{$code}*\nBerlaku {$expMinutes} menit. Jangan bagikan ke siapa pun.\n\nJika ini bukan Anda, abaikan pesan ini.";
        $res = $this->fonnte->sendMessage($phone, $msg);

        if (!$res['ok']) {
            // Jika gagal kirim, hapus record OTP barusan agar tidak menggantung
            $otp->delete();
            $detail = $res['body']['reason'] ?? 'Gagal mengirim OTP';
            return [false, "Gagal mengirim OTP: {$detail}"];
        }

        return [true, 'OTP terkirim.'];
    }

    /** Verifikasi OTP yang dikirim ke nomor */
    public function verifyOtp(string $phone, string $code): array
    {
        $phone = $this->normalizePhone($phone);

        $otp = OtpCode::where('phone', $phone)
            ->where('verified', false)
            ->latest('created_at')
            ->first();

        if (!$otp) {
            return [false, 'OTP tidak ditemukan. Minta OTP baru.'];
        }

        if ($otp->isExpired()) {
            return [false, 'OTP kedaluwarsa. Minta OTP baru.'];
        }

        if ($otp->attempts >= (int) env('OTP_MAX_ATTEMPTS', 5)) {
            return [false, 'Percobaan verifikasi melebihi batas. Minta OTP baru.'];
        }

        $otp->increment('attempts');

        $inputHash = hash('sha256', trim($code));
        if (!hash_equals($otp->code_hash, $inputHash)) {
            return [false, 'Kode OTP salah.'];
        }

        // Valid → tandai verified
        $otp->update(['verified' => true]);

        // Buat/temukan user & verifikasi nomor
        $user = User::firstOrCreate(['phone' => $phone], [
            'name'               => null,
            'phone_verified_at'  => now(),
        ]);

        if (!$user->phone_verified_at) {
            $user->update(['phone_verified_at' => now()]);
        }

        return [true, $user];
    }
}
