<?php

namespace App\Services;

use App\Models\Farm;
use App\Models\FarmerProfile;
use App\Models\ProduceListingImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class FarmService
{
    public const MAX_IMAGES = 5;

    public function __construct(private readonly ActivityLogService $activityLog)
    {
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(FarmerProfile $profile, array $data): Farm
    {
        return DB::transaction(function () use ($profile, $data) {
            $isFirstFarm = ! $profile->farms()->exists();
            $isPrimary = $isFirstFarm || (bool) ($data['is_primary'] ?? false);

            if ($isPrimary) {
                $profile->farms()->update(['is_primary' => false]);
            }

            $farm = $profile->farms()->create([
                'farm_name' => $data['farm_name'],
                'total_land_area' => $data['total_land_area'],
                'land_unit' => $data['land_unit'],
                'irrigation_type' => $data['irrigation_type'] ?? null,
                'state_id' => $data['state_id'],
                'district_id' => $data['district_id'],
                'taluka_id' => $data['taluka_id'],
                'village_id' => $data['village_id'],
                'address' => $data['address'] ?? null,
                'is_primary' => $isPrimary,
            ]);

            $this->storeImages($farm, $data['images'] ?? []);
            $this->activityLog->log(
                $profile->user,
                'farm.created',
                "Farm \"{$farm->farm_name}\" was added.",
                $farm
            );

            return $this->loadFarm($farm);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Farm $farm, array $data): Farm
    {
        return DB::transaction(function () use ($farm, $data) {
            $profile = $farm->farmerProfile;
            $removeIds = array_map('intval', $data['remove_image_ids'] ?? []);
            $imagesToRemove = $removeIds === []
                ? collect()
                : $farm->images()->whereIn('id', $removeIds)->get();

            $remainingCount = $farm->images()->count() - $imagesToRemove->count();
            $newImages = $data['images'] ?? [];

            if ($remainingCount + count($newImages) > self::MAX_IMAGES) {
                throw ValidationException::withMessages([
                    'images' => ['A farm can have at most '.self::MAX_IMAGES.' photographs.'],
                ]);
            }

            $isPrimary = $farm->is_primary || (bool) ($data['is_primary'] ?? false);

            if (! $farm->is_primary && $isPrimary) {
                $profile->farms()->where('id', '!=', $farm->id)->update(['is_primary' => false]);
            }

            $farm->update([
                'farm_name' => $data['farm_name'],
                'total_land_area' => $data['total_land_area'],
                'land_unit' => $data['land_unit'],
                'irrigation_type' => $data['irrigation_type'] ?? null,
                'state_id' => $data['state_id'],
                'district_id' => $data['district_id'],
                'taluka_id' => $data['taluka_id'],
                'village_id' => $data['village_id'],
                'address' => $data['address'] ?? null,
                'is_primary' => $isPrimary,
            ]);

            foreach ($imagesToRemove as $image) {
                Storage::disk('public')->delete($image->path);
                $image->delete();
            }

            $this->storeImages($farm, $newImages);
            $this->activityLog->log(
                $profile->user,
                'farm.updated',
                "Farm \"{$farm->farm_name}\" was updated.",
                $farm
            );

            return $this->loadFarm($farm->refresh());
        });
    }

    public function delete(Farm $farm): void
    {
        DB::transaction(function () use ($farm) {
            $profile = $farm->farmerProfile;

            if ($profile->farms()->count() <= 1) {
                throw ValidationException::withMessages([
                    'farm' => ['You must keep at least one farm on your profile.'],
                ]);
            }

            $wasPrimary = $farm->is_primary;
            $paths = $farm->images()->pluck('path')->all();
            $listingImagePaths = ProduceListingImage::query()
                ->whereHas('listing', fn ($query) => $query->where('farm_id', $farm->id))
                ->pluck('path')
                ->all();
            $farmName = $farm->farm_name;
            $farmId = $farm->id;

            $farm->delete();
            Storage::disk('public')->delete(array_merge($paths, $listingImagePaths));

            if ($wasPrimary) {
                $nextFarm = $profile->farms()->orderBy('id')->first();
                $nextFarm?->update(['is_primary' => true]);
            }

            $this->activityLog->log(
                $profile->user,
                'farm.deleted',
                "Farm \"{$farmName}\" was removed.",
                $profile,
                ['farm_id' => $farmId]
            );
        });
    }

    public function loadFarm(Farm $farm): Farm
    {
        return $farm->load(['images', 'state', 'district', 'taluka', 'village']);
    }

    /**
     * @param  array<int, UploadedFile>  $images
     */
    private function storeImages(Farm $farm, array $images): void
    {
        if ($images === []) {
            return;
        }

        $nextOrder = $farm->images()->exists()
            ? ((int) $farm->images()->max('sort_order')) + 1
            : 0;

        foreach ($images as $index => $image) {
            $path = $image->store("farms/{$farm->id}", 'public');

            $farm->images()->create([
                'path' => $path,
                'original_name' => mb_substr($image->getClientOriginalName(), 0, 250),
                'sort_order' => $nextOrder + $index,
            ]);
        }
    }
}
