<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class FonnteService
{
    protected string $baseUrl;
    protected string $token;
    protected string $country;

    public function __construct()
    {
        $this->baseUrl = config('fonnte.base_url');
        $this->token   = config('fonnte.token');
        $this->country = config('fonnte.country', '62');
    }

    public function sendMessage(string $phone, string $message): array
    {
        // Fonnte expects form-data. Authorization header = token (tanpa "Bearer")
        $url = rtrim($this->baseUrl, '/').'/send';

        $response = Http::asForm()
            ->withHeaders(['Authorization' => $this->token])
            ->post($url, [
                'target'      => $phone,      // boleh 08xxx; Fonnte akan replace via countryCode
                'message'     => $message,
                'countryCode' => $this->country,
                'typing'      => false,
            ]);

        return [
            'ok'   => $response->ok() && ($response->json('status') === true),
            'body' => $response->json(),
            'status' => $response->status(),
        ];
    }
}
