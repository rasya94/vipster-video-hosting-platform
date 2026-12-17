@extends('layouts.app')

@section('title', 'Edit')

@section('content')
    <div class="form-page">
        <p class="eyebrow">Studio</p>
        <h1 class="display">Edit post</h1>
        @include('partials.errors')
        <form method="POST" action="{{ route('videos.update', $video) }}" class="form">
            @csrf @method('PUT')
            <label>Topic
                <select name="topic" required>
                    @foreach ($topics as $slug => $t)
                        <option value="{{ $slug }}" @selected(old('topic', $video->topic) === $slug)>{{ $t['label'] }}</option>
                    @endforeach
                </select>
            </label>
            <label>Title <input type="text" name="title" value="{{ old('title', $video->title) }}" required maxlength="100"></label>
            <label>Description <textarea name="description" rows="5" maxlength="5000">{{ old('description', $video->description) }}</textarea></label>
            <div style="display: flex; gap: 10px;">
                <button class="btn" type="submit">Save</button>
                <a class="btn-ghost" href="{{ route('videos.show', $video) }}">Cancel</a>
            </div>
        </form>
    </div>
@endsection
