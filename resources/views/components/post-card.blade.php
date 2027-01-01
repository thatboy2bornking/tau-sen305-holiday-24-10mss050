@props(['post'])

@php
    $excerpt = \Illuminate\Support\Str::limit(\Illuminate\Support\Str::squish(strip_tags($post->body)), 135);
@endphp

<article {{ $attributes->class(['post-card']) }}>
    <div class="post-card-top" aria-hidden="true"></div>

    <div class="post-card-body">
        <div>
            <a href="{{ route('categories.show', $post->category->slug) }}" class="category-pill">
                {{ $post->category->name }}
            </a>
        </div>

        <h3 class="post-card-title">
            <a href="{{ route('posts.show', $post->slug) }}">{{ $post->title }}</a>
        </h3>

        <p class="post-card-excerpt">{{ $excerpt }}</p>

        <div class="post-card-footer">
            <div class="author-chip">
                <x-avatar :name="$post->user->name" />
                <div class="overflow-hidden">
                    <span class="d-block text-truncate fw-semibold text-body">{{ $post->user->name }}</span>
                    <time datetime="{{ $post->published_at->toDateString() }}">
                        {{ $post->published_at->format('M j, Y') }}
                    </time>
                </div>
            </div>

            <a href="{{ route('posts.show', $post->slug) }}" class="read-more"
                aria-label="Read full article: {{ $post->title }}">
                Read <span aria-hidden="true">&rarr;</span>
            </a>
        </div>
    </div>
</article>
