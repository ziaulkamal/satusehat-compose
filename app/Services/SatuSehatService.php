<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;

class SatuSehatService
{
    protected $baseUrl;
    protected $clientId;
    protected $clientSecret;

    public function __construct()
    {
        $this->baseUrl = config('services.satusehat.base_url');
        $this->clientId = config('services.satusehat.client_id');
        $this->clientSecret = config('services.satusehat.client_secret');
    }

    public function getAccessToken()
    {
        return Cache::remember('satusehat_token', 10800 - 30, function () {

            // 1. Masukkan grant_type LANGSUNG ke dalam URL persis seperti kode Python
            $url = rtrim($this->baseUrl, '/') . '/oauth2/v1/accesstoken?grant_type=client_credentials';

            // 2. Kirim client_id dan client_secret sebagai form-urlencoded
            $response = Http::asForm()
                ->withHeaders([
                    'Content-Type' => 'application/x-www-form-urlencoded'
                ])
                ->post($url, [
                    'client_id' => $this->clientId,
                    'client_secret' => $this->clientSecret,
                ]);

            if ($response->failed()) {
                throw new \Exception('Gagal ambil token Kemkes: ' . $response->body());
            }

            $data = $response->json();

            if (!isset($data['access_token'])) {
                throw new \Exception('Token tidak ditemukan dalam response: ' . json_encode($data));
            }

            return $data['access_token'];
        });
    }

    public function extractBirthdateFromNik(string $nik): ?string
    {
        if (strlen($nik) < 12) return null;

        $day = (int) substr($nik, 6, 2);
        $month = (int) substr($nik, 8, 2);
        $year = (int) substr($nik, 10, 2);

        if ($day > 40) {
            $day -= 40;
        }

        $fullYear = ($year <= 25) ? 2000 + $year : 1900 + $year;

        return sprintf('%04d-%02d-%02d', $fullYear, $month, $day);
    }
}
