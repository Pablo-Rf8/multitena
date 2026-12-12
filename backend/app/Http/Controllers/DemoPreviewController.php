<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Company;
use App\Models\MobileSession;
use App\Models\User;
use App\Services\Audit;
use App\Services\WebSessionStarter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DemoPreviewController extends Controller
{
    public function switch(Request $request, Company $company, Audit $audit, WebSessionStarter $sessions): RedirectResponse
    {
        $preview = $request->session()->get('demo_preview');
        $superAdmin = is_array($preview)
            ? User::whereKey($preview['super_admin_id'] ?? 0)->where('role', 'super_admin')->where('is_active', true)->first()
            : $request->user();
        abort_unless($superAdmin?->role === 'super_admin' && $superAdmin->is_active, 403);
        abort_unless($company->is_demo && $company->is_active, 404);
        $demoAdmin = User::where('company_id', $company->id)->where('role', 'company_admin')
            ->where('is_active', true)->whereHas('branch', fn ($query) => $query->where('is_active', true))
            ->orderBy('id')->firstOrFail();

        if (is_array($preview)) {
            $previous = Company::find($preview['company_id'] ?? 0);
            if ($previous) $audit->record('demo_preview.ended', $previous, $previous->id);
        }
        $this->closeCurrentSession($request, 'demo_context_switched');
        ActivityLog::create([
            'company_id' => $company->id, 'actor_id' => $superAdmin->id,
            'event' => 'demo_preview.started', 'subject_type' => 'Company',
            'subject_id' => $company->id, 'properties' => ['demo_user_id' => $demoAdmin->id],
            'created_at' => now(),
        ]);
        $request->session()->put('demo_preview', [
            'super_admin_id' => $superAdmin->id,
            'company_id' => $company->id,
            'demo_user_id' => $demoAdmin->id,
        ]);
        Auth::login($demoAdmin);
        $sessions->start($request, $demoAdmin, 'demo_preview');

        return redirect()->route('dashboard')->with('status', __('Estás en el espacio DEMO de :company.', ['company' => $company->name]));
    }

    public function stop(Request $request, Audit $audit, WebSessionStarter $sessions): RedirectResponse
    {
        $preview = $request->session()->get('demo_preview');
        abort_unless(is_array($preview), 403);
        $superAdmin = User::whereKey($preview['super_admin_id'] ?? 0)
            ->where('role', 'super_admin')->where('is_active', true)->firstOrFail();
        $company = Company::whereKey($preview['company_id'] ?? 0)->where('is_demo', true)->firstOrFail();

        $audit->record('demo_preview.ended', $company, $company->id, ['demo_user_id' => $request->user()->id]);
        $this->closeCurrentSession($request, 'demo_preview_ended');
        $request->session()->forget('demo_preview');
        Auth::login($superAdmin);
        $sessions->start($request, $superAdmin, 'demo_return');

        return redirect()->route('dashboard')->with('status', __('Volviste a la administración global.'));
    }

    private function closeCurrentSession(Request $request, string $reason): void
    {
        MobileSession::whereKey($request->session()->get('access_session_id'))
            ->where('user_id', $request->user()->id)->where('status', 'active')
            ->update(['status' => 'closed', 'ended_at' => now(), 'end_reason' => $reason]);
    }
}
