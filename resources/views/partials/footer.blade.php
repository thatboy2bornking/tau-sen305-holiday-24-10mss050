<footer class="site-footer">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-5">
                <a class="footer-brand d-inline-flex align-items-center gap-2 mb-3" href="{{ url('/') }}">
                    <span class="brand-mark" aria-hidden="true">T</span>
                    <span>TAU-SEN <em class="fst-italic">Blog</em></span>
                </a>
                <p class="mb-0 pe-lg-4">
                    A multi-user blogging platform built for TAU-SEN 305 — Advanced Web Application Development.
                    Read practical articles, share your ideas and join the conversation.
                </p>
            </div>

            <div class="col-6 col-lg-3 offset-lg-1">
                <h6 class="mb-3">Explore</h6>
                <ul class="list-unstyled d-grid gap-2 mb-0">
                    <li><a href="{{ url('/') }}">Home</a></li>
                    <li><a href="{{ url('/posts') }}">All Posts</a></li>
                    <li><a href="{{ url('/categories') }}">Categories</a></li>
                </ul>
            </div>

            <div class="col-6 col-lg-3">
                <h6 class="mb-3">Account</h6>
                <ul class="list-unstyled d-grid gap-2 mb-0">
                    @auth
                        <li><a href="{{ url('/dashboard') }}">Dashboard</a></li>
                        <li><a href="{{ url('/dashboard/posts') }}">My Posts</a></li>
                        <li><a href="{{ url('/dashboard/posts/create') }}">Write a Post</a></li>
                    @else
                        <li><a href="{{ url('/login') }}">Log In</a></li>
                        <li><a href="{{ url('/register') }}">Create Account</a></li>
                    @endauth
                </ul>
            </div>
        </div>

        <div class="footer-bottom d-flex flex-wrap justify-content-between gap-2">
            <span>&copy; {{ date('Y') }} TAU-SEN 305 Blog. Built with Laravel &amp; Bootstrap 5.</span>
            <span>Joel Olubusoro Igbekele &middot; Matric No. 24/10MSS050</span>
        </div>
    </div>
</footer>
