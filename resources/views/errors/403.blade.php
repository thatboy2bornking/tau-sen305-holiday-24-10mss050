@extends('layouts.app')

@section('title', 'Access Denied')

@section('content')
    <section class="section">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <div class="empty-state py-5">
                        <span class="empty-state-mark" aria-hidden="true">403</span>
                        <h1 class="h2 mb-2">You don&rsquo;t have permission to access this page</h1>
                        <p>
                            This area belongs to another account or requires additional permissions.
                            If you believe this is a mistake, return to your dashboard and try again.
                        </p>
                        <div class="d-flex flex-wrap justify-content-center gap-2">
                            @auth
                                <a href="{{ route('dashboard') }}" class="btn btn-primary">Go to Dashboard</a>
                            @else
                                <a href="{{ route('login') }}" class="btn btn-primary">Log In</a>
                            @endauth
                            <a href="{{ route('home') }}" class="btn btn-outline-primary">Back to Home</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
