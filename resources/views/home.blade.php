@extends('layouts.app')

@section('title', 'Home')

@section('content')
    {{-- Hero --}}
    <section class="hero">
        <div class="container">
            <div class="row align-items-center g-5">
                <div class="col-lg-7">
                    <span class="hero-eyebrow">TAU-SEN 305 &middot; Multi-User Blog</span>
                    <h1 class="hero-title">Stories, ideas and <em>practical guides</em> for curious minds.</h1>
                    <p class="hero-lead">
                        A community blog where students and writers share what they are learning about
                        technology, education, research, career growth and campus life.
                    </p>

                    <div class="d-flex flex-wrap gap-3 mt-4">
                        <a href="{{ route('posts.index') }}" class="btn btn-primary btn-lg px-4">Browse Articles</a>
                        <a href="{{ route('categories.index') }}" class="btn btn-outline-dark btn-lg px-4">Explore Topics</a>
                    </div>

                    <div class="hero-stats">
                        <div class="hero-stat">
                            <strong>{{ $stats['posts'] }}</strong>
                            <span>Published Articles</span>
                        </div>
                        <div class="hero-stat">
                            <strong>{{ $stats['categories'] }}</strong>
                            <span>Categories</span>
                        </div>
                        <div class="hero-stat">
                            <strong>{{ $stats['authors'] }}</strong>
                            <span>Writers</span>
                        </div>
                    </div>
                </div>

                <div class="col-lg-5">
                    @if ($featuredPost)
                        <div class="hero-feature">
                            <div class="hero-feature-card">
                                <span class="hero-feature-label">Latest Story</span>
                                <div>
                                    <a href="{{ route('categories.show', $featuredPost->category->slug) }}" class="category-pill">
                                        {{ $featuredPost->category->name }}
                                    </a>
                                </div>
                                <h2 class="hero-feature-title">
                                    <a href="{{ route('posts.show', $featuredPost->slug) }}">{{ $featuredPost->title }}</a>
                                </h2>
                                <p class="hero-feature-excerpt">
                                    {{ \Illuminate\Support\Str::limit(\Illuminate\Support\Str::squish(strip_tags($featuredPost->body)), 150) }}
                                </p>

                                <div class="d-flex align-items-center justify-content-between gap-3">
                                    <div class="author-chip">
                                        <x-avatar :name="$featuredPost->user->name" />
                                        <div class="overflow-hidden">
                                            <span class="d-block text-truncate fw-semibold small">{{ $featuredPost->user->name }}</span>
                                            <time class="d-block small text-muted" datetime="{{ $featuredPost->published_at->toDateString() }}">
                                                {{ $featuredPost->published_at->format('M j, Y') }}
                                            </time>
                                        </div>
                                    </div>
                                    <a href="{{ route('posts.show', $featuredPost->slug) }}" class="btn btn-sm btn-primary">
                                        Read <span aria-hidden="true">&rarr;</span>
                                    </a>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </section>

    {{-- Latest articles --}}
    <section class="section" aria-labelledby="latest-articles-heading">
        <div class="container">
            <div class="section-head">
                <div>
                    <p class="section-kicker">Fresh from the blog</p>
                    <h2 class="section-title" id="latest-articles-heading">Latest Articles</h2>
                </div>
                <a href="{{ route('posts.index') }}" class="btn btn-outline-primary">
                    View All Posts <span aria-hidden="true">&rarr;</span>
                </a>
            </div>

            @if ($posts->isNotEmpty())
                <div class="row g-4">
                    @foreach ($posts as $post)
                        <div class="col-md-6 col-lg-4">
                            <x-post-card :post="$post" />
                        </div>
                    @endforeach
                </div>
            @else
                <x-empty-state title="No articles have been published yet"
                    message="As soon as a writer publishes a post it will appear here. Check back soon." />
            @endif

            <x-pagination :paginator="$posts" />
        </div>
    </section>

    {{-- Featured categories --}}
    <section class="section pt-0" aria-labelledby="featured-categories-heading">
        <div class="container">
            <div class="section-head">
                <div>
                    <p class="section-kicker">Find your interest</p>
                    <h2 class="section-title" id="featured-categories-heading">Explore Topics</h2>
                </div>
                <a href="{{ route('categories.index') }}" class="btn btn-outline-primary">
                    All Categories <span aria-hidden="true">&rarr;</span>
                </a>
            </div>

            @if ($categories->isNotEmpty())
                <div class="row g-3">
                    @foreach ($categories as $category)
                        <div class="col-sm-6 col-lg-4">
                            <a href="{{ route('categories.show', $category->slug) }}" class="category-card">
                                <span>
                                    <span class="category-card-name">{{ $category->name }}</span>
                                    <span class="category-card-count">{{ $category->published_posts_count }} {{ \Illuminate\Support\Str::plural('article', $category->published_posts_count) }}</span>
                                </span>
                                <span class="category-card-arrow" aria-hidden="true">&rarr;</span>
                            </a>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    {{-- Call to action --}}
    <section class="section pt-0">
        <div class="container">
            <div class="cta-band">
                <div class="row align-items-center g-4">
                    <div class="col-lg-8">
                        <h2>Have an idea worth sharing?</h2>
                        <p>
                            Create a free account, write in a clean editor built for focused reading, and publish
                            when you are ready. Your drafts stay private until you decide otherwise.
                        </p>
                    </div>
                    <div class="col-lg-4 text-lg-end">
                        @auth
                            <a href="{{ route('dashboard.posts.create') }}" class="btn btn-light btn-lg px-4">
                                Write a Post <span aria-hidden="true">&rarr;</span>
                            </a>
                        @else
                            <a href="{{ route('register') }}" class="btn btn-light btn-lg px-4">
                                Start Writing <span aria-hidden="true">&rarr;</span>
                            </a>
                        @endauth
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
