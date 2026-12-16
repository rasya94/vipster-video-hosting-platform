<?php

namespace App\Http\Controllers;

use App\Models\Video;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $tab = $request->query('tab', 'for-you');
        $topic = (string) $request->query('topic');
        $topic = isset(Video::TOPICS[$topic]) ? $topic : null; // ignore unknown topics

        $base = Video::withStats()->when($topic, fn ($query) => $query->where('topic', $topic));

        if ($q !== '') {
            $videos = $base->search($q)->latest()->paginate(24)->withQueryString();
        } elseif ($tab === 'following' && $request->user()) {
            $ids = $request->user()->subscriptions()->pluck('users.id');
            $videos = $base->whereIn('user_id', $ids)->latest()->paginate(24)->withQueryString();
        } elseif ($tab === 'latest') {
            $videos = $base->latest()->paginate(24)->withQueryString();
        } else {
            $tab = 'for-you';
            $videos = Video::recommended(topic: $topic);
        }

        return view('home', ['videos' => $videos, 'q' => $q, 'tab' => $tab, 'topic' => $topic, 'topics' => Video::TOPICS]);
    }
}
