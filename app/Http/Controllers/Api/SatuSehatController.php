<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\SatuSehatService;
use Illuminate\Support\Facades\Http;

class SatuSehatController extends Controller
{
    protected $satuSehatService;
    protected $fhirBaseUrl;

    public function __construct(SatuSehatService $satuSehatService)
    {
        $this->satuSehatService = $satuSehatService;
        // Ambil base URL dari config agar selalu dinamis (Staging/Production)
        $this->fhirBaseUrl = rtrim(config('services.satusehat.base_url'), '/');
    }

    /**
     * Endpoint: POST /api/get-token
     */
    public function getToken()
    {
        try {
            $token = $this->satuSehatService->getAccessToken();
            return response()->json(['access_token' => $token]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Endpoint: POST /api/identity/nik
     */
    public function getIdentityByNik(Request $request)
    {
        // Validasi input dari body request
        $request->validate([
            'nik' => 'required|string|min:16|max:16'
        ]);

        $nik = $request->input('nik');

        try {
            // 1. Ambil token (Otomatis dari Cache jika masih valid)
            $token = $this->satuSehatService->getAccessToken();

            // 2. Request ke FHIR Kemkes
            $response = Http::withToken($token)
                ->withoutVerifying() // Sesuai kode Python verify=False
                ->get("{$this->fhirBaseUrl}/fhir-r4/v1/Patient", [
                    'identifier' => "https://fhir.kemkes.go.id/id/nik|{$nik}"
                ]);

            if ($response->failed()) {
                return response()->json(['error' => 'Gagal fetch FHIR: ' . $response->body()], $response->status());
            }

            $data = $response->json();

            // 3. Cek apakah pasien ditemukan
            if (empty($data['entry'])) {
                return response()->json(['error' => 'No data found'], 404);
            }

            // 4. Parsing response sesuai kode Python
            $resource = $data['entry'][0]['resource'];
            return response()->json([
                'id' => $resource['id'] ?? null,
                'name' => $resource['name'][0]['text'] ?? null,
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Endpoint: POST /api/identity/search
     */
    public function getIdentityBySearch(Request $request)
    {
        // Validasi input
        $request->validate([
            'nik' => 'required|string|min:16|max:16',
            'name' => 'required|string'
        ]);

        $nik = $request->input('nik');
        $name = $request->input('name');

        // Ekstrak tanggal lahir dari NIK menggunakan Service
        $birthdate = $this->satuSehatService->extractBirthdateFromNik($nik);
        if (!$birthdate) {
            return response()->json(['error' => 'Format NIK tidak valid'], 400);
        }

        try {
            // 1. Ambil token
            $token = $this->satuSehatService->getAccessToken();

            // 2. Request ke FHIR Kemkes dengan parameter lengkap
            $response = Http::withToken($token)
                ->withoutVerifying()
                ->get("{$this->fhirBaseUrl}/fhir-r4/v1/Patient", [
                    'name' => $name,
                    'birthdate' => $birthdate,
                    'identifier' => "https://fhir.kemkes.go.id/id/nik|{$nik}"
                ]);

            if ($response->failed()) {
                return response()->json(['error' => 'Gagal fetch FHIR: ' . $response->body()], $response->status());
            }

            $data = $response->json();

            if (empty($data['entry'])) {
                return response()->json(['error' => 'No data found'], 404);
            }

            // 3. Parsing response mapping data wilayah (Extensions)
            $resource = $data['entry'][0]['resource'];
            $address = $resource['address'][0] ?? [];
            $extensions = $address['extension'][0]['extension'] ?? [];

            $adminCodes = [];
            foreach ($extensions as $ext) {
                if (isset($ext['url']) && isset($ext['valueCode'])) {
                    $adminCodes[$ext['url']] = $ext['valueCode'];
                }
            }

            return response()->json([
                'id' => $resource['id'] ?? null,
                'name' => $resource['name'][0]['text'] ?? null,
                'birthDate' => $resource['birthDate'] ?? null,
                'gender' => $resource['gender'] ?? null,
                'province' => $adminCodes['province'] ?? null,
                'regency' => $adminCodes['city'] ?? null,
                'district' => $adminCodes['district'] ?? null,
                'village' => $adminCodes['village'] ?? null,
                'line' => $address['line'][0] ?? null,
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
}
