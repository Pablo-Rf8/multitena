<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CompanySetting extends Model
{
    protected $attributes = [
        'employee_access_enabled' => true,
        'require_device_approval' => false,
        'token_lifetime_hours' => 720,
        'automatic_notifications_enabled' => true,
        'notification_email_enabled' => false,
    ];

    protected $fillable = ['company_id', 'email_domains', 'employee_access_enabled', 'require_device_approval', 'token_lifetime_hours', 'automatic_notifications_enabled', 'notification_email_enabled', 'notification_email_recipients', 'notification_events'];

    protected function casts(): array
    {
        return ['email_domains' => 'array', 'employee_access_enabled' => 'boolean', 'require_device_approval' => 'boolean', 'automatic_notifications_enabled' => 'boolean', 'notification_email_enabled' => 'boolean', 'notification_email_recipients' => 'array', 'notification_events' => 'array'];
    }
}
