@extends('layouts.app')

@section('title', 'Log In')

@section('content')
    <section class="auth-section">
        <div class="container">
            <div class="auth-card">
                <span class="auth-badge">
                    <span class="brand-mark" aria-hidden="true">T</span>
                    TAU-SEN Blog
                </span>

                <h1 class="auth-heading">Welcome back</h1>
                <p class="auth-sub">Sign in to manage your posts and join the conversation.</p>

                <form method="POST" action="{{ route('login.store') }}">
                    @csrf

                    <div class="mb-3">
                        <label for="email" class="form-label">
                            Email address <span class="text-danger" aria-hidden="true">*</span>
                        </label>
                        <input type="email" id="email" name="email" value="{{ old('email') }}"
                            class="form-control @error('email') is-invalid @enderror"
                            autocomplete="email" inputmode="email" required autofocus
                            placeholder="you@example.com"
                            @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                        <x-form-error name="email" id="email-error" />
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label">
                            Password <span class="text-danger" aria-hidden="true">*</span>
                        </label>
                        <input type="password" id="password" name="password"
                            class="form-control @error('password') is-invalid @enderror"
                            autocomplete="current-password" required
                            placeholder="Enter your password"
                            @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                        <x-form-error name="password" id="password-error" />
                    </div>

                    <div class="form-check mb-4">
                        <input type="checkbox" id="remember" name="remember" value="1" class="form-check-input" @checked(old('remember'))>
                        <label for="remember" class="form-check-label">Keep me signed in on this device</label>
                    </div>

                    <button type="submit" class="btn btn-primary btn-lg w-100">Sign In</button>
                </form>

                <p class="auth-alt">
                    New to TAU-SEN Blog?
                    <a href="{{ route('register') }}" class="fw-semibold">Create an account</a>
                </p>
            </div>
        </div>
    </section>
@endsection
