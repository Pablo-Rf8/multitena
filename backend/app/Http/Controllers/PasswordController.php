<?php

namespace App\Http\Controllers;

use App\Models\MobileSession;
use App\Services\Audit;
use App\Services\WebSessionStarter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PasswordController extends Controller
{
    public function edit(Request $request): View
    {
        abort_if($request->session()->has('demo_preview'), 403);
        return view('auth.password');
    }

    public function update(Request $request, Audit $audit, WebSessionStarter $sessions): RedirectResponse
    {
        abort_if($request->session()->has('demo_preview'), 403);
        $data = $request->validateWithBag('accountPassword', [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
        ]);

        $user = $request->user();
        $currentSessionId = $request->session()->get('access_session_id');
        $user->update(['password' => $data['password']]);
        $sessions->revokeForUsers([$user->id], 'password_changed', is_numeric($currentSessionId) ? (int) $currentSessionId : null);
        $audit->record('password.changed', $user, $user->company_id);
        $request->session()->regenerate();
        if (is_numeric($currentSessionId)) {
            MobileSession::whereKey((int) $currentSessionId)
                ->where('user_id', $user->id)
                ->where('status', 'active')
                ->update(['web_session_hash' => hash_hmac('sha256', $request->session()->getId().':'.$user->id, config('app.key'))]);
        }

        return redirect()->route('dashboard')->with('status', __('Contraseña actualizada.'));
    }
}
