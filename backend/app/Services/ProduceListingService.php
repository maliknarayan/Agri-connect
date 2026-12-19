<?php

namespace App\Services;

use App\Enums\ListingStatus;
use App\Models\FarmerProfile;
use App\Models\ProduceListing;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ProduceListingService
{
    public const MAX_IMAGES = 5;

    public function __construct(private readonly ActivityLogService $activityLog)
    {
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(FarmerProfile $profile, array $data): ProduceListing
    {
        return DB::transaction(function () use ($profile, $data) {
            $listing = $profile->produceListings()->create([
                'farm_id' => $data['farm_id'],
                'product_category_id' => $data['product_category_id'],
                'title' => $data['title'],
                'description' => $data['description'],
                'unit' => $data['unit'],
                'price_per_unit' => $data['price_per_unit'],
                'available_quantity' => $data['available_quantity'],
                'status' => ListingStatus::Pending,
            ]);

            $this->storeImages($listing, $data['images'] ?? []);
            $this->activityLog->log(
                $profile->user,
                'produce.created',
                "Produce listing \"{$listing->title}\" was submitted for review.",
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
    public function update(ProduceListing $listing, array $data): ProduceListing
    {
        return DB::transaction(function () use ($listing, $data) {
            $profile = $listing->farmerProfile;
            $removeIds = array_map('intval', $data['remove_image_ids'] ?? []);
            $imagesToRemove = $removeIds === []
                ? collect()
                : $listing->images()->whereIn('id', $removeIds)->get();

            $remainingCount = $listing->images()->count() - $imagesToRemove->count();
            $newImages = $data['images'] ?? [];

            if ($remainingCount + count($newImages) > self::MAX_IMAGES) {
                throw ValidationException::withMessages([
                    'images' => ['A produce listing can have at most '.self::MAX_IMAGES.' photographs.'],
                ]);
            }

            $wasRejected = $listing->status === ListingStatus::Rejected;

            $attributes = [
                'farm_id' => $data['farm_id'],
                'product_category_id' => $data['product_category_id'],
                'title' => $data['title'],
                'description' => $data['description'],
                'unit' => $data['unit'],
                'price_per_unit' => $data['price_per_unit'],
                'available_quantity' => $data['available_quantity'],
            ];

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
                $wasRejected ? 'produce.resubmitted' : 'produce.updated',
                $wasRejected
                    ? "Produce listing \"{$listing->title}\" was updated and resubmitted for review."
                    : "Produce listing \"{$listing->title}\" was updated.",
                $listing
            );

            return $this->loadListing($listing->refresh());
        });
    }

    public function delete(ProduceListing $listing): void
    {
        DB::transaction(function () use ($listing) {
            $profile = $listing->farmerProfile;
            $paths = $listing->images()->pluck('path')->all();
            $title = $listing->title;
            $listingId = $listing->id;

            $listing->delete();
            Storage::disk('public')->delete($paths);

            $this->activityLog->log(
                $profile->user,
                'produce.deleted',
                "Produce listing \"{$title}\" was removed.",
                $profile,
                ['produce_listing_id' => $listingId]
            );
        });
    }

    public function loadListing(ProduceListing $listing): ProduceListing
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
            'farm.state',
            'farm.district',
            'farm.taluka',
            'farm.village',
            'farmerProfile.user',
            'farmerProfile.state',
            'farmerProfile.district',
            'farmerProfile.taluka',
            'farmerProfile.village',
        ];
    }

    /**
     * @param  array<int, UploadedFile>  $images
     */
    private function storeImages(ProduceListing $listing, array $images): void
    {
        if ($images === []) {
            return;
        }

        $nextOrder = $listing->images()->exists()
            ? ((int) $listing->images()->max('sort_order')) + 1
            : 0;

        foreach ($images as $index => $image) {
            $path = $image->store("produce/{$listing->id}", 'public');

            $listing->images()->create([
                'path' => $path,
                'original_name' => mb_substr($image->getClientOriginalName(), 0, 250),
                'sort_order' => $nextOrder + $index,
            ]);
        }
    }
}
