@php
    $user = auth()->user();
@endphp

<nav class="dashboard-nav" aria-label="Dashboard navigation">
    <div class="dashboard-user d-none d-lg-flex align-items-center gap-2 px-2 pt-2 pb-3 mb-2 border-bottom">
        <x-avatar :name="$user->name" />
        <div class="overflow-hidden">
            <div class="fw-semibold text-truncate small">{{ $user->name }}</div>
            <div class="text-muted text-truncate" style="font-size: 0.78rem;">{{ $user->email }}</div>
        </div>
    </div>

    <a href="{{ url('/dashboard') }}"
        class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}"
        @if (request()->routeIs('dashboard')) aria-current="page" @endif>
        Dashboard
    </a>
    <a href="{{ url('/dashboard/posts') }}"
        class="nav-link {{ request()->routeIs('dashboard.posts.index') ? 'active' : '' }}"
        @if (request()->routeIs('dashboard.posts.index')) aria-current="page" @endif>
        My Posts
    </a>
    <a href="{{ url('/dashboard/posts/create') }}"
        class="nav-link {{ request()->routeIs('dashboard.posts.create') ? 'active' : '' }}"
        @if (request()->routeIs('dashboard.posts.create')) aria-current="page" @endif>
        New Post
    </a>

    <div class="nav-divider d-none d-lg-block"></div>

    <a href="{{ url('/') }}" class="nav-link">View Site</a>

    <form method="POST" action="{{ url('/logout') }}">
        @csrf
        <button type="submit" class="nav-link nav-link-button">Log Out</button>
    </form>
</nav>
