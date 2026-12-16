@extends('layouts.app')

@section('title', 'Create')

@section('content')
    <div class="form-page">
        <p class="eyebrow">Studio</p>
        <h1 class="display">Share your work</h1>
        <p class="lead">A video (MP4, WebM, Ogg), an image (JPG, PNG, GIF, WebP) or a song (MP3), up to 10 MB. Vertical work is shown with black bars on the sides.</p>
        @include('partials.errors')
        <form method="POST" action="{{ route('videos.store') }}" class="form" enctype="multipart/form-data" id="upload-form">
            @csrf
            <label>File <input type="file" name="media" id="media-input" accept="{{ implode(',', \App\Models\Video::MIME_TYPES) }},.mp3" required></label>
            <p class="field-note" id="media-note" aria-live="polite"></p>
            <input type="hidden" name="duration" id="duration-input" value="{{ old('duration') }}">
            <label>Thumbnail <span class="muted" id="thumb-hint">(required for video and audio, max 2 MB)</span>
                <input type="file" name="thumbnail" id="thumb-input" accept="image/*">
            </label>
            <label>Topic
                <select name="topic" required>
                    <option value="" disabled @selected(! old('topic'))>Choose a topic</option>
                    @foreach ($topics as $slug => $t)
                        <option value="{{ $slug }}" @selected(old('topic') === $slug)>{{ $t['label'] }}</option>
                    @endforeach
                </select>
            </label>
            <label>Title <input type="text" name="title" value="{{ old('title') }}" required maxlength="100"></label>
            <label>Description <textarea name="description" rows="5" maxlength="5000">{{ old('description') }}</textarea></label>
            <button class="btn" type="submit" id="upload-btn">Publish</button>
        </form>
    </div>
@endsection

@push('scripts')
<script>
    // Checks the 10 MB limit before uploading and reads video/audio length in the browser, so the server needs no ffmpeg.
    const input = document.getElementById('media-input');
    const note = document.getElementById('media-note');
    const thumb = document.getElementById('thumb-input');
    const btn = document.getElementById('upload-btn');
    const duration = document.getElementById('duration-input');
    const MAX = 10 * 1024 * 1024;

    input.addEventListener('change', () => {
        const file = input.files[0];
        duration.value = '';
        if (!file) return;

        const isImage = file.type.startsWith('image/');
        thumb.required = !isImage; // an image is its own thumbnail
        document.getElementById('thumb-hint').textContent = isImage ? '(not needed for images)' : '(required for video and audio, max 2 MB)';

        const tooBig = file.size > MAX;
        note.textContent = (file.size / 1024 / 1024).toFixed(1) + ' MB' + (tooBig ? ', too large: the limit is 10 MB.' : '');
        note.classList.toggle('error', tooBig);
        btn.disabled = tooBig;
        if (tooBig || isImage) return;

        const probe = document.createElement(file.type.startsWith('audio/') ? 'audio' : 'video');
        probe.preload = 'metadata';
        probe.onloadedmetadata = () => {
            duration.value = Math.round(probe.duration) || '';
            URL.revokeObjectURL(probe.src);
        };
        probe.src = URL.createObjectURL(file);
    });

    document.getElementById('upload-form').addEventListener('submit', () => {
        btn.disabled = true;
        btn.textContent = 'Uploading…';
    });
</script>
@endpush
