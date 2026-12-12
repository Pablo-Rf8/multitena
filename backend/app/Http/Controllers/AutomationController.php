<?php

namespace App\Http\Controllers;

use App\Models\CompanySetting;
use App\Models\User;
use App\Services\AccessNotice;
use App\Services\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AutomationController extends Controller
{
    public function edit(Request $request): View
    {
        $companyId = $request->user()->company_id;

        return view('workforce.automations', [
            'settings' => CompanySetting::firstOrCreate(['company_id' => $companyId]),
            'admins' => $this->admins($companyId),
            'events' => AccessNotice::EVENTS,
        ]);
    }

    public function update(Request $request, Audit $audit): RedirectResponse
    {
        $companyId = $request->user()->company_id;
        $adminEmails = $this->admins($companyId)->pluck('email')->all();
        $data = $request->validate([
            'automatic_notifications_enabled' => ['required', 'boolean'],
            'notification_email_enabled' => ['required', 'boolean'],
            'notification_email_recipients' => ['sometimes', 'array', 'max:20'],
            'notification_email_recipients.*' => ['email', 'distinct', Rule::in($adminEmails)],
            'notification_events' => ['sometimes', 'array', 'max:10'],
            'notification_events.*' => ['string', 'distinct', Rule::in(array_keys(AccessNotice::EVENTS))],
        ]);
        CompanySetting::updateOrCreate(['company_id' => $companyId], [
            'automatic_notifications_enabled' => $data['automatic_notifications_enabled'],
            'notification_email_enabled' => $data['notification_email_enabled'],
            'notification_email_recipients' => array_values($data['notification_email_recipients'] ?? []),
            'notification_events' => array_values($data['notification_events'] ?? []),
        ]);
        $audit->record('automations.updated', $request->user()->company, $companyId, [
            'automatic' => (bool) $data['automatic_notifications_enabled'],
            'email' => (bool) $data['notification_email_enabled'],
        ]);

        return back()->with('status', __('Automatizaciones actualizadas.'));
    }

    private function admins(int $companyId)
    {
        return User::where('company_id', $companyId)->where('role', 'company_admin')
            ->where('is_active', true)->orderBy('name')->get(['id', 'name', 'email']);
    }
}
