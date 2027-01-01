@extends('layouts.dashboard')

@section('title', 'My Posts')

@section('dashboard-content')
    <div class="dashboard-header">
        <div>
            <p class="section-kicker mb-1">Manage your writing</p>
            <h1>My Posts</h1>
            <p>Only posts you have written appear here. Drafts stay private until you publish them.</p>
        </div>
        <a href="{{ route('dashboard.posts.create') }}" class="btn btn-primary">
            New Post <span aria-hidden="true">&rarr;</span>
        </a>
    </div>

    @if ($posts->isNotEmpty())
        <section class="panel" aria-label="Your posts">
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead>
                        <tr>
                            <th scope="col">Title</th>
                            <th scope="col">Category</th>
                            <th scope="col">Status</th>
                            <th scope="col">Created</th>
                            <th scope="col">Updated</th>
                            <th scope="col" class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($posts as $post)
                            <tr>
                                <td style="min-width: 13rem;">
                                    <a href="{{ route('dashboard.posts.edit', $post) }}" class="post-title-link d-inline-block text-break">
                                        {{ $post->title }}
                                    </a>
                                    @if ($post->isPublished())
                                        <a href="{{ route('posts.show', $post->slug) }}" class="d-block small text-muted" target="_blank" rel="noopener">
                                            View public post <span aria-hidden="true">&#8599;</span>
                                        </a>
                                    @endif
                                </td>
                                <td class="text-nowrap">{{ $post->category->name }}</td>
                                <td>
                                    <span class="status-badge {{ $post->status === \App\Enums\PostStatus::Published ? 'status-published' : 'status-draft' }}">
                                        {{ $post->status === \App\Enums\PostStatus::Published ? 'Published' : 'Draft' }}
                                    </span>
                                </td>
                                <td class="text-nowrap">
                                    {{ $post->created_at->format('M j, Y') }}
                                </td>
                                <td class="text-nowrap">
                                    {{ $post->updated_at->format('M j, Y') }}
                                    <small class="d-block text-muted">{{ $post->updated_at->diffForHumans() }}</small>
                                </td>
                                <td class="text-end">
                                    <div class="d-inline-flex flex-wrap justify-content-end gap-2">
                                        <a href="{{ route('dashboard.posts.edit', $post) }}" class="btn btn-sm btn-outline-primary"
                                            aria-label="Edit {{ $post->title }}">
                                            Edit
                                        </a>
                                        <form method="POST" action="{{ route('dashboard.posts.destroy', $post) }}"
                                            data-confirm="Delete &quot;{{ $post->title }}&quot;? This permanently removes the post and all of its comments.">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger"
                                                aria-label="Delete {{ $post->title }}">
                                                Delete
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <x-pagination :paginator="$posts" />
    @else
        <x-empty-state title="You haven't written any posts yet" mark="&#9998;"
            message="Every blog starts with a first post. Share something you have learned, explain an idea, or tell a story.">
            <a href="{{ route('dashboard.posts.create') }}" class="btn btn-primary">Create Your First Post</a>
        </x-empty-state>
    @endif
@endsection
