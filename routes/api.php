<?php

use App\Http\Controllers\Api\V1\PanVerifyController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Customer API (PRD §9)
|--------------------------------------------------------------------------
| Base path: api.checkyourkyc.in  (no /api prefix — clients hit /v1/…)
| Auth: Authorization: Bearer cyk_test_… / cyk_live_…  or  X-Api-Key: cyk_…
*/

Route::post('/v1/kyc/pan/verify', PanVerifyController::class)
    ->middleware('api.key')
    ->name('api.v1.pan.verify');
