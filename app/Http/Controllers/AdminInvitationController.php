<?php

namespace App\Http\Controllers;

use App\Support\AdminInvitations;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;

class AdminInvitationController extends Controller
{
    public function show(string $token, AdminInvitations $invitations): View
    {
        return view('admin.accept-invitation', ['invitation' => $invitations->pending($token), 'token' => $token]);
    }

    public function store(Request $request, string $token, AdminInvitations $invitations): RedirectResponse
    {
        $invitations->pending($token);
        $data = $request->validate(['name' => ['required', 'string', 'max:255'], 'password' => ['required', 'confirmed', Password::defaults()]]);
        $invitations->accept($token, $data['name'], $data['password']);
        $request->session()->regenerate();

        return redirect()->route('filament.admin.auth.login');
    }
}
