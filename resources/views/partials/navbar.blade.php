<nav class="navbar navbar-expand-lg site-nav sticky-top" aria-label="Main navigation">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2" href="{{ url('/') }}">
            <span class="brand-mark" aria-hidden="true">T</span>
            <span>TAU-SEN <em class="fst-italic">Blog</em></span>
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav"
            aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav me-auto ms-lg-3 mb-2 mb-lg-0">
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('home') ? 'active' : '' }}"
                        @if (request()->routeIs('home')) aria-current="page" @endif href="{{ url('/') }}">Home</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('posts.*') ? 'active' : '' }}"
                        @if (request()->routeIs('posts.*')) aria-current="page" @endif href="{{ url('/posts') }}">Posts</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('categories.*') ? 'active' : '' }}"
                        @if (request()->routeIs('categories.*')) aria-current="page" @endif href="{{ url('/categories') }}">Categories</a>
                </li>
            </ul>

            <div class="d-flex flex-column flex-lg-row align-items-stretch align-items-lg-center gap-2">
                @auth
                    <a href="{{ url('/dashboard') }}"
                        class="btn btn-sm {{ request()->routeIs('dashboard*') ? 'btn-primary' : 'btn-outline-primary' }} px-3">
                        Dashboard
                    </a>

                    <div class="dropdown">
                        <button class="btn btn-sm btn-light border dropdown-toggle d-flex align-items-center justify-content-center gap-2 w-100"
                            type="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <x-avatar :name="auth()->user()->name" />
                            <span class="text-truncate" style="max-width: 9rem;">{{ auth()->user()->name }}</span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                            <li>
                                <span class="dropdown-item-text small text-muted">
                                    Signed in as<br>
                                    <strong class="text-body">{{ auth()->user()->email }}</strong>
                                </span>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="{{ url('/dashboard') }}">Dashboard</a></li>
                            <li><a class="dropdown-item" href="{{ url('/dashboard/posts') }}">My Posts</a></li>
                            <li><a class="dropdown-item" href="{{ url('/dashboard/posts/create') }}">New Post</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <form method="POST" action="{{ url('/logout') }}">
                                    @csrf
                                    <button type="submit" class="dropdown-item text-danger">Log Out</button>
                                </form>
                            </li>
                        </ul>
                    </div>
                @else
                    <a href="{{ url('/login') }}" class="btn btn-sm btn-outline-primary px-3">Log In</a>
                    <a href="{{ url('/register') }}" class="btn btn-sm btn-primary px-3">Create Account</a>
                @endauth
            </div>
        </div>
    </div>
</nav>
