<?php
use Illuminate\Support\Facades\Route;

Route::prefix('/')
    ->middleware('auth')
    ->group(function () {

        // Client Ranking: the salesperson's own portfolio, split into the four levels.
        // The route group is already behind the 'salesperson' middleware in
        // RouteServiceProvider, so no other role reaches these screens.
        Route::get('sales/client-ranking', [App\Http\Controllers\Sales\ClientRankingController::class, 'index'])
            ->name('sales.client.ranking');

        Route::post('sales/client-ranking/{customer}/ranking', [App\Http\Controllers\Sales\ClientRankingController::class, 'updateRanking'])
            ->name('sales.client.ranking.update');

    });
