<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ImageGenerateController extends Controller
{

    // Generate Image using open ai
    public function generateImage(Request $request)
    {

        $request->validate([
            'prompt' => 'required|string',
        ]);

        $prompt = $request->input('prompt');

        $response = Http::withToken(config('services.openai.key'))
            ->post('https://api.openai.com/v1/images/generations', [
                'model' => 'gpt-image-1-mini',
                'prompt' => $prompt,
                'size' => '1024x1024',
            ]);

        if (! $response->successful()) {
            return back()->with('error', 'Image generation Failed: '.($response->json()['error']['message'] ?? 'Unknown error'));
        }

        // Get the base
        $imageBase64 = $response['data'][0]['b64_json'] ?? null;

        if (! $imageBase64) {
            return back()->with('error', 'No image return from Api');
        }

        // convert to image
        $imageData = base64_decode($imageBase64);

        $fileName = 'generated'.time().'.png';

        if (! file_exists(public_path('images'))) {
            mkdir(public_path('images'), 0755, true);
        }

        file_put_contents(public_path('images/'.$fileName), $imageData);

        return view('generate-image', [
            'image' => $fileName,
        ]);
    }

    public function stream(Request $request)
    {
        $request->validate([
            'prompt' => ['required', 'string'],
        ]);

        $prompt = $request->input('prompt');

        return response()->stream(function () use ($prompt) {
            @ini_set('output_buffering', 'off');
            @ini_set('zlib.output_compression', false);
            @ob_implicit_flush(true);

            $sendEvent = function (string $event, array $data) {
                echo "event: {$event}\n";
                echo 'data: '.json_encode($data)."\n\n";
                @ob_flush();
                flush();
            };

            $sendEvent('status', ['message' => 'Connecting to OpenAI...']);

            $ch = curl_init('https://api.openai.com/v1/responses');

            $payload = [
                'model' => 'gpt-5',
                'input' => $prompt,
                'tools' => [
                    ['type' => 'image_generation'],
                ],
                'stream' => true,
            ];

            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_HTTPHEADER => [
                    'Authorization: Bearer '.config('services.openai.key'),
                    'Content-Type: application/json',
                    'Accept: text/event-stream',
                ],
                CURLOPT_POSTFIELDS => json_encode($payload),
                CURLOPT_WRITEFUNCTION => function ($ch, $chunk) use ($sendEvent) {
                    static $buffer = '';

                    $buffer .= $chunk;

                    while (($pos = strpos($buffer, "\n\n")) !== false) {
                        $message = substr($buffer, 0, $pos);
                        $buffer = substr($buffer, $pos + 2);

                        $lines = explode("\n", trim($message));
                        $event = null;
                        $data = '';

                        foreach ($lines as $line) {
                            if (str_starts_with($line, 'event:')) {
                                $event = trim(substr($line, 6));
                            } elseif (str_starts_with($line, 'data:')) {
                                $data .= trim(substr($line, 5));
                            }
                        }

                        if (! $data || $data === '[DONE]') {
                            continue;
                        }

                        $decoded = json_decode($data, true);

                        if (! is_array($decoded)) {
                            return strlen($chunk);
                        }

                        // You can log $event / $decoded once to inspect the exact payload shape.
                        // Different image streaming events may arrive here depending on the tool output.

                        $sendEvent('status', [
                            'message' => 'Receiving streamed response...',
                        ]);

                        // Partial preview case:
                        // If the streamed payload contains a partial base64 image,
                        // emit it to the frontend immediately.
                        if (! empty($decoded['partial_image_b64'])) {
                            $sendEvent('partial_image', [
                                'base64' => $decoded['partial_image_b64'],
                            ]);
                        }

                        // Final image case:
                        // If the payload contains final base64 image data, save it.
                        if (! empty($decoded['image_b64'])) {
                            $fileName = 'generated_'.time().'_'.uniqid().'.png';
                            $dir = public_path('images');

                            if (! file_exists($dir)) {
                                mkdir($dir, 0755, true);
                            }

                            file_put_contents($dir.'/'.$fileName, base64_decode($decoded['image_b64']));

                            $sendEvent('final_image', [
                                'url' => asset('images/'.$fileName),
                            ]);
                        }

                        // Some streams may send structured tool output arrays.
                        // Handle those too.
                        if (! empty($decoded['output']) && is_array($decoded['output'])) {
                            foreach ($decoded['output'] as $item) {
                                if (($item['type'] ?? null) === 'image_generation_call' && ! empty($item['result'])) {
                                    $fileName = 'generated_'.time().'_'.uniqid().'.png';
                                    $dir = public_path('images');

                                    if (! file_exists($dir)) {
                                        mkdir($dir, 0755, true);
                                    }

                                    file_put_contents($dir.'/'.$fileName, base64_decode($item['result']));

                                    $sendEvent('final_image', [
                                        'url' => asset('images/'.$fileName),
                                    ]);
                                }
                            }
                        }

                        if (($decoded['type'] ?? null) === 'response.completed') {
                            $sendEvent('done', ['message' => 'Completed']);
                        }

                        if (($decoded['type'] ?? null) === 'response.failed') {
                            $sendEvent('error', [
                                'message' => $decoded['error']['message'] ?? 'OpenAI image generation failed.',
                            ]);
                        }
                    }

                    return strlen($chunk);
                },
            ]);

            $ok = curl_exec($ch);

            if ($ok === false) {
                $sendEvent('error', [
                    'message' => 'cURL error: '.curl_error($ch),
                ]);
            }

            curl_close($ch);

            $sendEvent('done', ['message' => 'Stream finished']);
        }, 200, [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache, no-transform',
            'X-Accel-Buffering' => 'no',
            'Connection' => 'keep-alive',
        ]);
    }

    // Generate Image using gemini
    public function generateGeminiImage(Request $request)
    {
        $request->validate([
            'prompt' => 'required|string|max:2000',
        ]);

        $apiKey = config('services.gemini.key');
        $prompt = $request->input('prompt');

        // 1. Enhance prompt
        $enhancedPrompt = $this->enhancedPrompt($prompt, $apiKey);

        try {
            // 2. Generate Image
            $response = Http::timeout(180)           // Increased to 180 seconds (3 minutes)
                ->connectTimeout(30)
                ->retry(1, 5000)         // Optional: retry once after 5s
                ->post("https://generativelanguage.googleapis.com/v1beta/models/gemini-3.1-flash-image:generateContent?key={$apiKey}", [
                    'contents' => [
                        [
                            'parts' => [
                                ['text' => $enhancedPrompt],
                            ],
                        ],
                    ],
                    'generationConfig' => [
                        'imageConfig' => ['aspectRatio' => '1:1'],
                    ],
                ]);

            if ($response->failed()) {
                Log::error('Gemini API Error: '.$response->body());
                throw new \Exception('Gemini API Error: '.$response->json()['error']['message'] ?? 'Unknown error');
            }

            $data = $response->json();

            // 'content' is an object, not an array. Remove the [0] after 'content'
            $imagePart = $data['candidates'][0]['content']['parts'][0]['inlineData'];

            return response()->json([
                'url' => "data:{$imagePart['mimeType']};base64,{$imagePart['data']}",
                'prompt' => $enhancedPrompt,
            ]);

        } catch (\Exception $e) {
            Log::error($e->getMessage());

            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    private function enhancedPrompt($keywords, $apiKey)
    {
        if (str_word_count($keywords) > 5) {
            return $keywords;
        }

        $response = Http::timeout(120)
            ->post("https://generativelanguage.googleapis.com/v1beta/models/gemini-3-flash-preview:generateContent?key={$apiKey}", [
                'contents' => [
                    [
                        'parts' => [
                            ['text' => "Expand these keywords into a detailed image prompt: {$keywords}"],
                        ],
                    ],
                ],
                // FIX: For REST API, system_instruction must follow this specific structure
                'system_instruction' => [
                    'parts' => [
                        ['text' => 'You are a prompt engineer. Return only the enhanced text.'],
                    ],
                ],
            ]);

        if ($response->successful()) {
            $data = $response->json();

            return $data['candidates'][0]['content']['parts'][0]['text'] ?? $keywords;
        }

        return $keywords;
    }

    
}
