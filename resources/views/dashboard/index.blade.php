@extends('layouts.dashboard')

@section('title', 'Dashboard')

@section('dashboard-content')
    <div class="dashboard-header">
        <div>
            <p class="section-kicker mb-1">Your workspace</p>
            <h1>Welcome back, {{ $user->name }}</h1>
            <p>Here is a snapshot of your writing and the conversations around it.</p>
        </div>
        <a href="{{ route('dashboard.posts.create') }}" class="btn btn-primary">
            New Post <span aria-hidden="true">&rarr;</span>
        </a>
    </div>

    {{-- Live statistics --}}
    <div class="row g-3 mb-4" role="group" aria-label="Your blog statistics">
        <div class="col-6 col-xl-3">
            <div class="stat-card">
                <div class="stat-value">{{ $stats['total_posts'] }}</div>
                <div class="stat-label">Total Posts</div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="stat-card">
                <div class="stat-value">{{ $stats['published_posts'] }}</div>
                <div class="stat-label">Published Posts</div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="stat-card stat-accent">
                <div class="stat-value">{{ $stats['draft_posts'] }}</div>
                <div class="stat-label">Draft Posts</div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="stat-card stat-muted">
                <div class="stat-value">{{ $stats['comments_received'] }}</div>
                <div class="stat-label">Comments Received</div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        {{-- Recent posts --}}
        <div class="col-xl-8">
            <section class="panel" aria-labelledby="recent-posts-heading">
                <div class="panel-header">
                    <h2 id="recent-posts-heading">Recent Posts</h2>
                    <a href="{{ route('dashboard.posts.index') }}" class="small fw-semibold">View all &rarr;</a>
                </div>
                <div class="panel-body">
                    @if ($recentPosts->isNotEmpty())
                        @foreach ($recentPosts as $post)
                            <div class="recent-post-item">
                                <div class="flex-grow-1 overflow-hidden">
                                    <h3>
                                        <a href="{{ route('dashboard.posts.edit', $post) }}" class="text-break">{{ $post->title }}</a>
                                    </h3>
                                    <div class="recent-post-meta">
                                        <span>{{ $post->category->name }}</span>
                                        <span aria-hidden="true">&middot;</span>
                                        <span>Updated {{ $post->updated_at->diffForHumans() }}</span>
                                    </div>
                                </div>
                                <span class="status-badge {{ $post->status === \App\Enums\PostStatus::Published ? 'status-published' : 'status-draft' }}">
                                    {{ ucfirst($post->status->value) }}
                                </span>
                            </div>
                        @endforeach
                    @else
                        <x-empty-state title="No posts yet" mark="&#9998;"
                            message="You have not written anything yet. Start with a draft and publish it when you are ready.">
                            <a href="{{ route('dashboard.posts.create') }}" class="btn btn-primary">Write Your First Post</a>
                        </x-empty-state>
                    @endif
                </div>
            </section>
        </div>

        {{-- Quick actions & account --}}
        <div class="col-xl-4">
            <section class="panel" aria-labelledby="quick-actions-heading">
                <div class="panel-header">
                    <h2 id="quick-actions-heading">Quick Actions</h2>
                </div>
                <div class="panel-body">
                    <div class="quick-actions">
                        <a href="{{ route('dashboard.posts.create') }}" class="btn btn-primary d-flex justify-content-between align-items-center">
                            <span>Create New Post</span><span aria-hidden="true">&rarr;</span>
                        </a>
                        <a href="{{ route('dashboard.posts.index') }}" class="btn btn-outline-primary d-flex justify-content-between align-items-center">
                            <span>My Posts</span><span aria-hidden="true">&rarr;</span>
                        </a>
                        <a href="{{ route('home') }}" class="btn btn-outline-dark d-flex justify-content-between align-items-center">
                            <span>View Public Site</span><span aria-hidden="true">&rarr;</span>
                        </a>
                    </div>

                    <hr class="my-4">

                    <p class="text-muted small text-uppercase fw-semibold mb-2" style="letter-spacing: 0.08em;">Account</p>
                    <div class="fw-semibold text-truncate">{{ $user->name }}</div>
                    <div class="small text-muted text-truncate mb-3">{{ $user->email }}</div>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="btn btn-outline-danger w-100">Log Out</button>
                    </form>
                </div>
            </section>
        </div>
    </div>
@endsection
