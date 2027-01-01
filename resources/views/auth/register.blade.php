@extends('layouts.app')

@section('title', 'Create Account')

@section('content')
    <section class="auth-section">
        <div class="container">
            <div class="auth-card auth-card-wide">
                <span class="auth-badge">
                    <span class="brand-mark" aria-hidden="true">T</span>
                    TAU-SEN Blog
                </span>

                <h1 class="auth-heading">Create your account</h1>
                <p class="auth-sub">Join the community to publish posts and comment on articles.</p>

                <form method="POST" action="{{ route('register.store') }}">
                    @csrf

                    <div class="mb-3">
                        <label for="name" class="form-label">
                            Full name <span class="text-danger" aria-hidden="true">*</span>
                        </label>
                        <input type="text" id="name" name="name" value="{{ old('name') }}"
                            class="form-control @error('name') is-invalid @enderror"
                            autocomplete="name" maxlength="255" required autofocus
                            placeholder="e.g. Ada Lovelace"
                            @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
                        <x-form-error name="name" id="name-error" />
                    </div>

                    <div class="mb-3">
                        <label for="email" class="form-label">
                            Email address <span class="text-danger" aria-hidden="true">*</span>
                        </label>
                        <input type="email" id="email" name="email" value="{{ old('email') }}"
                            class="form-control @error('email') is-invalid @enderror"
                            autocomplete="email" inputmode="email" maxlength="255" required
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
                            autocomplete="new-password" required
                            aria-describedby="password-hint @error('password') password-error @enderror"
                            @error('password') aria-invalid="true" @enderror>
                        <div id="password-hint" class="form-text">
                            At least 8 characters, including at least one letter and one number.
                        </div>
                        <x-form-error name="password" id="password-error" />
                    </div>

                    <div class="mb-4">
                        <label for="password_confirmation" class="form-label">
                            Confirm password <span class="text-danger" aria-hidden="true">*</span>
                        </label>
                        <input type="password" id="password_confirmation" name="password_confirmation"
                            class="form-control" autocomplete="new-password" required
                            placeholder="Type your password again">
                    </div>

                    <button type="submit" class="btn btn-primary btn-lg w-100">Create Account</button>
                </form>

                <p class="auth-alt">
                    Already have an account?
                    <a href="{{ route('login') }}" class="fw-semibold">Sign in instead</a>
                </p>
            </div>
        </div>
    </section>
@endsection
