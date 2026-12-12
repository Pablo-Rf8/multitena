<?php
namespace App\Http\Controllers;

use App\Models\{CompanySetting, Device, MobileSession, User};
use App\Services\AccessNotice;
use App\Services\CompanyDomains;
use Illuminate\Http\{JsonResponse, Request};
use Illuminate\Support\Facades\Hash;

class MobileAuthController extends Controller
{
    public function login(Request $request, CompanyDomains $domains): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'company_code' => ['nullable', 'string', 'max:255'],
            'device_id' => ['required', 'string', 'min:8', 'max:255'],
            'device_name' => ['required', 'string', 'max:100'],
        ]);
        $company = $domains->findActive($data['company_code'] ?? $data['email']);
        $user = User::where('email', strtolower(trim($data['email'])))->first();
        if (! $company || ! $user || ! Hash::check($data['password'], $user->password) || $user->company_id !== $company->id || ! $user->is_active || ! $user->branch?->is_active || $user->branch?->company_id !== $user->company_id || ($user->role === 'employee' && $user->approval_status !== 'approved')) {
            return response()->json(['message' => 'Credenciales o acceso inválidos.'], 401);
        }
        return $this->finishLogin($request, $user, $data);
    }

    private function finishLogin(Request $request, User $user, array $data): JsonResponse
    {
        $settings = CompanySetting::firstOrCreate(['company_id' => $user->company_id]);
        if ($user->role === 'employee' && ! $settings->employee_access_enabled) {
            return response()->json(['message' => 'Acceso de empleados deshabilitado.'], 403);
        }
        $device = Device::firstOrCreate(
            ['user_id' => $user->id, 'identifier_hash' => hash('sha256', $data['device_id'])],
            ['company_id' => $user->company_id, 'name' => $data['device_name'], 'status' => $settings->require_device_approval ? 'pending' : 'approved']
        );
        if ($device->company_id !== $user->company_id || $device->status !== 'approved') {
            if ($device->wasRecentlyCreated) {
                AccessNotice::admins($user->company_id, 'device_pending', $device->id, 'Dispositivo pendiente de aprobación');
            }
            $message = $device->status === 'revoked' ? __('Dispositivo revocado.') : __('Dispositivo pendiente de aprobación.');
            return response()->json(['message' => $message], 403);
        }
        $expires = now()->addHours($settings->token_lifetime_hours);
        $token = $user->createToken('mobile:'.$user->company_id.':'.$device->id, ['mobile'], $expires);
        $session = MobileSession::create([
            'company_id' => $user->company_id, 'user_id' => $user->id, 'device_id' => $device->id,
            'token_id' => $token->accessToken->id, 'channel' => 'mobile', 'auth_method' => 'password', 'started_at' => now(), 'last_seen_at' => now(), 'expires_at' => $expires,
        ]);
        $device->update(['last_seen_at' => now()]);
        $user->forceFill(['last_login_at' => now()])->save();
        return response()->json(['token' => $token->plainTextToken, 'token_type' => 'Bearer', 'expires_at' => $expires->toIso8601String(), 'user' => ['id' => $user->id, 'name' => $user->name, 'role' => $user->role, 'company_id' => $user->company_id]]);
    }

    public function session(Request $request): JsonResponse
    {
        return response()->json(['user' => $request->user()->only(['id', 'name', 'email', 'role', 'company_id', 'branch_id']), 'session' => $request->attributes->get('mobile_session')]);
    }

    public function logout(Request $request): JsonResponse
    {
        $session = $request->attributes->get('mobile_session');
        $session->update(['status' => 'closed', 'ended_at' => now(), 'end_reason' => 'logout']);
        $request->user()->currentAccessToken()->delete();
        return response()->json(['message' => 'Sesión cerrada.']);
    }

    public function registerPush(Request $request): JsonResponse
    {
        $data = $request->validate(['push_token' => ['required', 'string', 'max:4096']]);
        $session = $request->attributes->get('mobile_session');
        $session->device->update(['push_token' => $data['push_token']]);
        return response()->json(['message' => 'Dispositivo actualizado.']);
    }
}
