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

        // One menu entry per level; each carries 'level' as a route default so the
        // sidebar needs nothing more than a route name.
        foreach (\App\Models\Customer::RANKINGS as $level => $label) {
            Route::get('sales/client-ranking/' . $level, [App\Http\Controllers\Sales\ClientRankingController::class, 'index'])
                ->name('sales.client.ranking.' . $level)
                ->defaults('level', $level);
        }

        Route::post('sales/client-ranking/{customer}/ranking', [App\Http\Controllers\Sales\ClientRankingController::class, 'updateRanking'])
            ->name('sales.client.ranking.update');

    });
