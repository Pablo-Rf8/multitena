<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\CompanySetting;
use App\Models\Credential;
use App\Models\CredentialAccess;
use App\Models\CredentialTemplate;
use App\Models\Device;
use App\Models\MobileSession;
use App\Models\User;
use App\Services\CreateCompany;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class BugfixRegressionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_credential_history_paginates_past_twenty_openings_and_empty_optional_password_shows_dash(): void
    {
        $company = app(CreateCompany::class)->handle('Acme', 'admin@acme.test', 'correct-horse-battery');
        $admin = $company->users()->firstOrFail();
        $template = CredentialTemplate::create(['company_id' => $company->id, 'name' => 'Portal']);
        $template->fields()->create(['name' => 'Secreto opcional', 'type' => 'password', 'required' => false, 'position' => 0]);
        $credential = Credential::create([
            'company_id' => $company->id, 'template_id' => $template->id,
            'owner_id' => $admin->id, 'title' => 'Panel sin clave', 'visibility' => 'private',
        ]);

        for ($i = 0; $i < 22; $i++) {
            CredentialAccess::create([
                'company_id' => $company->id, 'credential_id' => $credential->id,
                'user_id' => $admin->id, 'opened_at' => now()->subMinutes($i),
            ]);
        }

        $this->actingAs($admin)->get(route('credentials.history', $credential))
            ->assertOk()
            ->assertSee('1–20 de 22');

        $this->actingAs($admin)->get(route('credentials.show', $credential))
            ->assertOk()
            ->assertDontSee('••••••••');
    }

    public function test_central_branch_can_be_edited_in_english_without_renaming(): void
    {
        $company = app(CreateCompany::class)->handle('Pepsi', 'admin@pepsi.test', 'correct-horse-battery');
        $admin = $company->users()->firstOrFail();
        $central = $company->branches()->where('is_central', true)->firstOrFail();

        $this->actingAs($admin)->withSession(['locale' => 'en'])
            ->put(route('branches.update', $central), [
                'name' => 'Central',
                'address' => 'Main Avenue 123',
                'phone' => '5555-0000',
            ])
            ->assertRedirect(route('dashboard'));

        $central->refresh();
        $this->assertSame('Central', $central->name);
        $this->assertSame('Main Avenue 123', $central->address);

        $this->actingAs($admin)->withSession(['locale' => 'en'])
            ->put(route('branches.update', $central), ['name' => 'Head office'])
            ->assertSessionHasErrors('name');
    }

    public function test_dashboard_does_not_link_to_broken_opportunities_create_route(): void
    {
        $company = app(CreateCompany::class)->handle('Atlas', 'admin@atlas.test', 'correct-horse-battery');
        $admin = $company->users()->firstOrFail();

        $this->actingAs($admin)->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee(route('opportunities.create'))
            ->assertSee(route('opportunities.index'));
    }

    public function test_updating_employee_with_uppercase_duplicate_email_returns_validation_error(): void
    {
        $company = app(CreateCompany::class)->handle('Norte', 'admin@norte.test', 'correct-horse-battery');
        $admin = $company->users()->firstOrFail();
        $branch = $company->branches()->firstOrFail();
        $employee = $company->users()->create([
            'branch_id' => $branch->id, 'name' => 'Ana', 'email' => 'ana@norte.test',
            'password' => 'correct-horse-battery', 'role' => 'employee', 'approval_status' => 'approved',
        ]);

        $this->actingAs($admin)->put(route('workforce.employees.update', $employee), [
            'name' => 'Ana',
            'email' => 'ADMIN@norte.test',
            'branch_id' => $branch->id,
            'is_active' => 1,
        ])->assertSessionHasErrors('email');
    }

    public function test_suspending_company_or_branch_or_resetting_password_revokes_mobile_sessions_and_tokens(): void
    {
        $super = User::create(['name' => 'Super', 'email' => 'super@multitena.test', 'password' => 'correct-horse-battery', 'role' => 'super_admin']);
        $company = app(CreateCompany::class)->handle('Sol', 'admin@sol.test', 'correct-horse-battery');
        $admin = $company->users()->firstOrFail();
        $branch = $company->branches()->create(['name' => 'Sur', 'is_central' => false]);
        $branchAdmin = $company->users()->create([
            'branch_id' => $branch->id, 'name' => 'Sur Admin', 'email' => 'sur@sol.test',
            'password' => 'correct-horse-battery', 'role' => 'branch_admin',
        ]);

        $login = $this->postJson('/api/login', [
            'email' => 'sur@sol.test', 'password' => 'correct-horse-battery',
            'company_code' => $company->code, 'device_id' => 'device-sur-12345', 'device_name' => 'Phone Sur',
        ])->assertOk();
        $this->assertNotNull($branchAdmin->fresh()->last_login_at);
        $token = $login->json('token');

        // Suspending branch revokes branch admin's session and deletes Sanctum token
        $this->actingAs($admin)->patch(route('branches.status', $branch), ['is_active' => '0'])->assertRedirect();
        $this->assertDatabaseHas('mobile_sessions', ['user_id' => $branchAdmin->id, 'status' => 'revoked', 'end_reason' => 'branch_suspended']);
        $this->assertDatabaseCount('personal_access_tokens', 0);

        // Reactivating branch does not resurrect old token
        $this->actingAs($admin)->patch(route('branches.status', $branch), ['is_active' => '1'])->assertRedirect();
        $this->withToken($token)->getJson('/api/session')->assertUnauthorized();

        // Changing password revokes active mobile tokens while keeping current web session alive
        $this->postJson('/api/login', [
            'email' => 'admin@sol.test', 'password' => 'correct-horse-battery',
            'company_code' => $company->code, 'device_id' => 'device-admin-12345', 'device_name' => 'Phone Admin',
        ])->assertOk();
        $this->actingAs($admin)->put(route('password.update'), [
            'current_password' => 'correct-horse-battery',
            'password' => 'another-secure-password-456',
            'password_confirmation' => 'another-secure-password-456',
        ])->assertRedirect(route('dashboard'));
        $this->assertDatabaseHas('mobile_sessions', ['user_id' => $admin->id, 'status' => 'revoked', 'end_reason' => 'password_changed']);
        $this->assertDatabaseCount('personal_access_tokens', 0);

        // Suspending company revokes remaining active tokens
        $this->postJson('/api/login', [
            'email' => 'admin@sol.test', 'password' => 'another-secure-password-456',
            'company_code' => $company->code, 'device_id' => 'device-admin-12345', 'device_name' => 'Phone Admin',
        ])->assertOk();
        $this->actingAs($super)->patch(route('companies.status', $company), ['is_active' => '0'])->assertRedirect();
        $this->assertDatabaseHas('mobile_sessions', ['user_id' => $admin->id, 'status' => 'revoked', 'end_reason' => 'company_suspended']);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_password_reset_accepts_uppercase_email_and_revokes_mobile_sessions(): void
    {
        $company = app(CreateCompany::class)->handle('SolReset', 'admin@solreset.test', 'correct-horse-battery');
        $admin = $company->users()->firstOrFail();

        $this->postJson('/api/login', [
            'email' => 'admin@solreset.test', 'password' => 'correct-horse-battery',
            'company_code' => $company->code, 'device_id' => 'device-reset-12345', 'device_name' => 'Phone Reset',
        ])->assertOk();
        $resetToken = Password::createToken($admin);

        $this->post(route('password.store'), [
            'token' => $resetToken,
            'email' => 'ADMIN@SOLRESET.TEST',
            'password' => 'new-secure-password-123',
            'password_confirmation' => 'new-secure-password-123',
        ])->assertRedirect(route('login'));

        $this->assertDatabaseHas('mobile_sessions', ['user_id' => $admin->id, 'status' => 'revoked', 'end_reason' => 'password_reset']);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_mobile_session_defaults_employee_access_to_enabled_when_settings_row_missing_and_reports_revoked_device(): void
    {
        $company = app(CreateCompany::class)->handle('Luna', 'admin@luna.test', 'correct-horse-battery');
        $branch = $company->branches()->firstOrFail();
        $employee = $company->users()->create([
            'branch_id' => $branch->id, 'name' => 'Luis', 'email' => 'luis@luna.test',
            'password' => 'correct-horse-battery', 'role' => 'employee', 'approval_status' => 'approved',
        ]);
        $device = Device::create([
            'company_id' => $company->id, 'user_id' => $employee->id,
            'identifier_hash' => hash('sha256', 'device-luna-12345'),
            'name' => 'Pixel', 'status' => 'approved',
        ]);
        $token = $employee->createToken('mobile', ['mobile'], now()->addHours(2));
        MobileSession::create([
            'company_id' => $company->id, 'user_id' => $employee->id, 'device_id' => $device->id,
            'token_id' => $token->accessToken->id, 'channel' => 'mobile', 'auth_method' => 'password',
            'started_at' => now(), 'last_seen_at' => now(), 'expires_at' => now()->addHours(2),
        ]);

        // No company_settings row exists yet
        $this->assertDatabaseCount('company_settings', 0);
        $this->withToken($token->plainTextToken)->getJson('/api/session')->assertOk();

        // Revoked device returns specific message on mobile login
        $device->update(['status' => 'revoked']);
        $this->postJson('/api/login', [
            'email' => 'luis@luna.test', 'password' => 'correct-horse-battery',
            'company_code' => $company->code, 'device_id' => 'device-luna-12345', 'device_name' => 'Pixel',
        ])->assertForbidden()->assertJsonPath('message', 'Dispositivo revocado.');
    }

    public function test_employee_with_only_opportunity_permissions_redirects_to_opportunities_index_after_update(): void
    {
        $company = app(CreateCompany::class)->handle('Delta', 'admin@delta.test', 'correct-horse-battery');
        $branch = $company->branches()->firstOrFail();
        $category = Category::create([
            'company_id' => $company->id, 'name' => 'Ventas',
            'permissions' => ['opportunities.read', 'opportunities.write'],
        ]);
        $employee = $company->users()->create([
            'branch_id' => $branch->id, 'category_id' => $category->id,
            'name' => 'Sofía', 'email' => 'sofia@delta.test',
            'password' => 'correct-horse-battery', 'role' => 'employee', 'approval_status' => 'approved',
        ]);
        $contact = $company->contacts()->create(['branch_id' => $branch->id, 'name' => 'Cliente', 'status' => 'customer']);
        $opportunity = $contact->opportunities()->create([
            'company_id' => $company->id, 'branch_id' => $branch->id,
            'title' => 'Contrato', 'amount_cents' => 10000, 'stage' => 'new',
        ]);

        $this->actingAs($employee)->put(route('opportunities.update', $opportunity), [
            'title' => 'Contrato actualizado', 'amount' => 150, 'stage' => 'proposal',
        ])->assertRedirect(route('opportunities.index'));
    }

    public function test_demo_preview_blocks_profile_edit_and_csv_import_accepts_utf8_bom(): void
    {
        $super = User::create(['name' => 'Super', 'email' => 'super@multitena.test', 'password' => 'correct-horse-battery', 'role' => 'super_admin']);
        $demo = app(CreateCompany::class)->handle('Pepsi (DEMO)', 'admin@pepsi-demo.test', 'correct-horse-battery', true);
        $demoAdmin = $demo->users()->firstOrFail();

        $this->actingAs($super)->post(route('demo.switch', $demo))->assertRedirect(route('dashboard'));
        $this->get(route('profile.show'))->assertOk()->assertDontSee(route('profile.edit'));
        $this->get(route('profile.edit'))->assertForbidden();
        $this->put(route('profile.update'), ['name' => 'Hack'])->assertForbidden();

        $this->post(route('demo.exit'))->assertRedirect(route('dashboard'));
        $csv = "\xEF\xBB\xBFname,email,password\nJuan Perez,juan@pepsi-demo.test,super-secret-password\n";
        $file = UploadedFile::fake()->createWithContent('employees.csv', $csv);
        $this->post(route('employees.import'), [
            'company_id' => $demo->id,
            'file' => $file,
        ])->assertRedirect()->assertSessionHas('status', '1 empleados importados.');
        $this->assertDatabaseHas('users', ['email' => 'juan@pepsi-demo.test', 'role' => 'employee']);
    }

    public function test_suspended_branch_stays_selectable_on_contact_edit_and_superadmin_hides_empty_context_picker_and_tools(): void
    {
        $super = User::create(['name' => 'Super', 'email' => 'super@multitena.test', 'password' => 'correct-horse-battery', 'role' => 'super_admin']);
        $company = app(CreateCompany::class)->handle('RealCo', 'admin@realco.test', 'correct-horse-battery', false);
        $admin = $company->users()->firstOrFail();
        $branch = $company->branches()->create(['name' => 'Sucursal Cerrada', 'is_central' => false, 'is_active' => false]);
        $contact = $company->contacts()->create(['branch_id' => $branch->id, 'name' => 'Cliente', 'status' => 'prospect']);

        $this->actingAs($admin)->get(route('contacts.edit', $contact))
            ->assertOk()
            ->assertSee('Sucursal Cerrada');

        // No DEMO companies exist -> context picker is hidden; superadmin credentials inbox has no orphan "Herramientas"
        $this->actingAs($super)->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('context-picker');
        $this->actingAs($super)->get(route('credentials.index'))
            ->assertOk()
            ->assertDontSee('Herramientas');
    }
}
