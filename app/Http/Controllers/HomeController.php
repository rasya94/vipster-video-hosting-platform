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

        if ($q !== '') {
            $videos = Video::withStats()->search($q)->latest()->paginate(24)->withQueryString();
        } elseif ($tab === 'following' && $request->user()) {
            $ids = $request->user()->subscriptions()->pluck('users.id');
            $videos = Video::withStats()->whereIn('user_id', $ids)->latest()->paginate(24)->withQueryString();
        } elseif ($tab === 'latest') {
            $videos = Video::withStats()->latest()->paginate(24)->withQueryString();
        } else {
            $tab = 'for-you';
            $videos = Video::recommended();
        }

        return view('home', compact('videos', 'q', 'tab'));
    }
}
