<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\UserBlock;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class UserBlockController extends Controller
{
    public function store(Request $request, User $user): JsonResponse|RedirectResponse
    {
        $viewer = $request->user();
        if ($viewer->id === $user->id) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'You cannot block yourself.'], 422);
            }

            return back()->withErrors(['block' => 'You cannot block yourself.']);
        }

        UserBlock::firstOrCreate([
            'blocker_id' => $viewer->id,
            'blocked_id' => $user->id,
        ]);

        if ($request->expectsJson()) {
            return response()->json(['blocked' => true]);
        }

        return back()->with('status', "Blocked u/{$user->username}.");
    }

    public function destroy(Request $request, User $user): JsonResponse|RedirectResponse
    {
        UserBlock::where('blocker_id', $request->user()->id)
            ->where('blocked_id', $user->id)
            ->delete();

        if ($request->expectsJson()) {
            return response()->json(['blocked' => false]);
        }

        return back()->with('status', "Unblocked u/{$user->username}.");
    }
}
