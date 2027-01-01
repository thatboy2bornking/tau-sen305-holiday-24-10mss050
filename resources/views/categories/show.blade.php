@extends('layouts.app')

@section('title', e($category->name))

@section('content')
    <section class="page-hero">
        <div class="container">
            <nav aria-label="Breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('categories.index') }}">Categories</a></li>
                    <li class="breadcrumb-item active" aria-current="page">{{ $category->name }}</li>
                </ol>
            </nav>

            <p class="section-kicker">Category</p>
            <h1>{{ $category->name }}</h1>
            <p>
                {{ $posts->total() }} published {{ \Illuminate\Support\Str::plural('article', $posts->total()) }} in this category.
            </p>
        </div>
    </section>

    <section class="section-tight">
        <div class="container">
            @if ($posts->isNotEmpty())
                <div class="row g-4">
                    @foreach ($posts as $post)
                        <div class="col-md-6 col-lg-4">
                            <x-post-card :post="$post" />
                        </div>
                    @endforeach
                </div>

                <x-pagination :paginator="$posts" />
            @else
                <x-empty-state title="No published articles in this category yet"
                    message="When a writer publishes an article in this category it will appear here.">
                    <a href="{{ route('categories.index') }}" class="btn btn-primary">Browse Other Categories</a>
                </x-empty-state>
            @endif
        </div>
    </section>
@endsection
