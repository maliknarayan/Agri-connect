<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ProfileService
{
    public function __construct(private readonly AuthService $auth)
    {
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateAccount(User $user, array $data, ?UploadedFile $avatar = null): User
    {
        $oldAvatar = $user->avatar_path;
        $newAvatar = null;

        if ($avatar) {
            $newAvatar = $avatar->store('avatars', 'public');
            $user->avatar_path = $newAvatar;
        } elseif ((bool) ($data['remove_avatar'] ?? false)) {
            $user->avatar_path = null;
        }

        $user->name = $data['name'];
        $user->mobile_number = $data['mobile_number'];
        $user->save();

        if ($oldAvatar && $oldAvatar !== $newAvatar) {
            Storage::disk('public')->delete($oldAvatar);
        }

        return $this->auth->loadProfile($user->fresh());
    }

    public function updatePassword(User $user, string $currentPassword, string $newPassword): void
    {
        if (! Hash::check($currentPassword, $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => ['The current password is incorrect.'],
            ]);
        }

        DB::transaction(function () use ($user, $newPassword) {
            $user->forceFill(['password' => $newPassword])->save();

            $currentTokenId = $user->currentAccessToken()?->getKey();
            $user->tokens()
                ->when($currentTokenId, fn ($query) => $query->where('id', '!=', $currentTokenId))
                ->delete();
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateFarmerProfile(User $user, array $data): User
    {
        $profile = $user->farmerProfile;

        if (! $profile) {
            abort(404, 'Farmer profile not found.');
        }

        $profile->update([
            'state_id' => $data['state_id'],
            'district_id' => $data['district_id'],
            'taluka_id' => $data['taluka_id'],
            'village_id' => $data['village_id'],
            'address' => $data['address'] ?? null,
            'farming_type' => $data['farming_type'],
            'primary_crops' => array_values($data['primary_crops']),
        ]);

        return $this->auth->loadProfile($user->fresh());
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateBuyerProfile(User $user, array $data): User
    {
        $profile = $user->buyerProfile;

        if (! $profile) {
            abort(404, 'Buyer profile not found.');
        }

        $profile->update([
            'state_id' => $data['state_id'],
            'district_id' => $data['district_id'],
            'taluka_id' => $data['taluka_id'],
            'village_id' => $data['village_id'],
            'address' => $data['address'] ?? null,
            'buyer_type' => $data['buyer_type'],
        ]);

        return $this->auth->loadProfile($user->fresh());
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateEquipmentOwnerProfile(User $user, array $data): User
    {
        $profile = $user->equipmentOwnerProfile;

        if (! $profile) {
            abort(404, 'Equipment owner profile not found.');
        }

        $profile->update([
            'business_name' => $data['business_name'],
            'description' => $data['description'] ?? null,
            'contact_number' => $data['contact_number'],
            'state_id' => $data['state_id'],
            'district_id' => $data['district_id'],
            'taluka_id' => $data['taluka_id'],
            'village_id' => $data['village_id'],
        ]);

        return $this->auth->loadProfile($user->fresh());
    }
}
