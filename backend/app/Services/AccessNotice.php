<?php

namespace App\Services;

use App\Jobs\SendAccessPush;
use App\Mail\AdministrativeAccessNotice;
use App\Models\Company;
use App\Models\CompanySetting;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class AccessNotice
{
    public const EVENTS = [
        'employee_pending' => 'Solicitud de registro',
        'employee_approved' => 'Empleado aprobado',
        'employee_rejected' => 'Empleado rechazado',
        'employee_suspended' => 'Empleado suspendido',
        'employee_reactivated' => 'Empleado reactivado',
        'device_pending' => 'Nuevo dispositivo pendiente',
        'device_approved' => 'Dispositivo aprobado',
        'device_revoked' => 'Dispositivo revocado',
    ];

    public static function admins(int $companyId, string $kind, int $subjectId, string $title): void
    {
        $settings = self::settings($companyId, $kind);
        if (! $settings) return;

        foreach (User::where('company_id', $companyId)->where('role', 'company_admin')->where('is_active', true)->get() as $admin) {
            self::deliver($admin, $kind, $subjectId, $title);
        }
        self::email($companyId, $kind, $settings);
    }

    public static function user(User $recipient, string $kind, int $subjectId, string $title): void
    {
        if (! $recipient->company_id) return;
        $settings = self::settings($recipient->company_id, $kind);
        if (! $settings) return;

        self::deliver($recipient, $kind, $subjectId, $title);
        self::email($recipient->company_id, $kind, $settings);
    }

    private static function settings(int $companyId, string $kind): ?CompanySetting
    {
        $settings = CompanySetting::where('company_id', $companyId)->first();
        if ($settings && (! $settings->automatic_notifications_enabled
            || ($settings->notification_events !== null && ! in_array($kind, $settings->notification_events, true)))) {
            return null;
        }

        return $settings ?? new CompanySetting(['company_id' => $companyId]);
    }

    private static function deliver(User $recipient, string $kind, int $subjectId, string $title): void
    {
        $id = DB::table('access_notifications')->insertGetId([
            'company_id' => $recipient->company_id, 'recipient_id' => $recipient->id,
            'kind' => $kind, 'subject_id' => $subjectId, 'title' => $title,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        if (config('services.fcm.project_id') && config('services.fcm.credentials_file')) {
            SendAccessPush::dispatch($id)->afterCommit();
        }
    }

    private static function email(int $companyId, string $kind, CompanySetting $settings): void
    {
        if (! $settings->notification_email_enabled) return;
        $chosen = $settings->notification_email_recipients ?? [];
        if ($chosen === []) return;
        $emails = User::where('company_id', $companyId)->where('role', 'company_admin')
            ->where('is_active', true)->whereIn('email', $chosen)->pluck('email')->all();
        if ($emails === []) return;
        $company = Company::find($companyId);
        if (! $company) return;
        Mail::to($emails)->queue((new AdministrativeAccessNotice($company->name, self::EVENTS[$kind] ?? 'Aviso administrativo'))->afterCommit());
    }
}
