<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class ProfileController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $u = $request->user();

        return response()->json([
            'status' => true,
            'data' => [
                'id'           => $u->id,
                'name'         => $u->name,
                'full_name'    => $u->full_name,
                'phone_masked' => $this->maskPhone($u->phone),
                'phone'        => $u->phone,
            ],
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $u = $request->user();

        $data = $request->validate([
            'name'      => ['required','string','min:2','max:50'],
            'full_name' => ['nullable','string','min:2','max:100'],
        ]);

        // Simpan eksplisit; forceFill bypass fillable bila dibutuhkan
        $u->forceFill([
            'name'      => trim($data['name']),
            'full_name' => array_key_exists('full_name', $data) ? trim((string)$data['full_name']) : null,
        ])->save();

        return response()->json([
            'status'  => true,
            'message' => 'Profil berhasil diperbarui.',
            'data'    => [
                'id'           => $u->id,
                'name'         => $u->name,
                'full_name'    => $u->full_name,
                'phone_masked' => $this->maskPhone($u->phone),
            ],
        ]);
    }

    private function maskPhone(?string $phone): ?string
    {
        if (!$phone) return null;
        $len = strlen($phone);
        if ($len <= 4) return str_repeat('*', $len);
        return substr($phone, 0, 3) . str_repeat('*', max(0, $len - 5)) . substr($phone, -2);
    }
}
