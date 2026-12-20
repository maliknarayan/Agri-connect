<?php

namespace App\Services;

use App\Enums\ListingStatus;
use App\Enums\OrderStatus;
use App\Enums\VerificationStatus;
use App\Models\EquipmentListing;
use App\Models\FarmerProfile;
use App\Models\Order;
use App\Models\ProduceListing;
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
                'pending_produce_listings' => ProduceListing::query()->where('status', ListingStatus::Pending->value)->count(),
                'approved_produce_listings' => ProduceListing::query()->where('status', ListingStatus::Approved->value)->count(),
                'rejected_produce_listings' => ProduceListing::query()->where('status', ListingStatus::Rejected->value)->count(),
                'total_produce_listings' => ProduceListing::query()->count(),
                'pending_equipment_listings' => EquipmentListing::query()->where('status', ListingStatus::Pending->value)->count(),
                'approved_equipment_listings' => EquipmentListing::query()->where('status', ListingStatus::Approved->value)->count(),
                'rejected_equipment_listings' => EquipmentListing::query()->where('status', ListingStatus::Rejected->value)->count(),
                'total_equipment_listings' => EquipmentListing::query()->count(),
                'total_orders' => Order::query()->count(),
                'pending_orders' => Order::query()->where('status', OrderStatus::Pending->value)->count(),
                'confirmed_orders' => Order::query()->where('status', OrderStatus::Confirmed->value)->count(),
                'delivered_orders' => Order::query()->where('status', OrderStatus::Delivered->value)->count(),
                'rejected_orders' => Order::query()->where('status', OrderStatus::Rejected->value)->count(),
                'cancelled_orders' => Order::query()->where('status', OrderStatus::Cancelled->value)->count(),
                'total_order_value' => (float) Order::query()
                    ->whereNotIn('status', [OrderStatus::Rejected->value, OrderStatus::Cancelled->value])
                    ->sum('total_amount'),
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

    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, Order>
     */
    public function orders(array $filters): LengthAwarePaginator
    {
        $status = (string) ($filters['status'] ?? '');
        $search = trim((string) ($filters['search'] ?? ''));

        return Order::query()
            ->with([
                'buyer',
                'farmerProfile.user',
                'farmerProfile.state',
                'farmerProfile.district',
                'farmerProfile.taluka',
                'farmerProfile.village',
                'state',
                'district',
                'taluka',
                'village',
                'items',
            ])
            ->when(
                in_array($status, array_column(OrderStatus::cases(), 'value'), true),
                fn (Builder $query) => $query->where('status', $status)
            )
            ->when($search !== '', fn (Builder $query) => $query->where(function (Builder $inner) use ($search) {
                $inner->where('order_number', 'like', "%{$search}%")
                    ->orWhere('recipient_name', 'like', "%{$search}%")
                    ->orWhere('contact_number', 'like', "%{$search}%")
                    ->orWhereHas('buyer', fn (Builder $buyer) => $buyer
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%"))
                    ->orWhereHas('farmerProfile.user', fn (Builder $farmer) => $farmer
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%"));
            }))
            ->orderByDesc('placed_at')
            ->orderByDesc('id')
            ->paginate(min(max((int) ($filters['per_page'] ?? 12), 5), 50))
            ->withQueryString();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, ProduceListing>
     */
    public function produceListings(array $filters): LengthAwarePaginator
    {
        $status = (string) ($filters['status'] ?? ListingStatus::Pending->value);
        $search = trim((string) ($filters['search'] ?? ''));
        $categoryId = (int) ($filters['category_id'] ?? 0);

        return ProduceListing::query()
            ->with([
                'category',
                'images',
                'farm.state',
                'farm.district',
                'farm.taluka',
                'farm.village',
                'farmerProfile.user',
                'farmerProfile.state',
                'farmerProfile.district',
                'farmerProfile.taluka',
                'farmerProfile.village',
            ])
            ->when(
                in_array($status, array_column(ListingStatus::cases(), 'value'), true),
                fn (Builder $query) => $query->where('status', $status)
            )
            ->when(
                $categoryId > 0,
                fn (Builder $query) => $query->where('product_category_id', $categoryId)
            )
            ->when($search !== '', fn (Builder $query) => $query->where(function (Builder $inner) use ($search) {
                $inner->where('title', 'like', "%{$search}%")
                    ->orWhereHas('category', fn (Builder $category) => $category
                        ->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('farm', fn (Builder $farm) => $farm
                        ->where('farm_name', 'like', "%{$search}%"))
                    ->orWhereHas('farmerProfile.user', fn (Builder $user) => $user
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%"));
            }))
            ->latest()
            ->orderByDesc('id')
            ->paginate(min(max((int) ($filters['per_page'] ?? 12), 5), 50))
            ->withQueryString();
    }

    public function approveProduceListing(User $admin, ProduceListing $listing): ProduceListing
    {
        if ($listing->status === ListingStatus::Approved) {
            throw ValidationException::withMessages([
                'status' => ['This produce listing is already approved.'],
            ]);
        }

        DB::transaction(function () use ($admin, $listing) {
            $listing->update([
                'status' => ListingStatus::Approved,
                'rejection_reason' => null,
                'approved_at' => now(),
                'rejected_at' => null,
                'reviewed_by' => $admin->id,
            ]);

            $farmerName = $listing->farmerProfile()->with('user')->first()?->user?->name ?? 'a farmer';

            $this->activityLog->log(
                $admin,
                'admin.produce_approved',
                "Approved produce listing \"{$listing->title}\" from {$farmerName}.",
                $listing
            );
        });

        return $listing->fresh();
    }

    public function rejectProduceListing(User $admin, ProduceListing $listing, string $reason): ProduceListing
    {
        if ($listing->status === ListingStatus::Rejected) {
            throw ValidationException::withMessages([
                'status' => ['This produce listing is already rejected.'],
            ]);
        }

        DB::transaction(function () use ($admin, $listing, $reason) {
            $listing->update([
                'status' => ListingStatus::Rejected,
                'rejection_reason' => $reason,
                'approved_at' => null,
                'rejected_at' => now(),
                'reviewed_by' => $admin->id,
            ]);

            $farmerName = $listing->farmerProfile()->with('user')->first()?->user?->name ?? 'a farmer';

            $this->activityLog->log(
                $admin,
                'admin.produce_rejected',
                "Rejected produce listing \"{$listing->title}\" from {$farmerName}.",
                $listing,
                ['reason' => $reason]
            );
        });

        return $listing->fresh();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, EquipmentListing>
     */
    public function equipmentListings(array $filters): LengthAwarePaginator
    {
        $status = (string) ($filters['status'] ?? ListingStatus::Pending->value);
        $search = trim((string) ($filters['search'] ?? ''));
        $categoryId = (int) ($filters['category_id'] ?? 0);

        return EquipmentListing::query()
            ->with([
                'category',
                'images',
                'state',
                'district',
                'taluka',
                'village',
                'equipmentOwnerProfile.user',
                'equipmentOwnerProfile.state',
                'equipmentOwnerProfile.district',
                'equipmentOwnerProfile.taluka',
                'equipmentOwnerProfile.village',
            ])
            ->when(
                in_array($status, array_column(ListingStatus::cases(), 'value'), true),
                fn (Builder $query) => $query->where('status', $status)
            )
            ->when(
                $categoryId > 0,
                fn (Builder $query) => $query->where('equipment_category_id', $categoryId)
            )
            ->when($search !== '', fn (Builder $query) => $query->where(function (Builder $inner) use ($search) {
                $inner->where('title', 'like', "%{$search}%")
                    ->orWhere('brand', 'like', "%{$search}%")
                    ->orWhere('model', 'like', "%{$search}%")
                    ->orWhereHas('category', fn (Builder $category) => $category
                        ->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('equipmentOwnerProfile', fn (Builder $owner) => $owner
                        ->where('business_name', 'like', "%{$search}%")
                        ->orWhereHas('user', fn (Builder $user) => $user
                            ->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%")));
            }))
            ->latest()
            ->orderByDesc('id')
            ->paginate(min(max((int) ($filters['per_page'] ?? 12), 5), 50))
            ->withQueryString();
    }

    public function approveEquipmentListing(User $admin, EquipmentListing $listing): EquipmentListing
    {
        if ($listing->status === ListingStatus::Approved) {
            throw ValidationException::withMessages([
                'status' => ['This equipment listing is already approved.'],
            ]);
        }

        DB::transaction(function () use ($admin, $listing) {
            $listing->update([
                'status' => ListingStatus::Approved,
                'rejection_reason' => null,
                'approved_at' => now(),
                'rejected_at' => null,
                'reviewed_by' => $admin->id,
            ]);

            $ownerName = $listing->equipmentOwnerProfile()->with('user')->first()?->user?->name ?? 'an equipment owner';

            $this->activityLog->log(
                $admin,
                'admin.equipment_approved',
                "Approved equipment listing \"{$listing->title}\" from {$ownerName}.",
                $listing
            );
        });

        return $listing->fresh();
    }

    public function rejectEquipmentListing(User $admin, EquipmentListing $listing, string $reason): EquipmentListing
    {
        if ($listing->status === ListingStatus::Rejected) {
            throw ValidationException::withMessages([
                'status' => ['This equipment listing is already rejected.'],
            ]);
        }

        DB::transaction(function () use ($admin, $listing, $reason) {
            $listing->update([
                'status' => ListingStatus::Rejected,
                'rejection_reason' => $reason,
                'approved_at' => null,
                'rejected_at' => now(),
                'reviewed_by' => $admin->id,
            ]);

            $ownerName = $listing->equipmentOwnerProfile()->with('user')->first()?->user?->name ?? 'an equipment owner';

            $this->activityLog->log(
                $admin,
                'admin.equipment_rejected',
                "Rejected equipment listing \"{$listing->title}\" from {$ownerName}.",
                $listing,
                ['reason' => $reason]
            );
        });

        return $listing->fresh();
    }
}
