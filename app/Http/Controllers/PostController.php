<?php

namespace App\Http\Controllers;

use App\Models\Community;
use App\Models\Post;
use App\Services\PostImageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PostController extends Controller
{
    public function create(Community $community)
    {
        return view('posts.create', compact('community'));
    }

    public function store(Request $request, Community $community, PostImageService $imageService)
    {
        $maxPerPost = (int) config('images.max_per_post', 4);
        $maxUploadKb = (int) config('images.max_upload_kb', 5120);
        $allowedMimes = implode(',', config('images.allowed_mimes', ['jpeg', 'jpg', 'png', 'webp']));

        $data = $request->validate([
            'title' => ['required', 'string', 'max:300'],
            'body'  => ['nullable', 'string', 'max:10000'],
            'url'   => ['nullable', 'url', 'max:2048'],
            'images' => ['nullable', 'array', "max:{$maxPerPost}"],
            'images.*' => ['file', 'image', "mimes:{$allowedMimes}", "max:{$maxUploadKb}"],
        ]);

        $files = $request->file('images', []);

        if (empty($data['body']) && empty($data['url']) && empty($files)) {
            return back()->withErrors(['body' => 'Add some text, a link, or at least one image.'])->withInput();
        }

        $post = DB::transaction(function () use ($request, $community, $data, $files, $imageService) {
            $post = $community->posts()->create([
                'user_id' => $request->user()->id,
                'title'   => $data['title'],
                'body'    => $data['body'] ?? null,
                'url'     => $data['url'] ?? null,
            ]);

            if ($files !== []) {
                $imageService->storeForPost($post, $files);
            }

            return $post;
        });

        return redirect()->route('posts.show', $post);
    }

    public function show(Post $post)
    {
        $post->load(['user', 'community', 'images']);
        $byParent = $post->comments()
            ->with('user')
            ->orderBy('created_at')
            ->get()
            ->groupBy('parent_id');

        return view('posts.show', compact('post', 'byParent'));
    }

    public function destroy(Request $request, Post $post)
    {
        $user = $request->user();

        $isMod = $post->community->members()
            ->where('user_id', $user->id)
            ->wherePivot('role', 'mod')
            ->exists();

        abort_unless($user->id === $post->user_id || $isMod, 403);

        $community = $post->community;
        $post->delete();

        return redirect()->route('communities.show', $community);
    }
}