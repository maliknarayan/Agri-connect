<?php

namespace App\Services;

use App\Enums\ListingStatus;
use App\Models\EquipmentListing;
use App\Models\EquipmentOwnerProfile;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class EquipmentListingService
{
    public const MAX_IMAGES = 5;

    public function __construct(private readonly ActivityLogService $activityLog)
    {
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(EquipmentOwnerProfile $profile, array $data): EquipmentListing
    {
        return DB::transaction(function () use ($profile, $data) {
            $listing = $profile->listings()->create([
                'equipment_category_id' => $data['equipment_category_id'],
                'title' => $data['title'],
                'description' => $data['description'],
                'brand' => $data['brand'] ?? null,
                'model' => $data['model'] ?? null,
                'price_per_day' => $data['price_per_day'],
                'state_id' => $data['state_id'],
                'district_id' => $data['district_id'],
                'taluka_id' => $data['taluka_id'],
                'village_id' => $data['village_id'],
                'is_available' => array_key_exists('is_available', $data) && $data['is_available'] !== null
                    ? (bool) $data['is_available']
                    : true,
                'status' => ListingStatus::Pending,
            ]);

            $this->storeImages($listing, $data['images'] ?? []);
            $this->activityLog->log(
                $profile->user,
                'equipment.created',
                "Equipment listing \"{$listing->title}\" was submitted for review.",
                $listing
            );

            return $this->loadListing($listing);
        });
    }

    /**
     * Approved listings stay live when edited; rejected listings are resubmitted for review.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(EquipmentListing $listing, array $data): EquipmentListing
    {
        return DB::transaction(function () use ($listing, $data) {
            $profile = $listing->equipmentOwnerProfile;
            $removeIds = array_map('intval', $data['remove_image_ids'] ?? []);
            $imagesToRemove = $removeIds === []
                ? collect()
                : $listing->images()->whereIn('id', $removeIds)->get();

            $remainingCount = $listing->images()->count() - $imagesToRemove->count();
            $newImages = $data['images'] ?? [];

            if ($remainingCount + count($newImages) > self::MAX_IMAGES) {
                throw ValidationException::withMessages([
                    'images' => ['An equipment listing can have at most '.self::MAX_IMAGES.' photographs.'],
                ]);
            }

            $wasRejected = $listing->status === ListingStatus::Rejected;

            $attributes = [
                'equipment_category_id' => $data['equipment_category_id'],
                'title' => $data['title'],
                'description' => $data['description'],
                'brand' => $data['brand'] ?? null,
                'model' => $data['model'] ?? null,
                'price_per_day' => $data['price_per_day'],
                'state_id' => $data['state_id'],
                'district_id' => $data['district_id'],
                'taluka_id' => $data['taluka_id'],
                'village_id' => $data['village_id'],
            ];

            if (array_key_exists('is_available', $data) && $data['is_available'] !== null) {
                $attributes['is_available'] = (bool) $data['is_available'];
            }

            if ($wasRejected) {
                $attributes['status'] = ListingStatus::Pending;
                $attributes['rejection_reason'] = null;
                $attributes['approved_at'] = null;
                $attributes['rejected_at'] = null;
                $attributes['reviewed_by'] = null;
            }

            $listing->update($attributes);

            foreach ($imagesToRemove as $image) {
                Storage::disk('public')->delete($image->path);
                $image->delete();
            }

            $this->storeImages($listing, $newImages);
            $this->activityLog->log(
                $profile->user,
                $wasRejected ? 'equipment.resubmitted' : 'equipment.updated',
                $wasRejected
                    ? "Equipment listing \"{$listing->title}\" was updated and resubmitted for review."
                    : "Equipment listing \"{$listing->title}\" was updated.",
                $listing
            );

            return $this->loadListing($listing->refresh());
        });
    }

    public function delete(EquipmentListing $listing): void
    {
        DB::transaction(function () use ($listing) {
            $profile = $listing->equipmentOwnerProfile;
            $paths = $listing->images()->pluck('path')->all();
            $title = $listing->title;
            $listingId = $listing->id;

            $listing->delete();
            Storage::disk('public')->delete($paths);

            $this->activityLog->log(
                $profile->user,
                'equipment.deleted',
                "Equipment listing \"{$title}\" was removed.",
                $profile,
                ['equipment_listing_id' => $listingId]
            );
        });
    }

    public function loadListing(EquipmentListing $listing): EquipmentListing
    {
        return $listing->load($this->relations());
    }

    /**
     * @return array<int, string>
     */
    public function relations(): array
    {
        return [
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
        ];
    }

    /**
     * @param  array<int, UploadedFile>  $images
     */
    private function storeImages(EquipmentListing $listing, array $images): void
    {
        if ($images === []) {
            return;
        }

        $nextOrder = $listing->images()->exists()
            ? ((int) $listing->images()->max('sort_order')) + 1
            : 0;

        foreach ($images as $index => $image) {
            $path = $image->store("equipment/{$listing->id}", 'public');

            $listing->images()->create([
                'path' => $path,
                'original_name' => mb_substr($image->getClientOriginalName(), 0, 250),
                'sort_order' => $nextOrder + $index,
            ]);
        }
    }
}
