<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ChangePasswordRequest;
use App\Http\Requests\Api\LoginRequest;
use App\Http\Requests\Api\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Mail\OtpVerificationMail;
use App\Models\EmailVerificationOtp;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Laravel\Sanctum\PersonalAccessToken;

class AuthController extends Controller
{
    use ApiResponse;

    private const OTP_LENGTH = 6;
    private const OTP_EXPIRES_MINUTES = 10;
    private const OTP_RESEND_COOLDOWN_SECONDS = 60;
    private const OTP_MAX_ATTEMPTS = 5;

    public function registerUser(RegisterRequest $request): JsonResponse
    {
        $request->merge(['role' => 'user']);

        $data = $request->validated();

        $name = $data['name'] ?? $data['full_name'] ?? 'User';

        $user = User::create([
            'name' => $name,
            'full_name' => $data['full_name'] ?? null,
            'email' => $data['email'],
            'password' => $data['password'],
            'password_changed_at' => now(),
            'phone' => $data['phone'] ?? null,
            'city' => $data['city'] ?? null,
            'disability_type' => $data['disability_type'] ?? null,
            'assistance_needs' => $data['assistance_needs'] ?? null,
            'emergency_contact_name' => $data['emergency_contact_name'] ?? null,
            'emergency_contact_phone' => $data['emergency_contact_phone'] ?? null,
            'role' => 'user',
            'role_locked' => false,
            'role_verified_at' => now(),
            'is_active' => true,
        ]);

        return $this->createAndSendOtp($user, 'user');
    }

    public function registerVolunteer(RegisterRequest $request): JsonResponse
    {
        $request->merge(['role' => 'volunteer']);

        return $this->register($request);
    }

    public function register(RegisterRequest $request): JsonResponse
    {
        $data = $request->validated();

        $name = $data['name'] ?? $data['full_name'] ?? 'User';
        $role = $data['role'] ?? 'user';
        $idDocumentPath = $request->hasFile('id_document')
            ? $this->storeUploadedFile($request->file('id_document'), 'volunteer-documents')
            : null;
        $certificationDocumentPath = ($request->file('certification_document') ?? $request->file('certification'))
            ? $this->storeUploadedFile(($request->file('certification_document') ?? $request->file('certification')), 'volunteer-certifications')
            : null;

        $user = User::create([
            'name' => $name,
            'full_name' => $data['full_name'] ?? null,
            'email' => $data['email'],
            'password' => $data['password'],
            'password_changed_at' => now(),
            'phone' => $data['phone'] ?? null,
            'city' => $data['city'] ?? null,
            'national_id' => $data['national_id'] ?? null,
            'date_of_birth' => $data['date_of_birth'] ?? null,
            'id_document_path' => $idDocumentPath,
            'certification_document_path' => $certificationDocumentPath,
            'volunteer_languages' => $data['volunteer_languages'] ?? null,
            'volunteer_availability' => $data['volunteer_availability'] ?? null,
            'volunteer_motivation' => $data['volunteer_motivation'] ?? null,
            'disability_type' => $data['disability_type'] ?? null,
            'mobility_aids' => $data['mobility_aids'] ?? null,
            'assistance_needs' => $data['assistance_needs'] ?? null,
            'emergency_contact_name' => $data['emergency_contact_name'] ?? null,
            'emergency_contact_phone' => $data['emergency_contact_phone'] ?? null,
            'role' => $role,
            'role_locked' => false,
            'role_verified_at' => $role === 'volunteer' ? null : now(),
            'is_active' => true,
        ]);

        return $this->createAndSendOtp($user, $role);
    }

    // ─── OTP: Verify Email ────────────────────────────────────

