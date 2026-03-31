<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Redis;
use App\Models\Client;

class MonitorController extends Controller
{
    public function dashboard()
    {
        // Instead of inline HTML, returning a view is standard.
        // Create resources/views/monitor/dashboard.blade.php
        return view('monitor.dashboard');
    }

    public function clients()
    {
        $clients = Client::all();
        // Create resources/views/monitor/clients.blade.php
        return view('monitor.clients', compact('clients'));
    }

    public function fetchLogs()
    {
        $logs = Redis::lrange('request_logs', 0, -1);
        $decodedLogs = array_map(fn($log) => json_decode($log, true), $logs);

        return response()->json(['logs' => $decodedLogs]);
    }
}
