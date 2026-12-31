<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

// Contador do site (public/site). Sem sessão nem cookie: guarda só o total do dia.
Route::post('/acesso/{evento}', function (Request $request, string $evento) {
    if (! preg_match('/bot|crawl|spider|preview|headless/i', $request->userAgent() ?? 'bot')) {
        DB::select('select painel.contar_acesso(?)', [$evento]);
    }

    return response()->noContent();
})->whereIn('evento', ['visitante', 'abertura', 'android', 'windows'])
    ->withoutMiddleware('web')->middleware('throttle:30,1');