    public function verifyEmail(Request $request): JsonResponse
    {
        $request->validate([
            'challenge_id' => ['required', 'string'],
            'code' => ['nullable', 'string'],
            'otp' => ['nullable', 'string'],
            'device_name' => ['nullable', 'string', 'max:255'],
        ]);

        $challengeId = $request->input('challenge_id');
        $code = $request->input('code', $request->input('otp', ''));

        $otp = EmailVerificationOtp::query()
            ->where('challenge_id', $challengeId)
            ->first();

        if (! $otp) {
            return $this->errorResponse('Verification challenge not found.', [], 404);
        }

        if ($otp->isVerified()) {
            return $this->errorResponse('This code has already been used.', [], 422);
        }

        if ($otp->isExpired()) {
            return $this->errorResponse('This verification code has expired. Please request a new one.', [], 422);
        }

        if ($otp->tooManyAttempts(self::OTP_MAX_ATTEMPTS)) {
            return $this->errorResponse('Too many failed attempts. Please request a new code.', [], 429);
        }

        if ($otp->code !== $code) {
            $otp->incrementAttempts();
            $remaining = self::OTP_MAX_ATTEMPTS - $otp->attempts;

            return $this->errorResponse(
                "Invalid verification code. {$remaining} attempt(s) remaining.",
                [],
                422,
            );
        }

        // Mark OTP as verified
        $otp->update(['verified_at' => now()]);

        // Mark user email as verified
        $user = $otp->user;
        $user->email_verified_at = now();
        $user->save();

        // Issue auth token
        $tokenName = $request->input('device_name', 'mobile');
        $token = $user->createToken($tokenName)->plainTextToken;

        return $this->successResponse([
            'token' => $token,
            'user' => new UserResource($user),
        ]);
    }

    // ─── OTP: Resend Code ─────────────────────────────────────

