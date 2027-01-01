@extends('layouts.app')

@section('title', e($post->title))
@section('meta_description', \Illuminate\Support\Str::limit(\Illuminate\Support\Str::squish(strip_tags($post->body)), 155))

@php
    $paragraphs = preg_split('/\R{2,}/', trim($post->body)) ?: [];
    $commentCount = $post->comments->count();
@endphp

@section('content')
    <div class="container">
        <article>
            <header class="article-header">
                <nav aria-label="Breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('posts.index') }}">Articles</a></li>
                        <li class="breadcrumb-item active text-truncate" aria-current="page" style="max-width: 16rem;">
                            {{ $post->title }}
                        </li>
                    </ol>
                </nav>

                <a href="{{ route('categories.show', $post->category->slug) }}" class="category-pill">
                    {{ $post->category->name }}
                </a>

                <h1 class="article-title">{{ $post->title }}</h1>

                <div class="article-meta">
                    <span class="author-chip">
                        <x-avatar :name="$post->user->name" size="lg" />
                        <span>
                            <span class="d-block small text-muted">Written by</span>
                            <strong>{{ $post->user->name }}</strong>
                        </span>
                    </span>

                    <span>
                        <span class="d-block small text-muted">Published</span>
                        <time datetime="{{ $post->published_at->toIso8601String() }}">
                            {{ $post->published_at->format('F j, Y') }}
                        </time>
                    </span>

                    <span>
                        <span class="d-block small text-muted">Reading time</span>
                        <span>{{ $post->readingMinutes() }} {{ \Illuminate\Support\Str::plural('minute', $post->readingMinutes()) }}</span>
                    </span>

                    <span>
                        <span class="d-block small text-muted">Discussion</span>
                        <a href="#comments">{{ $commentCount }} {{ \Illuminate\Support\Str::plural('comment', $commentCount) }}</a>
                    </span>
                </div>
            </header>

            <div class="article-shell">
                <div class="article-body">
                    @foreach ($paragraphs as $paragraph)
                        <p>{!! nl2br(e($paragraph)) !!}</p>
                    @endforeach
                </div>

                <footer class="article-footer">
                    <span>
                        Filed under
                        <a href="{{ route('categories.show', $post->category->slug) }}" class="fw-semibold">{{ $post->category->name }}</a>
                    </span>
                    <span>
                        Last updated
                        <time datetime="{{ $post->updated_at->toIso8601String() }}">{{ $post->updated_at->format('M j, Y') }}</time>
                    </span>
                </footer>
            </div>
        </article>

        {{-- Comments --}}
        <section class="section-tight comments-section" id="comments" aria-labelledby="comments-heading">
            <div class="row justify-content-center">
                <div class="col-lg-10">
                    <h2 class="comments-heading" id="comments-heading">
                        Comments <span class="text-muted">({{ $commentCount }})</span>
                    </h2>
                    <p class="text-muted mb-4">Join the discussion below. Comments are public and shown in the order they were posted.</p>

                    @if ($commentCount > 0)
                        <div class="comment-list mb-4">
                            @foreach ($post->comments as $comment)
                                <div class="comment-item" id="comment-{{ $comment->id }}">
                                    <x-avatar :name="$comment->user->name" />
                                    <div class="comment-main">
                                        <div class="comment-meta">
                                            <span class="comment-author">{{ $comment->user->name }}</span>
                                            <time class="comment-date" datetime="{{ $comment->created_at->toIso8601String() }}">
                                                {{ $comment->created_at->format('M j, Y \a\t g:i a') }}
                                            </time>
                                        </div>
                                        <div class="comment-body">{!! nl2br(e($comment->body)) !!}</div>
                                        @auth
                                            @if (auth()->id() === $comment->user_id)
                                                <form method="POST" action="{{ route('comments.destroy', $comment) }}"
                                                    class="comment-delete-form"
                                                    data-confirm="Delete your comment? This cannot be undone.">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-outline-danger">Delete comment</button>
                                                </form>
                                            @endif
                                        @endauth
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="comment-form-card mb-4 text-center">
                            <p class="mb-0 text-muted">No comments yet. Be the first to share your thoughts on this article.</p>
                        </div>
                    @endif

                    @auth
                        <div class="comment-form-card">
                            <h3 class="h5 mb-1">Leave a Comment</h3>
                            <p class="text-muted small mb-3">
                                Posting as <strong class="text-body">{{ auth()->user()->name }}</strong>.
                            </p>

                            <form method="POST" action="{{ route('comments.store', $post->slug) }}">
                                @csrf

                                <div class="mb-3">
                                    <label for="comment-body" class="form-label">Your comment <span class="text-danger" aria-hidden="true">*</span></label>
                                    <textarea id="comment-body" name="body" rows="4" maxlength="1000" required aria-required="true"
                                        data-maxlength="1000"
                                        class="form-control @error('body') is-invalid @enderror"
                                        placeholder="Write a thoughtful, respectful comment&hellip;"
                                        @error('body') aria-invalid="true" aria-describedby="comment-body-error" @enderror>{{ old('body') }}</textarea>
                                    <div class="d-flex flex-wrap justify-content-between gap-2 mt-1">
                                        <span class="form-text">Be respectful and constructive. Maximum 1,000 characters.</span>
                                        <span class="char-counter" id="comment-body-count" aria-live="off"></span>
                                    </div>
                                    <x-form-error name="body" id="comment-body-error" />
                                </div>

                                <button type="submit" class="btn btn-primary">Post Comment</button>
                            </form>
                        </div>
                    @else
                        <div class="comment-form-card">
                            <h3 class="h5 mb-2">Want to join the conversation?</h3>
                            <p class="text-muted mb-3">
                                Only signed-in members can post comments. It takes less than a minute to create an account.
                            </p>
                            <div class="d-flex flex-wrap gap-2">
                                <a href="{{ route('login') }}" class="btn btn-primary">Log In to Comment</a>
                                <a href="{{ route('register') }}" class="btn btn-outline-primary">Create an Account</a>
                            </div>
                        </div>
                    @endauth
                </div>
            </div>
        </section>

        {{-- Related posts --}}
        @if ($relatedPosts->isNotEmpty())
            <section class="section-tight pt-0" aria-labelledby="related-heading">
                <div class="section-head">
                    <div>
                        <p class="section-kicker">Keep reading</p>
                        <h2 class="section-title" id="related-heading">More in {{ $post->category->name }}</h2>
                    </div>
                    <a href="{{ route('categories.show', $post->category->slug) }}" class="btn btn-outline-primary">
                        View Category <span aria-hidden="true">&rarr;</span>
                    </a>
                </div>

                <div class="row g-4">
                    @foreach ($relatedPosts as $relatedPost)
                        <div class="col-md-6 col-lg-4">
                            <x-post-card :post="$relatedPost" />
                        </div>
                    @endforeach
                </div>
            </section>
        @endif
    </div>
@endsection
