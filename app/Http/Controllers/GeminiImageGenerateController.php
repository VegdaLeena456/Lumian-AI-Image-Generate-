<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Laravel\Ai\Image;

class GeminiImageGenerateController extends Controller
{
    public function geminiImageGenerate(Request $request)
{
    $request->validate([
        'prompt' => 'required|string|max:2000'
    ]);

    try {
        $prompt = $request->input('prompt');
        
        $image = Image::of($prompt)->generate(provider: 'gemini');
        
        // Store in public disk
        $path = $image->store('', 'public');

        return response()->json([
            'status' => true,
            'message' => 'Image generated successfully',
            'prompt' => $prompt,
            'path' => $path,
            'url' => asset('storage/' . ltrim($path, '/')), 
        ]);
    } catch (\Exception $e) {
        Log::error('OpenAI Image Error: ' . $e->getMessage());
        
        return response()->json([
            'status' => false,
            'error' => $e->getMessage()
        ], 500);
    }
}
}
