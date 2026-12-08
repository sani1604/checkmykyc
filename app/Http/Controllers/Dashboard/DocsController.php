<?php

namespace App\Http\Controllers\Dashboard;

use App\Models\ApiService;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;

class DocsController extends Controller
{
    public function index()
    {
        $organisation = Auth::user()->organisation;

        $categories = \App\Models\ApiCategory::where('status', 'active')
            ->orderBy('sort_order')
            ->with(['services' => fn ($q) => $q->where('status', 'enabled')->orderBy('name')])
            ->get()
            ->filter(fn ($c) => $c->services->isNotEmpty());

        $examplePan = <<<'JSON'
{
  "pan": "ABCDE1234F",
  "name_as_per_pan": "ASHUTOSH SINGH",
  "date_of_birth": "30/12/1995",
  "consent": true,
  "reason": "For onboarding customers"
}
JSON;

        return view('dashboard.docs', compact('organisation', 'categories', 'examplePan'));
    }
}
