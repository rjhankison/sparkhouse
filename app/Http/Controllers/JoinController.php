<?php

namespace App\Http\Controllers;

use App\Filament\Pages\GetStarted;
use App\Models\Invite;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;

/** Sign-up from an invite link Rich sent: /join/{token}. Each link makes one account. */
class JoinController extends Controller
{
    private function invite(string $token): Invite
    {
        $invite = Invite::where('token', $token)->first();
        abort_unless($invite && $invite->active, 404);

        return $invite;
    }

    public function show(string $token)
    {
        $invite = $this->invite($token);
        if (! $invite->usable()) {
            return response()->view('join.used', [], 410)->header('X-Robots-Tag', 'noindex');
        }

        return response()->view('join.form', ['invite' => $invite])->header('X-Robots-Tag', 'noindex')->header('Referrer-Policy', 'no-referrer');
    }

    public function store(Request $request, string $token)
    {
        $invite = $this->invite($token);
        abort_unless($invite->usable(), 410);
        if (filled($request->input('website'))) { // honeypot
            return back();
        }
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email:rfc', 'max:190', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], ['email.unique' => 'There is already an account with that email. Sign in instead.']);

        $user = DB::transaction(function () use ($data, $invite) {
            $invite = Invite::whereKey($invite->id)->lockForUpdate()->first();
            abort_unless($invite->usable(), 410);
            $user = User::create(['name' => $data['name'], 'email' => mb_strtolower($data['email']), 'password' => $data['password'], 'invite_id' => $invite->id]);
            $invite->update(['user_id' => $user->id, 'used_at' => now()]);

            return $user;
        });
        Auth::login($user, remember: true);
        $request->session()->regenerate();

        return redirect(GetStarted::getUrl());
    }
}
