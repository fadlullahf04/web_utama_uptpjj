<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Post;
use Illuminate\Http\Request;

class PostController extends Controller
{
    public function index(Request $request)
    {
        $categorySlug = $request->query('kategori');
        $search = $request->query('cari');
        $sort = $request->query('urutkan', 'terbaru');
        if (! in_array($sort, ['terbaru', 'terlama'], true)) {
            $sort = 'terbaru';
        }

        $query = Post::published()->with(['category', 'author']);

        if ($categorySlug) {
            $category = Category::where('slug', $categorySlug)->first();
            if ($category) {
                $query->where('category_id', $category->id);
            }
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('excerpt', 'like', "%{$search}%")
                    ->orWhere('content', 'like', "%{$search}%")
                    ->orWhere('tags', 'like', "%{$search}%");
            });
        }

        $direction = $sort === 'terlama' ? 'ASC' : 'DESC';
        $posts = $query->reorder()
            ->orderByRaw("COALESCE(published_at, created_at) {$direction}")
            ->orderBy('id', $direction)
            ->paginate(9)
            ->withQueryString();

        $categories = Category::withCount(['posts' => function ($q) {
            $q->published();
        }])->get();
        $popularPosts = Post::published()->reorder()->orderBy('views_count', 'desc')->take(5)->get();

        return view('pages.posts.index', compact('posts', 'categories', 'popularPosts', 'categorySlug', 'search', 'sort'));
    }

    public function show($slug)
    {
        $post = Post::where('slug', $slug)->published()->with(['category', 'author'])->firstOrFail();

        // Increment views
        $post->increment('views_count');

        $relatedPosts = Post::published()
            ->where('id', '!=', $post->id)
            ->where('category_id', $post->category_id)
            ->take(3)
            ->get();

        if ($relatedPosts->isEmpty()) {
            $relatedPosts = Post::published()->where('id', '!=', $post->id)->take(3)->get();
        }

        return view('pages.posts.show', compact('post', 'relatedPosts'));
    }
}
