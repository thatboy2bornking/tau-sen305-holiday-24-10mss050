@extends('layouts.app')

@section('title', 'Articles')

@php
    $hasFilters = $search !== '' || $categorySlug !== '';
@endphp

@section('content')
    <section class="page-hero">
        <div class="container">
            <p class="section-kicker">The blog</p>
            <h1>All Articles</h1>
            <p>Browse every published article. Search by keyword or narrow the list to a single category.</p>
        </div>
    </section>

    <section class="section-tight">
        <div class="container">
            {{-- Search & filter form --}}
            <form method="GET" action="{{ route('posts.index') }}" class="filter-card mb-4" role="search" aria-label="Search and filter articles">
                <div class="row g-3 align-items-end">
                    <div class="col-lg-5">
                        <label for="search" class="form-label">Search articles</label>
                        <input type="search" id="search" name="search" value="{{ $search }}"
                            class="form-control" placeholder="Search by title or content&hellip;" maxlength="100">
                    </div>

                    <div class="col-sm-6 col-lg-4">
                        <label for="category" class="form-label">Category</label>
                        <select id="category" name="category" class="form-select">
                            <option value="">All categories</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->slug }}" @selected($categorySlug === $category->slug)>
                                    {{ $category->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-sm-6 col-lg-3 d-flex gap-2">
                        <button type="submit" class="btn btn-primary flex-grow-1">Apply Filters</button>
                        @if ($hasFilters)
                            <a href="{{ route('posts.index') }}" class="btn btn-outline-dark">Clear</a>
                        @endif
                    </div>
                </div>
            </form>

            {{-- Result summary --}}
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
                <p class="mb-0 text-muted">
                    @if ($posts->total() > 0)
                        Showing <strong class="text-body">{{ $posts->firstItem() }}&ndash;{{ $posts->lastItem() }}</strong>
                        of <strong class="text-body">{{ $posts->total() }}</strong>
                        {{ \Illuminate\Support\Str::plural('article', $posts->total()) }}
                    @else
                        No articles found
                    @endif
                </p>

                @if ($hasFilters)
                    <div class="active-filters">
                        <span>Active filters:</span>
                        @if ($search !== '')
                            <span class="filter-chip">Search: &ldquo;{{ $search }}&rdquo;</span>
                        @endif
                        @if ($categorySlug !== '')
                            <span class="filter-chip">
                                Category: {{ $activeCategory?->name ?? $categorySlug }}
                            </span>
                        @endif
                    </div>
                @endif
            </div>

            {{-- Results --}}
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
                <x-empty-state title="No articles match your filters"
                    message="Try a different keyword, choose another category, or clear the filters to see every published article.">
                    @if ($hasFilters)
                        <a href="{{ route('posts.index') }}" class="btn btn-primary">Clear Filters</a>
                    @endif
                </x-empty-state>
            @endif
        </div>
    </section>
@endsection
