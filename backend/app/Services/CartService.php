<?php

namespace App\Services;

use App\Models\CartItem;
use App\Models\ProduceListing;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CartService
{
    /**
     * @return array{items: Collection<int, CartItem>, summary: array<string, mixed>}
     */
    public function payload(User $buyer): array
    {
        $items = CartItem::query()
            ->where('user_id', $buyer->id)
            ->with($this->relations())
            ->orderBy('id')
            ->get();

        $available = $items->filter(fn (CartItem $item) => $this->availability($item)[0]);

        $totalQuantity = round($available->sum(fn (CartItem $item) => (float) $item->quantity), 2);
        $subtotal = round($available->sum(
            fn (CartItem $item) => (float) $item->listing->price_per_unit * (float) $item->quantity
        ), 2);

        return [
            'items' => $items,
            'summary' => [
                'line_count' => $items->count(),
                'available_line_count' => $available->count(),
                'total_quantity' => $totalQuantity,
                'subtotal' => $subtotal,
                'farmer_count' => $available
                    ->map(fn (CartItem $item) => $item->listing->farmer_profile_id)
                    ->unique()
                    ->count(),
                'has_unavailable_items' => $items->count() !== $available->count(),
            ],
        ];
    }

    /**
     * @return array{0: bool, 1: string|null}
     */
    public function availability(CartItem $item): array
    {
        $listing = $item->listing;

        if (! $listing) {
            return [false, 'This produce listing is no longer available.'];
        }

        if ($listing->farmerProfile?->user_id === $item->user_id) {
            return [false, 'You cannot order your own produce.'];
        }

        if (! $listing->isPubliclyVisible()) {
            return [false, 'This listing is no longer available in the marketplace.'];
        }

        $available = (float) $listing->available_quantity;
        $requested = (float) $item->quantity;

        if ($requested > $available) {
            return [
                false,
                $available > 0
                    ? 'Only '.$this->formatQuantity($available).' '.($listing->unit?->value ?? '').' remains in stock. Please lower the quantity.'
                    : 'This listing is out of stock.',
            ];
        }

        return [true, null];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function add(User $buyer, array $data): void
    {
        DB::transaction(function () use ($buyer, $data) {
            $listing = ProduceListing::query()
                ->with(['farmerProfile', 'category'])
                ->find((int) $data['produce_listing_id']);

            if (! $listing || ! $listing->isPubliclyVisible()) {
                throw ValidationException::withMessages([
                    'produce_listing_id' => ['This produce is not currently available for ordering.'],
                ]);
            }

            if ($listing->farmerProfile?->user_id === $buyer->id) {
                throw ValidationException::withMessages([
                    'produce_listing_id' => ['You cannot add your own produce to the cart.'],
                ]);
            }

            $item = CartItem::query()
                ->where('user_id', $buyer->id)
                ->where('produce_listing_id', $listing->id)
                ->first();

            $requested = round((float) $data['quantity'], 2);
            $newQuantity = round(($item ? (float) $item->quantity : 0) + $requested, 2);

            $this->assertQuantityAvailable($listing, $newQuantity);

            if ($item) {
                $item->update(['quantity' => $newQuantity]);
            } else {
                CartItem::query()->create([
                    'user_id' => $buyer->id,
                    'produce_listing_id' => $listing->id,
                    'quantity' => $newQuantity,
                ]);
            }
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(User $buyer, int $itemId, array $data): void
    {
        DB::transaction(function () use ($buyer, $itemId, $data) {
            $item = CartItem::query()
                ->where('user_id', $buyer->id)
                ->whereKey($itemId)
                ->lockForUpdate()
                ->firstOrFail();

            $listing = ProduceListing::query()
                ->with(['farmerProfile', 'category'])
                ->find($item->produce_listing_id);

            if (! $listing || ! $listing->isPubliclyVisible()) {
                throw ValidationException::withMessages([
                    'quantity' => ['This produce listing is no longer available. Remove it from your cart instead.'],
                ]);
            }

            $quantity = round((float) $data['quantity'], 2);
            $this->assertQuantityAvailable($listing, $quantity);

            $item->update(['quantity' => $quantity]);
        });
    }

    public function remove(User $buyer, int $itemId): void
    {
        CartItem::query()
            ->where('user_id', $buyer->id)
            ->whereKey($itemId)
            ->firstOrFail()
            ->delete();
    }

    public function clear(User $buyer): void
    {
        CartItem::query()->where('user_id', $buyer->id)->delete();
    }

    /**
     * @return array<int, string>
     */
    private function relations(): array
    {
        return [
            'listing.category',
            'listing.images',
            'listing.farm.state',
            'listing.farm.district',
            'listing.farm.taluka',
            'listing.farm.village',
            'listing.farmerProfile.user',
            'listing.farmerProfile.state',
            'listing.farmerProfile.district',
            'listing.farmerProfile.taluka',
            'listing.farmerProfile.village',
        ];
    }

    private function assertQuantityAvailable(ProduceListing $listing, float $quantity): void
    {
        $available = round((float) $listing->available_quantity, 2);

        if ($quantity > $available) {
            throw ValidationException::withMessages([
                'quantity' => [
                    'Only '.$this->formatQuantity($available).' '.($listing->unit?->value ?? '').' of '.$listing->title.' is available.',
                ],
            ]);
        }
    }

    private function formatQuantity(float $value): string
    {
        return rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');
    }
}
