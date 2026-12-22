<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PredictionController;
use App\Http\Controllers\RouteAnalyticsController;
use App\Http\Controllers\HistoricalDataController;
use App\Http\Controllers\JourneyPlannerController;
use App\Http\Controllers\SusController;
use App\Http\Controllers\SmartNearbyTransitController;

Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
Route::get('/predict', [PredictionController::class, 'create'])->name('predict.create');
Route::post('/predict', [PredictionController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('predict.store');
Route::get('/routes', [RouteAnalyticsController::class, 'index'])->name('routes.index');
Route::get('/journey-planner', [JourneyPlannerController::class, 'index'])->name('journey-planner.index');
Route::get('/smart-nearby-transit', [SmartNearbyTransitController::class, 'index'])->name('smart-nearby-transit.index');
Route::get('/nearby-transit/stops', [SmartNearbyTransitController::class, 'stops'])->name('smart-nearby-transit.stops');
Route::get('/nearby-transit/demand', [SmartNearbyTransitController::class, 'demand'])
    ->middleware('throttle:30,1')
    ->name('smart-nearby-transit.demand');
Route::get('/historical', [HistoricalDataController::class, 'index'])->name('historical.index');
Route::get('/sus', [SusController::class, 'create'])->name('sus.create');
Route::post('/sus', [SusController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('sus.store');
Route::get('/sus/thanks', [SusController::class, 'thanks'])->name('sus.thanks');
Route::get('/admin/sus/login', [SusController::class, 'login'])->name('sus.login');
Route::post('/admin/sus/login', [SusController::class, 'authenticate'])
    ->middleware('throttle:5,1')
    ->name('sus.authenticate');
Route::post('/admin/sus/logout', [SusController::class, 'logout'])->name('sus.logout');
Route::get('/admin/sus', [SusController::class, 'results'])->middleware('sus.admin')->name('sus.results');
