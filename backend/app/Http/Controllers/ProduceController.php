<?php

namespace App\Http\Controllers;

use App\Http\Resources\ProductCategoryResource;
use App\Http\Resources\ProduceListingResource;
use App\Models\ProductCategory;
use App\Models\ProduceListing;
use App\Services\ProduceListingService;
use App\Support\ApiResponse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProduceController extends Controller
{
    public function __construct(private readonly ProduceListingService $listings)
    {
    }

    public function categories(): JsonResponse
    {
        $categories = ProductCategory::query()
            ->where('is_active', true)
            ->withCount(['listings' => fn (Builder $query) => $query->publiclyVisible()])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return ApiResponse::success(
            ProductCategoryResource::collection($categories),
            'Produce categories loaded.'
        );
    }

    /**
     * Public marketplace of approved, in-stock listings from verified farmers.
     */
    public function index(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('search', ''));
        $sort = (string) $request->query('sort', 'newest');
        $perPage = min(max((int) $request->integer('per_page', 9), 3), 24);

        $listings = ProduceListing::query()
            ->publiclyVisible()
            ->with($this->listings->relations())
            ->when($search !== '', fn (Builder $query) => $query->where(function (Builder $inner) use ($search) {
                $inner->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhereHas('category', fn (Builder $category) => $category
                        ->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('farm', fn (Builder $farm) => $farm
                        ->where('farm_name', 'like', "%{$search}%"));
            }))
            ->when(
                $request->filled('category_id'),
                fn (Builder $query) => $query->where('product_category_id', $request->integer('category_id'))
            )
            ->when(
                $request->filled('district_id'),
                fn (Builder $query) => $query->whereHas(
                    'farm',
                    fn (Builder $farm) => $farm->where('district_id', $request->integer('district_id'))
                )
            )
            ->when(
                $request->filled('unit'),
                fn (Builder $query) => $query->where('unit', (string) $request->query('unit'))
            )
            ->when(
                $sort === 'price_asc',
                fn (Builder $query) => $query->orderBy('price_per_unit')->orderBy('id')
            )
            ->when(
                $sort === 'price_desc',
                fn (Builder $query) => $query->orderByDesc('price_per_unit')->orderByDesc('id')
            )
            ->when(
                ! in_array($sort, ['price_asc', 'price_desc'], true),
                fn (Builder $query) => $query->latest()->orderByDesc('id')
            )
            ->paginate($perPage)
            ->withQueryString();

        return ApiResponse::paginated(
            ProduceListingResource::collection($listings),
            'Produce listings loaded.'
        );
    }

    public function show(string $produce): JsonResponse
    {
        $listing = ProduceListing::query()
            ->publiclyVisible()
            ->with($this->listings->relations())
            ->findOrFail((int) $produce);

        return ApiResponse::success(new ProduceListingResource($listing), 'Produce listing loaded.');
    }
}
