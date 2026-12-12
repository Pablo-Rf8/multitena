<?php

use App\Http\Controllers\ActivityController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BranchController;
use App\Http\Controllers\BranchUserController;
use App\Http\Controllers\CompanyAdminController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\ContactNoteController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\OpportunityController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\WorkforceController;
use App\Http\Controllers\BrandingController;
use App\Http\Controllers\AccessNotificationController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\CredentialController;
use App\Http\Controllers\CredentialTemplateController;
use App\Http\Controllers\DemoPreviewController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\MenuPreferenceController;
use App\Http\Controllers\AutomationController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('dashboard'));
Route::post('/locale', [LocaleController::class, 'update'])->name('locale.update');

Route::get('/assets/app.css', fn () => response()->file(base_path('../frontend/css/app.css'), ['Content-Type' => 'text/css']))->name('assets.css');
Route::get('/assets/app.js', fn () => response()->file(base_path('../frontend/js/app.js'), ['Content-Type' => 'text/javascript']))->name('assets.js');
Route::get('/assets/theme.css', fn () => response()->file(base_path('../frontend/css/theme.css'), ['Content-Type' => 'text/css']))->name('assets.theme');
Route::get('/assets/pages/{name}.css', function (string $name) {
    $file = base_path('../frontend/css/pages/'.$name.'.css');
    abort_unless(is_file($file), 404);
    return response()->file($file, ['Content-Type' => 'text/css']);
})->where('name', '[a-z][a-z0-9-]*')->name('assets.page.css');
Route::get('/assets/pages/{name}.js', function (string $name) {
    $file = base_path('../frontend/js/pages/'.$name.'.js');
    abort_unless(is_file($file), 404);
    return response()->file($file, ['Content-Type' => 'text/javascript']);
})->where('name', '[a-z][a-z0-9-]*')->name('assets.page.js');
Route::get('/assets/demo/pepsi.svg', fn () => response()->file(base_path('../frontend/assets/pepsi-demo.svg'), ['Content-Type' => 'image/svg+xml']))->name('assets.demo-pepsi');
Route::get('/assets/demo/coca-cola.svg', fn () => response()->file(base_path('../frontend/assets/coca-cola-demo.svg'), ['Content-Type' => 'image/svg+xml']))->name('assets.demo-coca-cola');
Route::get('/assets/company-logo/{code}', [BrandingController::class, 'publicLogo'])->name('branding.public-logo');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'show'])->name('login');
    Route::post('/login/company', [AuthController::class, 'selectCompany'])->middleware('throttle:10,1')->name('login.company');
    Route::get('/login/platform', [AuthController::class, 'selectPlatform'])->name('login.platform');
    Route::get('/login/change', [AuthController::class, 'changeContext'])->name('login.change');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
    Route::get('/forgot-password', [PasswordResetController::class, 'requestForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendLink'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'resetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:5,1')->name('password.store');
});

