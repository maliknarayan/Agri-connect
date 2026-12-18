<?php

namespace App\Services;

use App\Enums\VerificationStatus;
use App\Models\FarmerProfile;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdminService
{
    public function __construct(private readonly ActivityLogService $activityLog)
    {
    }

    /**
     * @return array<string, mixed>
     */
    public function dashboard(): array
    {
        $monthly = [];
        for ($i = 5; $i >= 0; $i--) {
            $start = now()->subMonths($i)->startOfMonth();
            $end = (clone $start)->endOfMonth();

            $monthly[] = [
                'label' => $start->format('M Y'),
                'count' => User::query()->whereBetween('created_at', [$start, $end])->count(),
            ];
        }

        $recentRegistrations = User::query()
            ->with(['roles.permissions', 'farmerProfile.state', 'farmerProfile.district'])
            ->latest()
            ->limit(6)
            ->get();

        return [
            'stats' => [
                'total_users' => User::query()->count(),
                'total_farmers' => User::query()->whereHas('roles', fn ($q) => $q->where('name', 'farmer'))->count(),
                'total_buyers' => User::query()->whereHas('roles', fn ($q) => $q->where('name', 'buyer'))->count(),
                'total_equipment_owners' => User::query()->whereHas('roles', fn ($q) => $q->where('name', 'equipment_owner'))->count(),
                'pending_farmers' => FarmerProfile::query()->where('verification_status', VerificationStatus::Pending->value)->count(),
                'approved_farmers' => FarmerProfile::query()->where('verification_status', VerificationStatus::Approved->value)->count(),
                'rejected_farmers' => FarmerProfile::query()->where('verification_status', VerificationStatus::Rejected->value)->count(),
                'active_users' => User::query()->where('is_active', true)->count(),
                'inactive_users' => User::query()->where('is_active', false)->count(),
                'total_farms' => DB::table('farms')->count(),
            ],
            'monthly_registrations' => $monthly,
            'recent_registrations' => $recentRegistrations,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, User>
     */
    public function users(array $filters): LengthAwarePaginator
    {
        $search = trim((string) ($filters['search'] ?? ''));
        $role = (string) ($filters['role'] ?? '');
        $status = (string) ($filters['status'] ?? '');

        return User::query()
            ->with([
                'roles.permissions',
                'farmerProfile.state',
                'farmerProfile.district',
                'farmerProfile.taluka',
                'farmerProfile.village',
                'farmerProfile.farms.images',
                'farmerProfile.farms.state',
                'farmerProfile.farms.district',
                'farmerProfile.farms.taluka',
                'farmerProfile.farms.village',
                'buyerProfile.state',
                'buyerProfile.district',
                'buyerProfile.taluka',
                'buyerProfile.village',
            ])
            ->when($search !== '', function (Builder $query) use ($search) {
                $query->where(function (Builder $inner) use ($search) {
                    $inner->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('mobile_number', 'like', "%{$search}%");
                });
            })
            ->when($role !== '', fn (Builder $query) => $query->whereHas(
                'roles',
                fn (Builder $roleQuery) => $roleQuery->where('name', $role)
            ))
            ->when($status === 'active', fn (Builder $query) => $query->where('is_active', true))
            ->when($status === 'inactive', fn (Builder $query) => $query->where('is_active', false))
            ->latest()
            ->paginate(min(max((int) ($filters['per_page'] ?? 15), 5), 50))
            ->withQueryString();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, FarmerProfile>
     */
    public function farmers(array $filters): LengthAwarePaginator
    {
        $status = (string) ($filters['status'] ?? VerificationStatus::Pending->value);
        $search = trim((string) ($filters['search'] ?? ''));

        return FarmerProfile::query()
            ->with([
                'user',
                'state',
                'district',
                'taluka',
                'village',
                'verifier',
                'farms.images',
                'farms.state',
                'farms.district',
                'farms.taluka',
                'farms.village',
            ])
            ->when(
                in_array($status, array_column(VerificationStatus::cases(), 'value'), true),
                fn (Builder $query) => $query->where('verification_status', $status)
            )
            ->when($search !== '', fn (Builder $query) => $query->where(function (Builder $inner) use ($search) {
                $inner->whereHas('user', fn (Builder $userQuery) => $userQuery
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('mobile_number', 'like', "%{$search}%"))
                    ->orWhereHas('farms', fn (Builder $farmQuery) => $farmQuery
                        ->where('farm_name', 'like', "%{$search}%"));
            }))
            ->latest()
            ->paginate(min(max((int) ($filters['per_page'] ?? 12), 5), 50))
            ->withQueryString();
    }

    public function setUserStatus(User $admin, User $target, bool $isActive): User
    {
        if ($admin->id === $target->id && ! $isActive) {
            throw ValidationException::withMessages([
                'is_active' => ['You cannot deactivate your own account.'],
            ]);
        }

        DB::transaction(function () use ($admin, $target, $isActive) {
            $target->forceFill([
                'is_active' => $isActive,
                'deactivated_at' => $isActive ? null : now(),
            ])->save();

            if (! $isActive) {
                $target->tokens()->delete();
            }

            $this->activityLog->log(
                $admin,
                $isActive ? 'admin.user_activated' : 'admin.user_deactivated',
                $isActive
                    ? "Activated account for {$target->name}."
                    : "Deactivated account for {$target->name}.",
                $target,
                ['is_active' => $isActive]
            );
        });

        return $target->fresh()->load(['roles.permissions']);
    }

    public function approveFarmer(User $admin, FarmerProfile $profile): FarmerProfile
    {
        if ($profile->verification_status === VerificationStatus::Approved) {
            throw ValidationException::withMessages([
                'verification_status' => ['This farmer registration is already approved.'],
            ]);
        }

        DB::transaction(function () use ($admin, $profile) {
            $profile->update([
                'verification_status' => VerificationStatus::Approved,
                'rejection_reason' => null,
                'verified_at' => now(),
                'verified_by' => $admin->id,
            ]);

            $this->activityLog->log(
                $admin,
                'admin.farmer_approved',
                "Approved farmer registration for {$profile->user->name}.",
                $profile
            );
        });

        return $profile->fresh();
    }

    public function rejectFarmer(User $admin, FarmerProfile $profile, string $reason): FarmerProfile
    {
        if ($profile->verification_status !== VerificationStatus::Pending) {
            throw ValidationException::withMessages([
                'verification_status' => ['Only pending farmer registrations can be rejected.'],
            ]);
        }

        DB::transaction(function () use ($admin, $profile, $reason) {
            $profile->update([
                'verification_status' => VerificationStatus::Rejected,
                'rejection_reason' => $reason,
                'verified_at' => null,
                'verified_by' => $admin->id,
            ]);

            $this->activityLog->log(
                $admin,
                'admin.farmer_rejected',
                "Rejected farmer registration for {$profile->user->name}.",
                $profile,
                ['reason' => $reason]
            );
        });

        return $profile->fresh();
    }
}
