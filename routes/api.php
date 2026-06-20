<?php

use App\Http\Controllers\GeminiImageGenerateController;
use App\Http\Controllers\ImageGenerateController;
use App\Http\Controllers\OpenAiImageGenerator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');


Route::post('image/generate', [OpenAiImageGenerator::class, 'openAiImageGenerate']);
Route::post('image/generate/gemini', [GeminiImageGenerateController::class, 'geminiImageGenerate']);
