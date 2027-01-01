@extends('layouts.app')

@section('content')
    <div class="dashboard-shell">
        <div class="container">
            <div class="row g-4">
                <aside class="col-lg-3" aria-label="Dashboard sidebar">
                    <div class="dashboard-sidebar">
                        @include('partials.dashboard-nav')
                    </div>
                </aside>

                <div class="col-lg-9">
                    @yield('dashboard-content')
                </div>
            </div>
        </div>
    </div>
@endsection
