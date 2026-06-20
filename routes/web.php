<?php

use App\Http\Controllers\GeminiImageGenerateController;
use App\Http\Controllers\ImageGenerateController;
use App\Http\Controllers\OpenAiImageGenerator;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('generate-image');
});

// Route::get('/generate-image', [ImageGenerateController::class, 'generateImage'])->name('generate-image');
// Route::post('/generate/stream', [ImageGenerateController::class, 'stream'])->name('generate-image-stream');
// Route::post('/generate', [ImageGenerateController::class, 'generateGeminiImage'])->name('generate');

Route::get('/gemini', function () {
    return view('generator');
})->name('gemini');
Route::get('/', function () {
    return view('openai');
})->name('openai');


// Ai SDK
Route::post('/generate-openai', [OpenAiImageGenerator::class, 'openAiImageGenerate'])
     ->name('openai.generate');

Route::post('/generate-gemini', [GeminiImageGenerateController::class, 'geminiImageGenerate'])
     ->name('gemini.generate');




