<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    /**
     * GET /api/v1/products — public catalogue (visible products only).
     */
    public function index(Request $request)
    {
        $query = Product::with('category')->where('status', 0);

        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }
        if ($request->filled('unit')) {
            $query->where('unit', $request->unit);
        }

        $products = $query->orderBy('name')->paginate($request->integer('per_page', 20));

        return response()->json([
            'data' => $products->getCollection()->map(fn ($p) => $this->payload($p)),
            'meta' => [
                'current_page' => $products->currentPage(),
                'last_page' => $products->lastPage(),
                'per_page' => $products->perPage(),
                'total' => $products->total(),
            ],
        ]);
    }

    public function show(Product $product)
    {
        $product->load('category', 'productImages');
        return response()->json(['data' => $this->payload($product, true)]);
    }

    // ------------------------------------------------------------------
    // Admin CRUD (role:admin)
    // ------------------------------------------------------------------

    public function adminIndex(Request $request)
    {
        $query = Product::with('category');
        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }
        if ($request->filled('status') !== null && $request->status !== '') {
            $query->where('status', (int) $request->status);
        }
        if ($request->boolean('low_stock')) {
            $query->whereRaw('quantity <= low_stock_threshold');
        }

        $products = $query->orderByDesc('created_at')->paginate($request->integer('per_page', 20));

        return response()->json([
            'data' => $products->getCollection()->map(fn ($p) => $this->payload($p)),
            'meta' => [
                'current_page' => $products->currentPage(),
                'last_page' => $products->lastPage(),
                'per_page' => $products->perPage(),
                'total' => $products->total(),
            ],
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:255'],
            'brand' => ['nullable', 'string', 'max:255'],
            'small_description' => ['nullable', 'string'],
            'original_price' => ['required', 'numeric', 'min:0'],
            'selling_price' => ['required', 'numeric', 'min:0'],
            'quantity' => ['required', 'integer', 'min:0'],
            'unit' => ['nullable', 'string', 'max:50'],
            'capacity_litres' => ['nullable', 'numeric', 'min:0'],
            'low_stock_threshold' => ['nullable', 'integer', 'min:0'],
            'status' => ['nullable', 'integer', 'in:0,1'],
            'trending' => ['nullable', 'integer', 'in:0,1'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_keyword' => ['nullable', 'string'],
        ]);

        $product = Product::create([
            'category_id' => $validated['category_id'],
            'name' => $validated['name'],
            'slug' => Str::slug($validated['name']) . '-' . Str::random(4),
            'brand' => $validated['brand'] ?? 'Surya',
            'small_description' => $validated['small_description'] ?? null,
            'original_price' => $validated['original_price'],
            'selling_price' => $validated['selling_price'],
            'quantity' => $validated['quantity'],
            'unit' => $validated['unit'] ?? null,
            'capacity_litres' => $validated['capacity_litres'] ?? null,
            'low_stock_threshold' => $validated['low_stock_threshold'] ?? 5,
            'status' => $validated['status'] ?? 0,
            'trending' => $validated['trending'] ?? 0,
            'meta_title' => $validated['meta_title'] ?? $validated['name'],
            'meta_keyword' => $validated['meta_keyword'] ?? $validated['name'],
        ]);

        $product->load('category');

        return response()->json(['data' => $this->payload($product)], 201);
    }

    public function update(Request $request, Product $product)
    {
        $validated = $request->validate([
            'category_id' => ['sometimes', 'exists:categories,id'],
            'name' => ['sometimes', 'string', 'max:255'],
            'brand' => ['nullable', 'string', 'max:255'],
            'small_description' => ['nullable', 'string'],
            'original_price' => ['sometimes', 'numeric', 'min:0'],
            'selling_price' => ['sometimes', 'numeric', 'min:0'],
            'quantity' => ['sometimes', 'integer', 'min:0'],
            'unit' => ['nullable', 'string', 'max:50'],
            'capacity_litres' => ['nullable', 'numeric', 'min:0'],
            'low_stock_threshold' => ['nullable', 'integer', 'min:0'],
            'status' => ['sometimes', 'integer', 'in:0,1'],
            'trending' => ['sometimes', 'integer', 'in:0,1'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_keyword' => ['nullable', 'string'],
        ]);

        $product->update($validated);
        $product->load('category');

        return response()->json(['data' => $this->payload($product)]);
    }

    public function destroy(Product $product)
    {
        $product->delete();
        return response()->json(['message' => 'Product deleted successfully.']);
    }

    private function payload(Product $p, bool $withImages = false): array
    {
        $data = [
            'id' => $p->id,
            'category_id' => $p->category_id,
            'category' => $p->category?->name,
            'name' => $p->name,
            'slug' => $p->slug,
            'brand' => $p->brand,
            'description' => $p->small_description,
            'original_price' => (float) $p->original_price,
            'selling_price' => (float) $p->selling_price,
            'stock' => (int) $p->quantity,
            'unit' => $p->unit,
            'capacity_litres' => $p->capacity_litres !== null ? (float) $p->capacity_litres : null,
            'low_stock_threshold' => (int) ($p->low_stock_threshold ?? 5),
            'is_low_stock' => $p->isLowStock(),
            'status' => (int) $p->status,
            'trending' => (int) $p->trending,
        ];

        if ($withImages) {
            $data['images'] = $p->productImages->map(fn ($i) => $i->image)->all();
        }

        return $data;
    }
}
