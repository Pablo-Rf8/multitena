<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->json('menu_preferences')->nullable();
        });
        Schema::table('company_settings', function (Blueprint $table) {
            $table->boolean('automatic_notifications_enabled')->default(true);
            $table->boolean('notification_email_enabled')->default(false);
            $table->json('notification_email_recipients')->nullable();
            $table->json('notification_events')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('company_settings', function (Blueprint $table) {
            $table->dropColumn(['automatic_notifications_enabled', 'notification_email_enabled', 'notification_email_recipients', 'notification_events']);
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('menu_preferences');
        });
    }
};
