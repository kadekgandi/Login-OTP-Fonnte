<?php

namespace App\Http\Controllers;

use App\Services\OtpService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class AuthController extends Controller
{
    public function __construct(protected OtpService $otp) {}

    public function requestOtp(Request $request): JsonResponse
    {
        $data = $request->validate([
            'phone' => ['required','string','min:8','max:20'],
        ]);

        [$ok, $msg] = $this->otp->sendOtp($data['phone']);

        return response()->json([
            'status'  => $ok,
            'message' => $msg,
        ], $ok ? 200 : 422);
    }

    public function resendOtp(Request $request): JsonResponse
    {
        $data = $request->validate([
            'phone' => ['required','string','min:8','max:20'],
        ]);

        [$ok, $msg] = $this->otp->sendOtp($data['phone']);

        return response()->json([
            'status'  => $ok,
            'message' => $msg,
        ], $ok ? 200 : 422);
    }

    public function verifyOtp(Request $request): JsonResponse
    {
        $data = $request->validate([
            'phone'       => ['required','string','min:8','max:20'],
            'code'        => ['required','string','size:6'],
            'device_name' => ['nullable','string','max:100'],
        ]);

        [$ok, $res] = $this->otp->verifyOtp($data['phone'], $data['code']);

        if (!$ok) {
            return response()->json(['status' => false, 'message' => $res], 422);
        }

        $user   = $res;
        $device = $data['device_name'] ?? 'postman';
        $token  = $user->createToken($device)->plainTextToken;

        return response()->json([
            'status'  => true,
            'message' => 'Verifikasi berhasil',
            'token'   => $token,
            'user'    => ['id' => $user->id, 'phone' => $user->phone],
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'status' => true,
            'user'   => $request->user(),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        if ($request->user()) {
            $request->user()->currentAccessToken()?->delete();
        }
        return response()->json(['status' => true, 'message' => 'Logout berhasil']);
    }
}