Route::middleware(['auth', 'demo_preview', 'active_account'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::post('/demo/exit', [DemoPreviewController::class, 'stop'])->name('demo.exit');
    Route::post('/demo/switch/{company}', [DemoPreviewController::class, 'switch'])->name('demo.switch');
    Route::get('/account/menu', [MenuPreferenceController::class, 'edit'])->name('account.menu.edit');
    Route::put('/account/menu', [MenuPreferenceController::class, 'update'])->name('account.menu.update');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::get('/profile/edit', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('/notifications', [AccessNotificationController::class, 'index'])->name('notifications.index');
    Route::patch('/notifications/{notification}/read', [AccessNotificationController::class, 'read'])->name('notifications.read');
    Route::get('/account/password', [PasswordController::class, 'edit'])->name('password.edit');
    Route::put('/account/password', [PasswordController::class, 'update'])->name('password.update');
    Route::get('/branding/logo', [BrandingController::class, 'logo'])->middleware('tenant_user')->name('branding.logo');
    Route::get('/credentials', [CredentialController::class, 'index'])->name('credentials.index');
    Route::get('/credentials/{credential}', [CredentialController::class, 'show'])->whereNumber('credential')->name('credentials.show');
    Route::post('/credentials/{credential}/fields/{field}/reveal', [CredentialController::class, 'reveal'])
        ->whereNumber('credential')->whereNumber('field')->middleware('throttle:20,1')->name('credentials.reveal');

    Route::middleware('tenant_user')->group(function () {
        Route::get('/credential-templates', [CredentialTemplateController::class, 'index'])->name('credential-templates.index');
        Route::get('/credential-templates/create', [CredentialTemplateController::class, 'create'])->name('credential-templates.create');
        Route::post('/credential-templates', [CredentialTemplateController::class, 'store'])->name('credential-templates.store');
        Route::get('/credential-templates/{template}', [CredentialTemplateController::class, 'show'])->name('credential-templates.show');
        Route::get('/credential-templates/{template}/sharing', [CredentialTemplateController::class, 'sharing'])->name('credential-templates.sharing');
        Route::get('/credential-templates/{template}/edit', [CredentialTemplateController::class, 'edit'])->name('credential-templates.edit');
        Route::put('/credential-templates/{template}', [CredentialTemplateController::class, 'update'])->name('credential-templates.update');
        Route::delete('/credential-templates/{template}', [CredentialTemplateController::class, 'destroy'])->name('credential-templates.destroy');
        Route::post('/credential-templates/{template}/shares', [CredentialTemplateController::class, 'share'])->name('credential-templates.shares.store');
        Route::delete('/credential-templates/{template}/shares/{share}', [CredentialTemplateController::class, 'revokeShare'])->name('credential-templates.shares.destroy');
        Route::get('/credentials/create', [CredentialController::class, 'create'])->name('credentials.create');
        Route::post('/credentials', [CredentialController::class, 'store'])->name('credentials.store');
        Route::get('/credentials/{credential}/edit', [CredentialController::class, 'edit'])->name('credentials.edit');
        Route::get('/credentials/{credential}/sharing', [CredentialController::class, 'sharing'])->name('credentials.sharing');
        Route::get('/credentials/{credential}/permissions', [CredentialController::class, 'permissions'])->name('credentials.permissions');
        Route::get('/credentials/{credential}/history', [CredentialController::class, 'history'])->name('credentials.history');
        Route::put('/credentials/{credential}', [CredentialController::class, 'update'])->name('credentials.update');
        Route::delete('/credentials/{credential}', [CredentialController::class, 'destroy'])->name('credentials.destroy');
        Route::post('/credentials/{credential}/grants', [CredentialController::class, 'grant'])->name('credentials.grants.store');
        Route::delete('/credentials/{credential}/grants/{user}', [CredentialController::class, 'revoke'])->name('credentials.grants.destroy');
        Route::post('/credentials/{credential}/shares', [CredentialController::class, 'share'])->name('credentials.shares.store');
        Route::delete('/credentials/{credential}/shares/{share}', [CredentialController::class, 'revokeShare'])->name('credentials.shares.destroy');
        Route::post('/credentials/{credential}/favorite', [CredentialController::class, 'favorite'])->name('credentials.favorite.store');
        Route::delete('/credentials/{credential}/favorite', [CredentialController::class, 'unfavorite'])->name('credentials.favorite.destroy');
        Route::get('/contacts', [ContactController::class, 'index'])->middleware('crm_permission:contacts.read')->name('contacts.index');
        Route::get('/contacts/export', [ContactController::class, 'export'])->middleware('crm_permission:contacts.read')->name('contacts.export');
        Route::get('/contacts/create', [ContactController::class, 'create'])->middleware('crm_permission:contacts.write')->name('contacts.create');
        Route::post('/contacts', [ContactController::class, 'store'])->middleware('crm_permission:contacts.write')->name('contacts.store');
        Route::get('/contacts/{contact}', [ContactController::class, 'show'])->middleware('crm_permission:contacts.read')->name('contacts.show');
        Route::get('/contacts/{contact}/edit', [ContactController::class, 'edit'])->middleware('crm_permission:contacts.write')->name('contacts.edit');
        Route::put('/contacts/{contact}', [ContactController::class, 'update'])->middleware('crm_permission:contacts.write')->name('contacts.update');
        Route::post('/contacts/{contact}/notes', [ContactNoteController::class, 'store'])->middleware('crm_permission:contacts.write')->name('contacts.notes.store');
        Route::get('/opportunities', [OpportunityController::class, 'index'])->middleware('crm_permission:opportunities.read')->name('opportunities.index');
        Route::get('/opportunities/export', [OpportunityController::class, 'export'])->middleware('crm_permission:opportunities.read')->name('opportunities.export');
        Route::get('/opportunities/create', [OpportunityController::class, 'create'])->middleware('crm_permission:opportunities.write')->name('opportunities.create');
        Route::post('/opportunities', [OpportunityController::class, 'store'])->middleware('crm_permission:opportunities.write')->name('opportunities.store');
        Route::get('/opportunities/{opportunity}/edit', [OpportunityController::class, 'edit'])->middleware('crm_permission:opportunities.write')->name('opportunities.edit');
        Route::put('/opportunities/{opportunity}', [OpportunityController::class, 'update'])->middleware('crm_permission:opportunities.write')->name('opportunities.update');
    });

    Route::middleware('company_admin')->group(function () {
        Route::get('/branding', [BrandingController::class, 'edit'])->name('branding.edit');
        Route::put('/branding', [BrandingController::class, 'update'])->name('branding.update');
        Route::get('/workforce', [WorkforceController::class, 'index'])->name('workforce.index');
        Route::get('/workforce/categories', [WorkforceController::class, 'categories'])->name('workforce.categories.index');
        Route::get('/workforce/settings', [WorkforceController::class, 'settingsPage'])->name('workforce.settings.edit');
        Route::get('/workforce/automations', [AutomationController::class, 'edit'])->name('workforce.automations.edit');
        Route::put('/workforce/automations', [AutomationController::class, 'update'])->name('workforce.automations.update');
        Route::get('/workforce/devices', [WorkforceController::class, 'devices'])->name('workforce.devices.index');
        Route::get('/workforce/sessions', [WorkforceController::class, 'sessions'])->name('workforce.sessions.index');
        Route::get('/branches', [DashboardController::class, 'branches'])->name('branches.index');
        Route::get('/team', [DashboardController::class, 'team'])->name('team.index');
        Route::get('/workforce/employees/create', [WorkforceController::class, 'createForCompany'])->name('workforce.employees.create');
        Route::post('/workforce/employees', [WorkforceController::class, 'storeForCompany'])->name('workforce.employees.store');
        Route::post('/workforce/categories', [WorkforceController::class, 'category'])->name('workforce.categories');
        Route::put('/workforce/categories/{category}', [WorkforceController::class, 'updateCategory'])->name('workforce.categories.update');
        Route::delete('/workforce/categories/{category}', [WorkforceController::class, 'deleteCategory'])->name('workforce.categories.delete');
        Route::get('/workforce/employees/{employee}/edit', [WorkforceController::class, 'editEmployee'])->name('workforce.employees.edit');
        Route::put('/workforce/employees/{employee}', [WorkforceController::class, 'updateEmployee'])->name('workforce.employees.update');
        Route::patch('/workforce/employees/{employee}/status', [WorkforceController::class, 'employeeStatus'])->name('workforce.employees.status');
        Route::patch('/workforce/sessions/{session}/end', [WorkforceController::class, 'endSession'])->name('workforce.sessions.end');
        Route::put('/workforce/settings', [WorkforceController::class, 'settings'])->name('workforce.settings');
        Route::patch('/workforce/employees/{employee}', [WorkforceController::class, 'review'])->name('workforce.review');
        Route::patch('/workforce/employees/{employee}/category', [WorkforceController::class, 'assignCategory'])->name('workforce.assign-category');
        Route::patch('/workforce/devices/{device}', [WorkforceController::class, 'device'])->name('workforce.device');
        Route::get('/branches/create', [BranchController::class, 'create'])->name('branches.create');
        Route::post('/branches', [BranchController::class, 'store'])->name('branches.store');
        Route::get('/branches/{branch}/edit', [BranchController::class, 'edit'])->name('branches.edit');
        Route::put('/branches/{branch}', [BranchController::class, 'update'])->name('branches.update');
        Route::patch('/branches/{branch}/status', [BranchController::class, 'status'])->name('branches.status');
        Route::get('/branch-users/create', [BranchUserController::class, 'create'])->name('branch-users.create');
        Route::post('/branch-users', [BranchUserController::class, 'store'])->name('branch-users.store');
        Route::get('/branch-users/{user}/edit', [BranchUserController::class, 'edit'])->name('branch-users.edit');
        Route::put('/branch-users/{user}', [BranchUserController::class, 'update'])->name('branch-users.update');
        Route::patch('/branch-users/{user}/status', [BranchUserController::class, 'status'])->name('branch-users.status');
        Route::get('/activity', [ActivityController::class, 'index'])->name('activity.index');
    });

    Route::middleware('super_admin')->group(function () {
        Route::get('/employees/create', [WorkforceController::class, 'create'])->name('employees.create');
        Route::post('/employees', [WorkforceController::class, 'store'])->name('employees.store');
        Route::post('/employees/import', [WorkforceController::class, 'import'])->name('employees.import');
        Route::get('/companies/create', [CompanyController::class, 'create'])->name('companies.create');
        Route::post('/companies', [CompanyController::class, 'store'])->name('companies.store');
        Route::get('/companies/{company}', [CompanyController::class, 'show'])->name('companies.show');
        Route::get('/companies/{company}/branches', [CompanyController::class, 'branches'])->name('companies.branches');
        Route::get('/companies/{company}/admins', [CompanyController::class, 'admins'])->name('companies.admins');
        Route::get('/companies/{company}/activity', [CompanyController::class, 'activity'])->name('companies.activity');
        Route::get('/companies/{company}/employees', [CompanyController::class, 'employees'])->name('companies.employees');
        Route::get('/companies/{company}/edit', [CompanyController::class, 'edit'])->name('companies.edit');
        Route::put('/companies/{company}', [CompanyController::class, 'update'])->name('companies.update');
        Route::patch('/companies/{company}/status', [CompanyController::class, 'status'])->name('companies.status');
        Route::get('/companies/{company}/admins/create', [CompanyAdminController::class, 'create'])->name('company-admins.create');
        Route::post('/companies/{company}/admins', [CompanyAdminController::class, 'store'])->name('company-admins.store');
        Route::get('/companies/{company}/admins/{user}/edit', [CompanyAdminController::class, 'edit'])->name('company-admins.edit');
        Route::put('/companies/{company}/admins/{user}', [CompanyAdminController::class, 'update'])->name('company-admins.update');
        Route::patch('/companies/{company}/admins/{user}/status', [CompanyAdminController::class, 'status'])->name('company-admins.status');
    });
});
