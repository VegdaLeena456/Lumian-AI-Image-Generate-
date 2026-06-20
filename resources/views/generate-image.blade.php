<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Bootstrap demo</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">

    <style>
        .loader {
            width: 40px;
            height: 40px;
            border: 4px solid #ddd;
            border-top: 4px solid #4da0ff;
            border-radius: 50%;
            animation: spinner 1s linear infinite;
        }

        @keyframes spinner {
            0% {
                transform: rotate(0deg);
            }

            100% {
                transform: rotate(360deg)
            }
        }
    </style>
</head>

<body>
    <div class="container">
        <div class="row align-items-center justify-content-center">
            <div class="col-7">
                <div class="card mt-5">
                    <div class="card-header">
                        <h1 class="mb-3 text-center">Generate Image</h1>
                    </div>
                    <div class="card-body">

                        @if ($errors->any())
                            <div class="alert alert-danger alert-dismissible fade show my-3" role="alert">
                                @foreach ($errors->all() as $error)
                                    <p class="mb-0">⚠️ {{ $error }}</p>
                                @endforeach
                                <button type="button" class="btn-close" data-bs-dismiss="alert"
                                    aria-label="Close"></button>
                            </div>
                        @endif

                        @if (session('error'))
                            <div class="alert alert-danger alert-dismissible fade show my-3" role="alert">
                                ⚠️ {{ session('error') }}
                                <button type="button" class="btn-close" data-bs-dismiss="alert"
                                    aria-label="Close"></button>
                            </div>
                        @endif

                        <form action=" {{ route('generate-image') }}" method="post" id="imageForm" class="d-flex align-items-center" style="position: relative">
                            @csrf
                            <input type="text" name="prompt" placeholder="Enter image prompt..."
                                class="form-control w-100 p-2 mb-3" required>
                                <button type="submit" class="btn btn-primary w-25 text-center py-2" style="position:absolute; top:1px; right: 1px;">Generate Image</button>
                        </form>
                        <hr>
                        <div class="d-flex align-items-center justify-content-center">
                            <div id="loader" class="loader mb-3" style="display: none"></div>
                        </div>

                        <div class="mt-4">
                            <img id="previewImage" alt="">
                        </div>

                        @if (isset($image))
                            <img src="{{ asset('images/' . $image) }}" class="mt-5 rounded" alt="">
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        const imageForm = document.getElementById('imageForm');
        imageForm.addEventListener('submit', async function (e) {
            e.preventDefault();
        })
    </script>
</body>

</html>
