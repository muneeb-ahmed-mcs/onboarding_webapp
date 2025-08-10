<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\OnboardingController;

Route::get('/', function(){ return view('welcome'); });

// onboarding entry
Route::get('/onboarding/start', [OnboardingController::class,'start'])->name('onboarding.start');

// show any step
Route::get('/onboarding/{token}/step/{step}', [OnboardingController::class,'showStep'])->name('onboarding.step');
// post step
Route::post('/onboarding/{token}/step/{step}', [OnboardingController::class,'postStep'])->name('onboarding.step.post');

// Admin (landlord) simple tenant list (basic)
Route::get('/landlord/tenants', function(){
    $tenants = \App\Models\Tenant::all();
    return view('landlord.tenants', compact('tenants'));
})->middleware('auth'); // protect this properly in real app
