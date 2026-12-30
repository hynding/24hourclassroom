<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\FrontendRedirect;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\RedirectResponse;

class VerifyEmailController extends Controller
{
    /**
     * Mark the linked user's email address as verified. The route is signed
     * (the id and hash cannot be changed) and needs no session; the hash must
     * still match the account's current address, so a link sent before an
     * address change does nothing.
     */
    public function __invoke(string $id, string $hash): RedirectResponse
    {
        $user = User::find($id);

        if (! $user || ! hash_equals(sha1($user->getEmailForVerification()), $hash)) {
            abort(403);
        }

        if (! $user->isActive()) {
            return redirect(FrontendRedirect::spaOrigin().'/login?error=deactivated');
        }

        if (! $user->hasVerifiedEmail() && $user->markEmailAsVerified()) {
            event(new Verified($user));
        }

        return redirect(FrontendRedirect::spaOrigin().'/?verified=1');
    }
}