    public function resendVerificationEmail(Request $request): JsonResponse
    {
        $request->validate([
            'challenge_id' => ['required', 'string'],
        ]);

        $oldOtp = EmailVerificationOtp::query()
            ->where('challenge_id', $request->input('challenge_id'))
            ->first();

        if (! $oldOtp) {
            return $this->errorResponse('Verification challenge not found.', [], 404);
        }

        if ($oldOtp->isVerified()) {
            return $this->errorResponse('Email already verified.', [], 422);
        }

        if (! $oldOtp->canResend()) {
            $seconds = $oldOtp->resend_available_at->diffInSeconds(now());
            return $this->errorResponse("Please wait {$seconds} seconds before requesting a new code.", [], 429);
        }

        $user = $oldOtp->user;

        // Invalidate old OTP
        $oldOtp->delete();

        return $this->createAndSendOtp($user, $oldOtp->role, 'A new verification code has been sent to your email.');
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $data = $request->validated();

        $user = User::where('email', $data['email'])->first();

        if (!$user || !Hash::check($data['password'], $user->password)) {
            return $this->errorResponse('Invalid credentials.', [], 401);
        }

        if (!$user->is_active) {
            return $this->errorResponse('Account is inactive.', [], 403);
        }

        $tokenName = $this->tokenName($request);
        $token = $user->createToken($tokenName)->plainTextToken;

        return $this->successResponse([
            'token' => $token,
            'user' => new UserResource($user),
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        return $this->successResponse(new UserResource($request->user()));
    }

    public function logout(Request $request): JsonResponse
    {
        $token = $request->user()?->currentAccessToken();

        if ($token) {
            $token->delete();
        }

        return $this->successResponse(null);
    }

    public function changePassword(ChangePasswordRequest $request): JsonResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        if (!Hash::check($validated['current_password'], (string) $user->password)) {
            return $this->errorResponse('Current password is incorrect.', [], 422);
        }

        $user->password = $validated['new_password'];
        $user->password_changed_at = now();
        $user->save();

        return $this->successResponse([
            'changed' => true,
        ]);
    }

    public function sessions(Request $request): JsonResponse
    {
        $currentToken = $request->user()?->currentAccessToken();

        $tokens = PersonalAccessToken::query()
            ->where('tokenable_type', User::class)
            ->where('tokenable_id', $request->user()->id)
            ->latest('id')
            ->get()
            ->map(function (PersonalAccessToken $token) use ($currentToken): array {
                return [
                    'id' => $token->id,
                    'name' => $token->name,
                    'abilities' => $token->abilities ?? [],
                    'last_used_at' => optional($token->last_used_at)->toIso8601String(),
                    'created_at' => optional($token->created_at)->toIso8601String(),
                    'is_current' => $currentToken ? ((int) $token->id === (int) $currentToken->id) : false,
                ];
            })
            ->values();

        return $this->successResponse($tokens);
    }

    public function destroySession(Request $request, int $id): JsonResponse
    {
        $token = PersonalAccessToken::query()
            ->where('tokenable_type', User::class)
            ->where('tokenable_id', $request->user()->id)
            ->find($id);

        if (!$token) {
            return $this->errorResponse('Session not found.', [], 404);
        }

        $token->delete();

        return $this->successResponse([
            'deleted' => true,
        ]);
    }

    public function destroyOtherSessions(Request $request): JsonResponse
    {
        $currentTokenId = $request->user()?->currentAccessToken()?->id;

        $query = PersonalAccessToken::query()
            ->where('tokenable_type', User::class)
            ->where('tokenable_id', $request->user()->id);

        if ($currentTokenId) {
            $query->where('id', '!=', $currentTokenId);
        }

        $deleted = $query->delete();

        return $this->successResponse([
            'deleted_count' => $deleted,
        ]);
    }

    private function tokenName(Request $request): string
    {
        $userAgent = (string) $request->userAgent();

        if (trim($userAgent) === '') {
            return 'mobile';
        }

        return mb_substr($userAgent, 0, 120);
    }

    // ─── OTP: Create & Send ─────────────────────────────────

    private function createAndSendOtp(User $user, string $role, ?string $message = null): JsonResponse
    {
        // Clean up any previous OTPs for this user
        EmailVerificationOtp::query()->where('user_id', $user->id)->delete();

        $code = $this->generateOtpCode(self::OTP_LENGTH);
        $challengeId = (string) Str::uuid();
        $expiresAt = now()->addMinutes(self::OTP_EXPIRES_MINUTES);
        $resendAvailableAt = now()->addSeconds(self::OTP_RESEND_COOLDOWN_SECONDS);

        $otp = EmailVerificationOtp::create([
            'challenge_id' => $challengeId,
            'user_id' => $user->id,
            'email' => $user->email,
            'code' => $code,
            'role' => $role,
            'attempts' => 0,
            'expires_at' => $expiresAt,
            'resend_available_at' => $resendAvailableAt,
        ]);

        // Send OTP email
        try {
            Mail::to($user->email)->send(new OtpVerificationMail(
                otpCode: $code,
                userName: $user->full_name ?? $user->name ?? 'User',
                expiresInMinutes: self::OTP_EXPIRES_MINUTES,
            ));
        } catch (\Throwable $e) {
            Log::error('Failed to send OTP verification email', [
                'user_id' => $user->id,
                'email' => $user->email,
                'error' => $e->getMessage(),
            ]);
        }

        $challengeMessage = $message ?? 'We sent a verification code to your email.';

        return $this->successResponse([
            'verification_required' => true,
            'challenge' => [
                'challenge_id' => $challengeId,
                'email' => $user->email,
                'role' => $role,
                'expires_at_epoch_seconds' => $expiresAt->timestamp,
                'resend_available_at_epoch_seconds' => $resendAvailableAt->timestamp,
                'code_length' => self::OTP_LENGTH,
                'message' => $challengeMessage,
            ],
        ], $challengeMessage, 201);
    }

    private function generateOtpCode(int $length): string
    {
        $min = (int) (10 ** ($length - 1));
        $max = (int) (10 ** $length - 1);

        return (string) random_int($min, $max);
    }

    private function storeUploadedFile(UploadedFile $file, string $directory): string
    {
        $extension = strtolower((string) $file->getClientOriginalExtension());
        $filename = (string) Str::uuid();

        if ($extension !== '') {
            $filename .= '.'.$extension;
        }

        $targetDirectory = storage_path('app/public/'.trim($directory, '/'));

        if (!is_dir($targetDirectory)) {
            mkdir($targetDirectory, 0755, true);
        }

        $file->move($targetDirectory, $filename);

        return trim($directory, '/').'/'.$filename;
    }
}
