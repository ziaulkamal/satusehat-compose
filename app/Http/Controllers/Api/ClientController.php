<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Client;
use Illuminate\Support\Str;

class ClientController extends Controller
{
    public function index()
    {
        return response()->json(Client::all());
    }

    public function store(Request $request)
    {
        $request->validate(['nama_instansi' => 'required|string']);

        $client = Client::create([
            'nama_instansi' => $request->input('nama_instansi'),
            'client_id' => Str::random(32),
            'client_secret' => Str::random(64),
            'status' => 'active',
        ]);

        return response()->json([
            'message' => 'Client berhasil dibuat',
            'client_id' => $client->client_id,
            'client_secret' => $client->client_secret, // Exposed only once upon creation
        ]);
    }

    public function toggleStatus($id)
    {
        $client = Client::findOrFail($id);
        $client->status = $client->status === 'active' ? 'inactive' : 'active';
        $client->save();

        return response()->json(['message' => "Status diubah menjadi {$client->status}"]);
    }

    public function destroy($id)
    {
        Client::findOrFail($id)->delete();
        return response()->json(['message' => 'Client berhasil dihapus']);
    }
}
