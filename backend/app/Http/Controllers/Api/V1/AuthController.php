<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\OtpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function __construct(private OtpService $otp)
    {
    }

    /**
     * POST /api/v1/auth/otp/request
     * Request an OTP for phone login/signup.
     */
    public function requestOtp(Request $request)
    {
        $validated = $request->validate([
            'phone' => ['required', 'string', 'regex:/^\+?[0-9]{10,15}$/'],
        ]);

        $plain = $this->otp->generate($validated['phone']);

        $response = [
            'message' => 'OTP sent successfully.',
            'phone' => $validated['phone'],
        ];

        // Only expose the OTP in local/dev for testing.
        if (config('services.otp.expose_in_response', true)) {
            $response['otp'] = $plain;
        }

        return response()->json($response);
    }

    /**
     * POST /api/v1/auth/otp/verify
     * Verify OTP and log in (creates the customer account on first login).
     */
    public function verifyOtp(Request $request)
    {
        $validated = $request->validate([
            'phone' => ['required', 'string', 'regex:/^\+?[0-9]{10,15}$/'],
            'otp' => ['required', 'string', 'digits:6'],
            'name' => ['nullable', 'string', 'max:255'],
        ]);

        if (! $this->otp->verify($validated['phone'], $validated['otp'])) {
            return response()->json([
                'message' => 'Invalid or expired OTP. Please request a new one.',
            ], 422);
        }

        $user = User::where('phone', $validated['phone'])->first();
        if (! $user) {
            $user = User::create([
                'name' => $validated['name'] ?? 'Customer',
                'phone' => $validated['phone'],
                'role_as' => User::ROLE_CUSTOMER,
            ]);
            $user->userDetail()->create([
                'user_id' => $user->id,
                'phone' => $validated['phone'],
                'pin_code' => '',
                'address' => '',
            ]);
        } elseif (! empty($validated['name']) && $user->name === 'Customer') {
            $user->update(['name' => $validated['name']]);
        }

        $token = $user->createToken('customer-app')->plainTextToken;

        return response()->json([
            'message' => 'Logged in successfully.',
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => $this->userPayload($user),
        ]);
    }

    /**
     * POST /api/v1/auth/admin/login
     * Email/password login for admin and delivery staff (Admin app).
     */
    public function adminLogin(Request $request)
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $validated['email'])->first();
        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            return response()->json(['message' => 'Invalid credentials.'], 401);
        }

        if (! $user->isAdmin() && ! $user->isStaff()) {
            return response()->json(['message' => 'Access denied. Admin or staff account required.'], 403);
        }

        $token = $user->createToken('admin-app')->plainTextToken;

        return response()->json([
            'message' => 'Logged in successfully.',
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => $this->userPayload($user),
        ]);
    }

    /**
     * POST /api/v1/auth/logout
     */
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()?->delete();
        return response()->json(['message' => 'Logged out successfully.']);
    }

    /**
     * GET /api/v1/auth/me
     */
    public function me(Request $request)
    {
        return response()->json(['user' => $this->userPayload($request->user())]);
    }

    private function userPayload(User $user): array
    {
        $user->loadMissing('userDetail');
        $detail = $user->userDetail;

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone ?? $detail?->phone,
            'role' => $user->isAdmin() ? 'admin' : ($user->isStaff() ? 'staff' : 'customer'),
            'role_as' => (int) $user->role_as,
            'is_blocked' => (bool) ($detail?->is_blocked ?? false),
            'area' => $detail?->area,
            'route' => $detail?->route,
            'per_can_rate' => $detail?->per_can_rate,
            'deposit_amount' => $detail?->deposit_amount,
            'empty_can_balance' => $detail?->empty_can_balance ?? 0,
            'outstanding_balance' => $detail?->outstanding_balance ?? 0,
        ];
    }
}
