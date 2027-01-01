@php
    $editing = isset($post) && $post !== null && $post->exists;
    $selectedStatus = old('status', $editing ? $post->status->value : 'draft');
    $selectedCategory = (string) old('category_id', $editing ? $post->category_id : '');
@endphp

{{-- Title --}}
<div class="mb-4">
    <label for="title" class="form-label">
        Title <span class="text-danger" aria-hidden="true">*</span>
    </label>
    <input type="text" id="title" name="title" maxlength="255" required aria-required="true"
        value="{{ old('title', $editing ? $post->title : '') }}"
        class="form-control form-control-lg @error('title') is-invalid @enderror"
        placeholder="e.g. A practical guide to writing clean Laravel controllers"
        @error('title') aria-invalid="true" aria-describedby="title-error" @enderror>
    <x-form-error name="title" id="title-error" />
</div>

{{-- Category --}}
<div class="mb-4">
    <label for="category_id" class="form-label">
        Category <span class="text-danger" aria-hidden="true">*</span>
    </label>
    <select id="category_id" name="category_id" required aria-required="true"
        class="form-select @error('category_id') is-invalid @enderror"
        @error('category_id') aria-invalid="true" aria-describedby="category-id-error" @enderror>
        <option value="" disabled @selected($selectedCategory === '')>Choose a category&hellip;</option>
        @foreach ($categories as $category)
            <option value="{{ $category->id }}" @selected($selectedCategory === (string) $category->id)>
                {{ $category->name }}
            </option>
        @endforeach
    </select>
    <x-form-error name="category_id" id="category-id-error" />
</div>

{{-- Body --}}
<div class="mb-4">
    <label for="body" class="form-label">
        Body <span class="text-danger" aria-hidden="true">*</span>
    </label>
    <textarea id="body" name="body" rows="12" required aria-required="true"
        class="form-control @error('body') is-invalid @enderror"
        placeholder="Write your article here. Separate paragraphs with a blank line."
        @error('body') aria-invalid="true" aria-describedby="body-error" @enderror>{{ old('body', $editing ? $post->body : '') }}</textarea>
    <div class="form-text">
        Separate paragraphs with a blank line. Plain text only &mdash; your content is always displayed safely.
    </div>
    <x-form-error name="body" id="body-error" />
</div>

{{-- Status --}}
<fieldset class="mb-2">
    <legend class="form-label fs-6 mb-2">
        Status <span class="text-danger" aria-hidden="true">*</span>
    </legend>

    <div class="row g-3">
        <div class="col-md-6">
            <div class="status-option">
                <input class="form-check-input" type="radio" name="status" id="status-draft" value="draft"
                    @checked($selectedStatus === 'draft') required>
                <label class="form-check-label w-100" for="status-draft">
                    <span class="d-block fw-semibold">Draft</span>
                    <span class="d-block small text-muted">Only visible to you in your dashboard. Not shown on the public blog.</span>
                </label>
            </div>
        </div>
        <div class="col-md-6">
            <div class="status-option">
                <input class="form-check-input" type="radio" name="status" id="status-published" value="published"
                    @checked($selectedStatus === 'published') required>
                <label class="form-check-label w-100" for="status-published">
                    <span class="d-block fw-semibold">Published</span>
                    <span class="d-block small text-muted">Visible to everyone on the public blog immediately.</span>
                </label>
            </div>
        </div>
    </div>

    <x-form-error name="status" />

    @if ($editing)
        <p class="form-text mt-2 mb-0">
            Changing the title updates the public URL of this post. The author never changes when editing.
        </p>
    @else
        <p class="form-text mt-2 mb-0">
            New posts you save as a draft are private until you choose to publish them.
        </p>
    @endif
</fieldset>
