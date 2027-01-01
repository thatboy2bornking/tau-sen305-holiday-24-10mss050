@extends('layouts.dashboard')

@section('title', 'Create Post')

@section('dashboard-content')
    <div class="dashboard-header">
        <div>
            <p class="section-kicker mb-1">Write</p>
            <h1>Create a New Post</h1>
            <p>Share an idea, a guide or a story. Save it as a draft, or publish it to the blog right away.</p>
        </div>
        <a href="{{ route('dashboard.posts.index') }}" class="btn btn-outline-dark">Back to My Posts</a>
    </div>

    <div class="form-card">
        <form method="POST" action="{{ route('dashboard.posts.store') }}">
            @csrf

            @include('dashboard.posts._form', ['post' => null])

            <div class="d-flex flex-wrap gap-2 pt-4 mt-2 border-top">
                <button type="submit" class="btn btn-primary btn-lg">Save Post</button>
                <a href="{{ route('dashboard.posts.index') }}" class="btn btn-outline-dark btn-lg">Cancel</a>
            </div>
        </form>
    </div>
@endsection
