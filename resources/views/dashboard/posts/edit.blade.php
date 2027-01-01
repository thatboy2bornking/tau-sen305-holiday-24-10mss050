@extends('layouts.dashboard')

@section('title', 'Edit Post')

@section('dashboard-content')
    <div class="dashboard-header">
        <div>
            <p class="section-kicker mb-1">Edit</p>
            <h1>Edit Post</h1>
            <p>
                Update your article, change its category or switch between draft and published.
                @if ($post->isPublished())
                    <a href="{{ route('posts.show', $post->slug) }}" target="_blank" rel="noopener" class="fw-semibold">
                        View public post <span aria-hidden="true">&#8599;</span>
                    </a>
                @endif
            </p>
        </div>
        <a href="{{ route('dashboard.posts.index') }}" class="btn btn-outline-dark">Back to My Posts</a>
    </div>

    <div class="form-card mb-4">
        <form method="POST" action="{{ route('dashboard.posts.update', $post) }}">
            @csrf
            @method('PUT')

            @include('dashboard.posts._form', ['post' => $post])

            <div class="d-flex flex-wrap gap-2 pt-4 mt-2 border-top">
                <button type="submit" class="btn btn-primary btn-lg">Save Changes</button>
                <a href="{{ route('dashboard.posts.index') }}" class="btn btn-outline-dark btn-lg">Cancel</a>
            </div>
        </form>
    </div>

    <section class="panel danger-zone" aria-labelledby="delete-post-heading">
        <div class="panel-header">
            <h2 id="delete-post-heading" class="text-danger">Delete This Post</h2>
        </div>
        <div class="panel-body d-flex flex-wrap align-items-center justify-content-between gap-3">
            <p class="mb-0 text-muted">
                Deleting is permanent. The post and all of its comments will be removed and cannot be recovered.
            </p>
            <form method="POST" action="{{ route('dashboard.posts.destroy', $post) }}"
                data-confirm="Delete &quot;{{ $post->title }}&quot;? This permanently removes the post and all of its comments.">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-outline-danger">Delete Post</button>
            </form>
        </div>
    </section>
@endsection
