<?php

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
