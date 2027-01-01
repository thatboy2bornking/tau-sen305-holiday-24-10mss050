@extends('layouts.app')

@section('title', 'Categories')

@section('content')
    <section class="page-hero">
        <div class="container">
            <p class="section-kicker">Browse by topic</p>
            <h1>Categories</h1>
            <p>Every topic covered on the blog, with the number of published articles in each category.</p>
        </div>
    </section>

    <section class="section-tight">
        <div class="container">
            @if ($categories->isNotEmpty())
                <div class="row g-3">
                    @foreach ($categories as $category)
                        <div class="col-sm-6 col-lg-4">
                            <a href="{{ route('categories.show', $category->slug) }}" class="category-card">
                                <span>
                                    <span class="category-card-name">{{ $category->name }}</span>
                                    <span class="category-card-count">{{ $category->published_posts_count }} {{ \Illuminate\Support\Str::plural('published article', $category->published_posts_count) }}</span>
                                </span>
                                <span class="category-card-arrow" aria-hidden="true">&rarr;</span>
                            </a>
                        </div>
                    @endforeach
                </div>
            @else
                <x-empty-state title="No categories yet"
                    message="Categories will appear here once they have been created." />
            @endif
        </div>
    </section>
@endsection
