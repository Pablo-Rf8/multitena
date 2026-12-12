<?php

namespace Tests\Feature;

use App\Mail\AdministrativeAccessNotice;
use App\Models\ActivityLog;
use App\Models\CompanySetting;
use App\Models\Contact;
use App\Models\User;
use App\Services\AccessNotice;
use App\Services\CreateCompany;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class NavigationAndAutomationTest extends TestCase
{
    use RefreshDatabase;

    public function test_menu_choice_is_personal_and_cannot_grant_employee_permissions(): void
    {
        $company = app(CreateCompany::class)->handle('Pepsi', 'admin@pepsi.test', 'correct-horse-battery');
        $admin = $company->users()->firstOrFail();
        $other = $company->users()->create([
            'name' => 'Segundo admin', 'email' => 'other@pepsi.test', 'password' => 'correct-horse-battery',
            'role' => 'company_admin', 'branch_id' => $admin->branch_id,
        ]);
        $this->actingAs($admin)->put(route('account.menu.update'), ['sections' => ['credentials']])->assertRedirect();
        $this->get(route('dashboard'))->assertOk()->assertSee('Accesos propios y compartidos')
            ->assertDontSee('Personas y seguimiento')->assertDontSee('Negocios y etapas');
        $this->get(route('account.menu.edit'))->assertOk()->assertSee('name="sections[]"', false);
        $this->actingAs($other)->get(route('dashboard'))->assertOk()->assertSee('Personas y seguimiento');

        $employee = $company->users()->create([
            'name' => 'Empleado', 'email' => 'employee@pepsi.test', 'password' => 'correct-horse-battery',
            'role' => 'employee', 'branch_id' => $admin->branch_id, 'approval_status' => 'approved',
        ]);
        $this->actingAs($employee)->put(route('account.menu.update'), ['sections' => ['contacts']])->assertSessionHasErrors('sections.0');
        $this->get(route('contacts.index'))->assertForbidden();
    }

    public function test_super_admin_can_switch_only_between_demo_companies_and_return(): void
    {
        $pepsi = app(CreateCompany::class)->handle('Pepsi DEMO', 'admin@pepsi.test', 'correct-horse-battery', true);
        $coca = app(CreateCompany::class)->handle('Coca-Cola DEMO', 'admin@coca.test', 'correct-horse-battery', true);
        $real = app(CreateCompany::class)->handle('Real', 'admin@real.test', 'correct-horse-battery');
        $super = User::factory()->create(['role' => 'super_admin', 'company_id' => null, 'branch_id' => null]);

        $this->actingAs($super)->get(route('dashboard'))->assertOk()
            ->assertSee(route('demo.switch', $pepsi))->assertSee(route('demo.switch', $coca))
            ->assertDontSee(route('demo.switch', $real));
        $this->post(route('demo.switch', $real))->assertNotFound();
        $this->post(route('demo.switch', $pepsi))->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($pepsi->users()->firstOrFail());
        $this->get(route('dashboard'))->assertOk()->assertSee('Modo DEMO')->assertSee('Panel global');
        $this->get(route('account.menu.edit'))->assertForbidden();
        $this->get(route('companies.show', $real))->assertForbidden();
        $this->post(route('demo.switch', $coca))->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($coca->users()->firstOrFail());
        $this->post(route('demo.exit'))->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($super);
        $this->assertSame(2, ActivityLog::where('actor_id', $super->id)->where('event', 'demo_preview.started')->count());
        $this->assertSame(2, ActivityLog::where('actor_id', $super->id)->where('event', 'demo_preview.ended')->count());
    }

    public function test_company_automation_recipients_are_scoped_and_events_can_be_disabled(): void
    {
        Mail::fake();
        $pepsi = app(CreateCompany::class)->handle('Pepsi', 'admin@pepsi.test', 'correct-horse-battery');
        $coca = app(CreateCompany::class)->handle('Coca-Cola', 'admin@coca.test', 'correct-horse-battery');
        $admin = $pepsi->users()->firstOrFail();
        $otherEmail = $coca->users()->firstOrFail()->email;

        $this->actingAs($admin)->get(route('workforce.automations.edit'))->assertOk()
            ->assertSee($admin->email)->assertDontSee($otherEmail);
        $this->put(route('workforce.automations.update'), [
            'automatic_notifications_enabled' => 1, 'notification_email_enabled' => 1,
            'notification_events' => ['employee_pending'], 'notification_email_recipients' => [$otherEmail],
        ])->assertSessionHasErrors('notification_email_recipients.0');
        $this->assertDatabaseMissing('company_settings', ['company_id' => $pepsi->id, 'notification_email_enabled' => 1]);

        $this->put(route('workforce.automations.update'), [
            'automatic_notifications_enabled' => 1, 'notification_email_enabled' => 1,
            'notification_events' => ['employee_pending'], 'notification_email_recipients' => [$admin->email],
        ])->assertRedirect();
        AccessNotice::admins($pepsi->id, 'employee_pending', 123, 'Solicitud nueva');
        Mail::assertQueued(AdministrativeAccessNotice::class, fn ($mail) => $mail->hasTo($admin->email));
        $this->assertStringContainsString('Pepsi', (new AdministrativeAccessNotice('Pepsi', 'Solicitud de registro'))->render());
        $this->assertSame(1, DB::table('access_notifications')->where('company_id', $pepsi->id)->count());
        AccessNotice::admins($pepsi->id, 'device_pending', 124, 'Dispositivo nuevo');
        $this->assertSame(1, DB::table('access_notifications')->where('company_id', $pepsi->id)->count());

        $this->put(route('workforce.automations.update'), [
            'automatic_notifications_enabled' => 0, 'notification_email_enabled' => 1,
            'notification_events' => ['employee_pending'], 'notification_email_recipients' => [$admin->email],
        ])->assertRedirect();
        AccessNotice::admins($pepsi->id, 'employee_pending', 125, 'Solicitud nueva');
        $this->assertSame(1, DB::table('access_notifications')->where('company_id', $pepsi->id)->count());
        Mail::assertQueued(AdministrativeAccessNotice::class, 1);
        $this->assertFalse(CompanySetting::where('company_id', $pepsi->id)->firstOrFail()->automatic_notifications_enabled);
    }
}
