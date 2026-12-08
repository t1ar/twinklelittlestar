<?php

namespace App\Http\Controllers;

use App\Support\DevMailbox;

class DevMailboxController extends Controller
{
    public function index()
    {
        abort_unless(DevMailbox::isMailPreviewEnabled(), 404);

        return view('dev.mailbox', [
            'messages' => DevMailbox::all(),
        ]);
    }

    public function clear()
    {
        abort_unless(DevMailbox::isMailPreviewEnabled(), 404);

        DevMailbox::clear();

        return back()->with('status', 'Dev mailbox cleared.');
    }
}
