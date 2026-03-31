<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Models\Client;
use Illuminate\Support\Facades\Log;

class VerifyClientSignature
{
    public function handle(Request $request, Closure $next)
    {
        $clientId = $request->header('x-client-id');
        $signature = $request->header('x-signature');

        if (!$clientId || !$signature) {
            return response()->json(['error' => 'Missing client_id or signature headers'], 401);
        }

        $client = Client::where('client_id', $clientId)->first();

        if (!$client) {
            return response()->json(['error' => 'Client ID tidak dikenal'], 401);
        }

        if ($client->status !== 'active') {
            return response()->json(['error' => 'Client tidak aktif'], 403);
        }

        $data = $request->all();

        // Optional Timestamp Anti-Replay Attack Check
        if (isset($data['timestamp'])) {
            if (abs(time() - (int) $data['timestamp']) > 300) {
                return response()->json(['error' => 'Expired request'], 401);
            }
        }

        // Build Canonical String
        ksort($data);
        $canonicalParts = [];
        foreach ($data as $key => $value) {
            $canonicalParts[] = "$key=$value";
        }
        $canonicalString = implode('&', $canonicalParts);

        // Compute HMAC
        $computedSignature = hash_hmac('sha256', $canonicalString, $client->client_secret);

        if (!hash_equals($computedSignature, $signature)) {
            return response()->json(['error' => 'Invalid signature'], 401);
        }

        // Attach client to request for future use
        $request->attributes->add(['api_client' => $client]);

        return $next($request);
    }
}
