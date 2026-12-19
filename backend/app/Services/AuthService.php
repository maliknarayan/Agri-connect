<?php

namespace App\Services;

use App\Enums\VerificationStatus;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Throwable;

class AuthService
{
    public function __construct(private readonly ActivityLogService $activityLog)
    {
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{user: User, token: string}
     */
    public function register(array $data): array
    {
        return DB::transaction(function () use ($data) {
            $roleName = $data['role'];
            $role = Role::query()->where('name', $roleName)->firstOrFail();

            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'mobile_number' => $data['mobile_number'],
                'password' => $data['password'],
                'is_active' => true,
            ]);

            $user->roles()->attach($role);

            if ($roleName === 'farmer') {
                $profile = $user->farmerProfile()->create([
                    'state_id' => $data['state_id'],
                    'district_id' => $data['district_id'],
                    'taluka_id' => $data['taluka_id'],
                    'village_id' => $data['village_id'],
                    'address' => $data['address'] ?? null,
                    'farming_type' => $data['farming_type'],
                    'primary_crops' => array_values($data['primary_crops']),
                    'verification_status' => VerificationStatus::Pending,
                ]);

                // The first farm is created together with the profile so a new
                // farmer never lands on an empty account.
                $profile->farms()->create([
                    'farm_name' => $data['farm_name'],
                    'total_land_area' => $data['total_land_area'],
                    'land_unit' => $data['land_unit'],
                    'irrigation_type' => $data['irrigation_type'] ?? null,
                    'state_id' => $data['state_id'],
                    'district_id' => $data['district_id'],
                    'taluka_id' => $data['taluka_id'],
                    'village_id' => $data['village_id'],
                    'address' => $data['farm_address'] ?? ($data['address'] ?? null),
                    'is_primary' => true,
                ]);

                $action = 'farmer.registered';
                $description = "Farmer {$user->name} registered and is awaiting verification.";
            } elseif ($roleName === 'equipment_owner') {
                $user->equipmentOwnerProfile()->create([
                    'business_name' => $data['business_name'],
                    'description' => $data['business_description'] ?? null,
                    'contact_number' => $data['contact_number'],
                    'state_id' => $data['state_id'],
                    'district_id' => $data['district_id'],
                    'taluka_id' => $data['taluka_id'],
                    'village_id' => $data['village_id'],
                ]);

                $action = 'equipment_owner.registered';
                $description = "Equipment owner {$user->name} ({$data['business_name']}) registered.";
            } else {
                $user->buyerProfile()->create([
                    'state_id' => $data['state_id'],
                    'district_id' => $data['district_id'],
                    'taluka_id' => $data['taluka_id'],
                    'village_id' => $data['village_id'],
                    'address' => $data['address'] ?? null,
                    'buyer_type' => $data['buyer_type'],
                ]);

                $action = 'buyer.registered';
                $description = "Buyer {$user->name} registered.";
            }

            $this->activityLog->log($user, $action, $description, $user);

            $token = $user->createToken('agri-connect-web')->plainTextToken;

            return [
                'user' => $this->loadProfile($user->fresh()),
                'token' => $token,
            ];
        });
    }

    /**
     * @param  array{login: string, password: string}  $credentials
     * @return array{user: User, token: string}
     */
    public function login(array $credentials): array
    {
        $login = $credentials['login'];
        $mobile = preg_replace('/\D+/', '', $login);

        if (is_string($mobile) && strlen($mobile) === 12 && str_starts_with($mobile, '91')) {
            $mobile = substr($mobile, 2);
        }

        $user = User::query()
            ->where('email', $login)
            ->when(is_string($mobile) && $mobile !== '', fn ($query) => $query->orWhere('mobile_number', $mobile))
            ->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            throw ValidationException::withMessages([
                'login' => ['The provided email/mobile number or password is incorrect.'],
            ]);
        }

        if (! $user->is_active) {
            throw new AccessDeniedHttpException(
                'Your account has been deactivated. Please contact the AgriConnect administrator.'
            );
        }

        $token = $user->createToken('agri-connect-web')->plainTextToken;
        $user = $this->loadProfile($user);

        if ($user->hasRole('super_admin')) {
            $this->activityLog->log($user, 'admin.login', "{$user->name} signed in to the admin dashboard.", $user);
        }

        return ['user' => $user, 'token' => $token];
    }

    public function logout(User $user): void
    {
        $token = $user->currentAccessToken();

        if ($token && method_exists($token, 'delete')) {
            $token->delete();
        }
    }

    public function sendResetLink(string $email): void
    {
        $user = User::query()->where('email', $email)->where('is_active', true)->first();

        if (! $user) {
            return;
        }

        try {
            Password::sendResetLink(['email' => $user->email]);
        } catch (Throwable $exception) {
            // Keep the API response generic so account existence is not leaked.
            Log::error('Unable to send password reset email.', [
                'user_id' => $user->id,
                'error' => $exception->getMessage(),
            ]);
        }
    }

    /**
     * @param  array{token: string, email: string, password: string}  $data
     */
    public function resetPassword(array $data): void
    {
        $status = Password::reset($data, function (User $user, string $password): void {
            $user->forceFill(['password' => $password])->save();
            $user->tokens()->delete();

            $this->activityLog->log(
                $user,
                'auth.password_reset',
                "{$user->name} reset their password.",
                $user
            );
        });

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages([
                'email' => ['This password reset link is invalid or has expired. Please request a new one.'],
            ]);
        }
    }

    /**
     * Eager-load everything the frontend needs for the authenticated user.
     */
    public function loadProfile(User $user): User
    {
        return $user->load([
            'roles.permissions',
            'farmerProfile.state',
            'farmerProfile.district',
            'farmerProfile.taluka',
            'farmerProfile.village',
            'farmerProfile.farms' => fn ($query) => $query->orderByDesc('is_primary')->orderBy('id'),
            'farmerProfile.farms.images',
            'farmerProfile.farms.state',
            'farmerProfile.farms.district',
            'farmerProfile.farms.taluka',
            'farmerProfile.farms.village',
            'buyerProfile.state',
            'buyerProfile.district',
            'buyerProfile.taluka',
            'buyerProfile.village',
            'equipmentOwnerProfile.state',
            'equipmentOwnerProfile.district',
            'equipmentOwnerProfile.taluka',
            'equipmentOwnerProfile.village',
        ]);
    }
}
