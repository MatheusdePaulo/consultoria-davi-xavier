<?php

use App\Http\Controllers\Site\ChatController;
use App\Http\Controllers\Site\DataRequestController;
use App\Http\Controllers\Site\PublicResultPhotoController;
use App\Http\Controllers\Site\PublicReviewPhotoController;
use App\Http\Controllers\Site\SitemapController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Tela de Entrada (home)
|--------------------------------------------------------------------------
*/
Route::view('/', 'pages.entrada')->name('entrada');

/*
|--------------------------------------------------------------------------
| Landing Page
|--------------------------------------------------------------------------
*/
Route::view('/site', 'pages.landing.index')->name('landing');

/*
|--------------------------------------------------------------------------
| Chatbot IA
|--------------------------------------------------------------------------
*/
// Tela de entrada → IA que conversa e classifica o lead (nome, objetivo, atendimento, rotina)
Route::view('/chat', 'pages.chatbot', ['modo' => 'classificacao'])->name('chatbot');

// Landing page (botões "Falar com a IA" / "Ficou com dúvida?") → IA só para tirar dúvidas, sem classificar
Route::view('/chat/duvidas', 'pages.chatbot', ['modo' => 'duvidas'])->name('chatbot.duvidas');

// Back-end do chat: a chave da IA fica no servidor. Limite de uso por IP (AppServiceProvider).
Route::post('/chat/mensagem', [ChatController::class, 'message'])->middleware('throttle:chat')->name('chatbot.message');
Route::post('/chat/lead', [ChatController::class, 'lead'])->middleware('throttle:chat-lead')->name('chatbot.lead');
Route::post('/chat/lead/{lead}/respostas', [ChatController::class, 'answers'])->middleware(['signed:relative', 'throttle:chat'])->name('chatbot.lead.answers');

/*
|--------------------------------------------------------------------------
| LGPD: política, termos e pedidos do titular
|--------------------------------------------------------------------------
*/
Route::view('/privacidade', 'pages.legal.privacy')->name('privacy');
Route::view('/termos-de-uso', 'pages.legal.terms')->name('terms');
Route::get('/exclusao-de-dados', [DataRequestController::class, 'create'])->name('privacy.request');
Route::post('/exclusao-de-dados', [DataRequestController::class, 'store'])->middleware('throttle:data-request')->name('privacy.request.store');

// Sitemap: só páginas públicas e indexáveis (sem chat, painel ou páginas de erro)
Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');

// Fotos de antes/depois aprovadas (o arquivo fica no disco privado)
Route::get('/site/resultados/{result}/{side}', PublicResultPhotoController::class)
    ->whereIn('side', ['antes', 'depois', 'montagem'])
    ->name('site.results.photo');

// Fotos das conversas de depoimento aprovadas e autorizadas
Route::get('/site/depoimentos/{review}/foto/{index}', PublicReviewPhotoController::class)
    ->whereNumber('index')
    ->name('site.reviews.photo');
