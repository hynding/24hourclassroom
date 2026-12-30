<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\Looks;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();

        // The look someone else set for them (guardian or class), which the
        // SPA shows while they have no look of their own.
        return [...$user->toArray(), 'assigned_look' => Looks::assignedFor($user)];
    }
}
