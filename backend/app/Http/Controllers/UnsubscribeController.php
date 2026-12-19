<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** Désabonnement par lien signé (pied d'e-mail, ou en-tête List-Unsubscribe « un clic » en POST). */
class UnsubscribeController extends Controller
{
    public function __invoke(Request $request, User $user, string $kind): Response
    {
        abort_unless(in_array($kind, ['daily', 'reminders', 'news'], true), 404);
        $user->settings()->updateOrCreate([], ['email_'.$kind => false]);

        if ($request->isMethod('post')) {
            return response('', 200);
        }
        app()->setLocale($user->locale);

        return response()->view('unsubscribed', ['kind' => $kind, 'theme' => config('cap7.mail.theme')]);
    }
}
