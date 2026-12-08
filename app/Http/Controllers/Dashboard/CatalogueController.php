<?php

namespace App\Http\Controllers\Dashboard;

use App\Models\ApiCategory;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;

class CatalogueController extends Controller
{
    public function index()
    {
        $organisation = Auth::user()->organisation;

        $categories = ApiCategory::where('status', 'active')
            ->with(['services' => fn ($q) => $q->enabled()->orderBy('name')])
            ->orderBy('sort_order')
            ->get()
            ->filter(fn ($c) => $c->services->isNotEmpty());

        return view('dashboard.catalogue', compact('organisation', 'categories'));
    }
}
