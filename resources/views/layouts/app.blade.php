<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="@yield('meta_description', 'TAU-SEN 305 Blog — a multi-user blog sharing practical articles on technology, education, research, career development, campus life and more.')">

    <title>@yield('title', 'Home') — {{ config('app.name', 'TAU-SEN 305 Blog') }}</title>

    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='16' fill='%231e5b43'/%3E%3Ctext x='32' y='45' font-family='Georgia,serif' font-size='38' font-weight='700' text-anchor='middle' fill='white'%3ET%3C/text%3E%3C/svg%3E">

    <link rel="stylesheet" href="{{ asset('assets/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    @stack('styles')
</head>
<body class="@yield('body_class')">
    <a class="visually-hidden-focusable skip-link btn btn-primary position-absolute top-0 start-0 m-2" href="#main-content">
        Skip to main content
    </a>

    @include('partials.navbar')

    <main id="main-content" tabindex="-1">
        <div aria-live="polite">
            @if (session('status'))
                <div class="container mt-3">
                    <x-alert type="success">{{ session('status') }}</x-alert>
                </div>
            @endif

            @if (session('error'))
                <div class="container mt-3">
                    <x-alert type="danger">{{ session('error') }}</x-alert>
                </div>
            @endif

            @if (session('warning'))
                <div class="container mt-3">
                    <x-alert type="warning">{{ session('warning') }}</x-alert>
                </div>
            @endif

            @if (isset($errors) && $errors->any())
                <div class="container mt-3">
                    <x-alert type="danger">
                        <strong>Please correct the following and try again:</strong>
                        <ul class="mb-0 mt-1 ps-3">
                            @foreach ($errors->all() as $message)
                                <li>{{ $message }}</li>
                            @endforeach
                        </ul>
                    </x-alert>
                </div>
            @endif
        </div>

        @yield('content')
    </main>

    @include('partials.footer')

    <script src="{{ asset('assets/bootstrap/bootstrap.bundle.min.js') }}" defer></script>
    <script src="{{ asset('js/app.js') }}" defer></script>
    @stack('scripts')
</body>
</html>
