<?php

namespace App\Support;

use App\Models\User;

class MenuPreferences
{
    public static function allowed(User $user): array
    {
        if ($user->role === 'super_admin') {
            return ['shared_credentials', 'create_company', 'register_employee'];
        }

        $items = ['notifications', 'credentials', 'templates'];
        $permissions = $user->role === 'employee' && $user->category?->is_active
            ? ($user->category->permissions ?? []) : [];
        if ($user->role !== 'employee' || in_array('contacts.read', $permissions, true)) {
            $items[] = 'contacts';
        }
        if ($user->role !== 'employee' || in_array('opportunities.read', $permissions, true)) {
            $items[] = 'opportunities';
        }
        if ($user->role === 'company_admin') {
            array_push($items, 'branches', 'team', 'workforce');
        }

        return $items;
    }

    public static function visible(User $user, string $item): bool
    {
        return in_array($item, self::allowed($user), true)
            && (session()->has('demo_preview') || $user->menu_preferences === null || in_array($item, $user->menu_preferences, true));
    }
}
