@extends('layouts.app')

@section('title', 'Page Not Found')

@section('content')
    <section class="section">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <div class="empty-state py-5">
                        <span class="empty-state-mark" aria-hidden="true">404</span>
                        <h1 class="h2 mb-2">We couldn&rsquo;t find that page</h1>
                        <p>
                            The page may have been moved, unpublished, or the address may be incorrect.
                            Try browsing the latest articles instead.
                        </p>
                        <div class="d-flex flex-wrap justify-content-center gap-2">
                            <a href="{{ route('home') }}" class="btn btn-primary">Back to Home</a>
                            <a href="{{ route('posts.index') }}" class="btn btn-outline-primary">Browse Articles</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
