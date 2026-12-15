@extends('layouts.app')

@section('title', 'Upload')

@section('content')
    <div class="form-page">
        <p class="eyebrow">Studio</p>
        <h1 class="display">Upload a video</h1>
        <p class="lead">MP4, WebM or Ogg, up to 10 MB. Vertical videos play with black bars on the sides.</p>
        @include('partials.errors')
        <form method="POST" action="{{ route('videos.store') }}" class="form" enctype="multipart/form-data" id="upload-form">
            @csrf
            <label>Video file <input type="file" name="video" id="video-input" accept="video/mp4,video/webm,video/ogg" required></label>
            <p class="field-note" id="video-note" aria-live="polite"></p>
            <input type="hidden" name="duration" id="duration-input" value="{{ old('duration') }}">
            <label>Thumbnail <span class="muted">(image, max 2 MB)</span> <input type="file" name="thumbnail" accept="image/*" required></label>
            <label>Title <input type="text" name="title" value="{{ old('title') }}" required maxlength="100"></label>
            <label>Description <textarea name="description" rows="5" maxlength="5000">{{ old('description') }}</textarea></label>
            <button class="btn" type="submit" id="upload-btn">Publish</button>
        </form>
    </div>
@endsection

@push('scripts')
<script>
    // Checks the 10 MB limit before uploading and reads the duration in the browser, so the server needs no ffmpeg.
    const input = document.getElementById('video-input');
    const note = document.getElementById('video-note');
    const btn = document.getElementById('upload-btn');
    const MAX = 10 * 1024 * 1024;

    input.addEventListener('change', () => {
        const file = input.files[0];
        document.getElementById('duration-input').value = '';
        if (!file) return;
        const tooBig = file.size > MAX;
        note.textContent = (file.size / 1024 / 1024).toFixed(1) + ' MB' + (tooBig ? ' — too large, the limit is 10 MB.' : '');
        note.classList.toggle('error', tooBig);
        btn.disabled = tooBig;
        if (tooBig) return;

        const probe = document.createElement('video');
        probe.preload = 'metadata';
        probe.onloadedmetadata = () => {
            document.getElementById('duration-input').value = Math.round(probe.duration) || '';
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
