<?php

namespace App\Http\Controllers\Admin;

use App\Models\ApiLog;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class LogController extends Controller
{
    public function index(Request $request)
    {
        $query = ApiLog::with(['organisation', 'service', 'provider'])->latest();

        if ($q = trim((string) $request->query('q'))) {
            $query->where('request_id', 'like', "%{$q}%");
        }
        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        $logs = $query->paginate(25)->withQueryString();
        $selected = null;
        if ($request->query('view')) {
            $selected = ApiLog::where('request_id', $request->query('view'))->first();
        }

        return view('admin.logs.index', compact('logs', 'selected'));
    }
}
