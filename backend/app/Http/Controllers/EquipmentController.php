<?php

namespace App\Http\Controllers;

use App\Http\Resources\EquipmentCategoryResource;
use App\Http\Resources\EquipmentListingResource;
use App\Models\EquipmentCategory;
use App\Models\EquipmentListing;
use App\Services\EquipmentListingService;
use App\Support\ApiResponse;
use DateTimeImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EquipmentController extends Controller
{
    public function __construct(private readonly EquipmentListingService $listings)
    {
    }

    public function categories(): JsonResponse
    {
        $categories = EquipmentCategory::query()
            ->where('is_active', true)
            ->withCount(['listings' => fn (Builder $query) => $query->publiclyVisible()])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return ApiResponse::success(
            EquipmentCategoryResource::collection($categories),
            'Equipment categories loaded.'
        );
    }

    /**
     * Public rental catalog of approved, available equipment from active owners.
     */
    public function index(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('search', ''));
        $sort = (string) $request->query('sort', 'newest');
        $perPage = min(max((int) $request->integer('per_page', 9), 3), 24);
        [$availableFrom, $availableTo] = $this->availabilityWindow($request);

        $listings = EquipmentListing::query()
            ->publiclyVisible()
            ->with($this->listings->relations())
            ->when($search !== '', fn (Builder $query) => $query->where(function (Builder $inner) use ($search) {
                $inner->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('brand', 'like', "%{$search}%")
                    ->orWhere('model', 'like', "%{$search}%")
                    ->orWhereHas('category', fn (Builder $category) => $category
                        ->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('equipmentOwnerProfile', fn (Builder $owner) => $owner
                        ->where('business_name', 'like', "%{$search}%"));
            }))
            ->when(
                $request->filled('category_id'),
                fn (Builder $query) => $query->where('equipment_category_id', $request->integer('category_id'))
            )
            ->when(
                $request->filled('district_id'),
                fn (Builder $query) => $query->where('district_id', $request->integer('district_id'))
            )
            ->when(
                $request->filled('taluka_id'),
                fn (Builder $query) => $query->where('taluka_id', $request->integer('taluka_id'))
            )
            ->when(
                $availableFrom !== null && $availableTo !== null,
                fn (Builder $query) => $query->whereDoesntHave(
                    'bookings',
                    fn (Builder $booking) => $booking
                        ->blocking()
                        ->overlapping($availableFrom, $availableTo)
                )
            )
            ->when(
                $sort === 'price_asc',
                fn (Builder $query) => $query->orderBy('price_per_day')->orderBy('id')
            )
            ->when(
                $sort === 'price_desc',
                fn (Builder $query) => $query->orderByDesc('price_per_day')->orderByDesc('id')
            )
            ->when(
                ! in_array($sort, ['price_asc', 'price_desc'], true),
                fn (Builder $query) => $query->latest()->orderByDesc('id')
            )
            ->paginate($perPage)
            ->withQueryString();

        return ApiResponse::paginated(
            EquipmentListingResource::collection($listings),
            'Equipment listings loaded.'
        );
    }

    public function show(string $equipment): JsonResponse
    {
        $listing = EquipmentListing::query()
            ->publiclyVisible()
            ->with($this->listings->relations())
            ->findOrFail((int) $equipment);

        return ApiResponse::success(new EquipmentListingResource($listing), 'Equipment listing loaded.');
    }

    /**
     * @return array{0: string|null, 1: string|null}
     */
    private function availabilityWindow(Request $request): array
    {
        $from = $this->parseDate($request->query('available_from'));
        $to = $this->parseDate($request->query('available_to'));

        if ($from === null && $to === null) {
            return [null, null];
        }

        $from ??= $to;
        $to ??= $from;

        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }

        return [$from, $to];
    }

    private function parseDate(mixed $value): ?string
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        $raw = trim($value);
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $raw);

        if (! $date || $date->format('Y-m-d') !== $raw) {
            return null;
        }

        return $date->format('Y-m-d');
    }
}
