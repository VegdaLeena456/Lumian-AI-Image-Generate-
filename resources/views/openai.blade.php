<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lumian AI - Laravel</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>
        body {
            background-color: #050505;
            color: white;
        }

        .glass {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
    </style>
</head>

<body class="min-h-screen p-8">
    {{-- <nav class="text-start">
        <a href=" {{ route('gemini') }} " class="text-gray-300">Generate With Gemini</a>
    </nav> --}}

    <nav class="text-start flex align-center justify-between">
        <div>
            <h3 class="text-orange-500 text-3xl">LUMIAN AI</h3>
            <div class="text-gray-400">Image Generator</div>
        </div>
        <a href=" {{ route('gemini') }} " class="text-gray-300">Generate With Gemini</a>
    </nav>
    <div class="max-w-4xl mx-auto" x-data="imageGenerator()">
        <header class="text-center mb-12">

            <h1 class="text-6xl font-black tracking-tighter mb-2">OpenAI Image Generator AI</h1>
            <p class="text-gray-400 mt-5">Transform your imagination into visual reality with advanced neural
                generation. Cyberpunk city in the rain
            </p>
        </header>

        <div class="glass p-6 rounded-3xl mb-8">
            <div class="flex gap-4">
                <input type="text" x-model="prompt" placeholder="Cyberpunk city in the rain..."
                    class="flex-1 bg-black/40 border border-white/10 rounded-xl px-6 py-4 focus:outline-none focus:border-orange-500">
                <button @click="generate()" :disabled="loading"
                    class="bg-orange-600 hover:bg-orange-500 px-8 py-4 rounded-xl font-bold disabled:opacity-50">
                    <span x-show="!loading">Generate</span>
                    <span x-show="loading">Creating...</span>
                </button>
            </div>

            <!-- Error Display -->
            <div x-show="error"
                class="mt-4 p-4 bg-red-500/10 border border-red-500/30 rounded-2xl text-red-400 text-sm">
                ⚠️ <span x-text="error"></span>
            </div>
        </div>

        <div
            class="relative aspect-square w-full max-w-xl mx-auto glass rounded-3xl overflow-hidden flex items-center justify-center">
            <template x-if="imageUrl">
                <img :src="imageUrl" class="w-full h-full object-cover">
            </template>
            <template x-if="!imageUrl && !loading">
                <p class="text-gray-600">Your image will appear here</p>
            </template>
            <div x-show="loading" class="text-center">
                <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-orange-500 mx-auto mb-4"></div>
                <p class="text-orange-500">Image Generating...</p>
            </div>
        </div>
    </div>

    <script>
        function imageGenerator() {
            return {
                prompt: '',
                imageUrl: null,
                loading: false,
                error: null,

                async generate() {
                    if (!this.prompt.trim()) return;

                    this.loading = true;
                    this.error = null;
                    this.imageUrl = null;

                    try {
                        const response = await fetch(
                        '{{ route('gemini.generate') }}', { // Change route name if different
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}'
                            },
                            body: JSON.stringify({
                                prompt: this.prompt
                            })
                        });

                        const data = await response.json();

                        if (response.ok && data.status && data.url) {
                            this.imageUrl = data.url;
                        } else {
                            this.error = data.error || data.message || 'Failed to generate image';
                        }
                    } catch (e) {
                        this.error = 'Network error. Please try again.';
                        console.error(e);
                    } finally {
                        this.loading = false;
                    }
                }
            }
        }
    </script>
</body>

</html>
