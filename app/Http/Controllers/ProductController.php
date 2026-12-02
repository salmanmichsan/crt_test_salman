<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;

class ProductController extends Controller
{
    private const SORTABLE = ['name', 'stock', 'price', 'created_at'];

    private const PICTURE_DISK = 'public';

    private const PICTURE_DIRECTORY = 'products';

    public function index(Request $request): AnonymousResourceCollection
    {
        $sort = $request->string('sort', 'name')->toString();
        $direction = str_starts_with($sort, '-') ? 'desc' : 'asc';
        $column = ltrim($sort, '-');

        if (! in_array($column, self::SORTABLE, true)) {
            $column = 'name';   // kolom tidak dikenal → pakai default, bukan error 500
        }

        $perPage = max(1, min($request->integer('per_page', 10), 100));   // 1..100

        $products = Product::query()
            ->filter($request->only(['search']))
            ->orderBy($column, $direction)
            ->paginate($perPage)
            ->withQueryString();

        return ProductResource::collection($products);
    }

    public function show(string $id): ProductResource
    {
        $product = Product::find($id) ?? abort(404, 'Product not found');

        return new ProductResource($product);
    }

    public function store(StoreProductRequest $request): ProductResource
    {
        $data = $request->validated();

        if ($request->hasFile('picture')) {
            $data['picture'] = $request->file('picture')->store(self::PICTURE_DIRECTORY, self::PICTURE_DISK);
        }

        $product = Product::create($data);

        // JsonResource otomatis 201 untuk model yang baru dibuat (wasRecentlyCreated)
        return new ProductResource($product);
    }

    /**
     * Kirim file `picture` untuk mengganti gambar, atau `picture` kosong untuk menghapusnya.
     */
    public function update(UpdateProductRequest $request, string $id): ProductResource
    {
        $product = Product::find($id) ?? abort(404, 'Product not found');
        $data = $request->validated();
        $oldPicture = $product->picture;

        if ($request->hasFile('picture')) {
            $data['picture'] = $request->file('picture')->store(self::PICTURE_DIRECTORY, self::PICTURE_DISK);
        }

        $product->update($data);

        if ($oldPicture && $oldPicture !== $product->picture) {
            Storage::disk(self::PICTURE_DISK)->delete($oldPicture);
        }

        return new ProductResource($product);
    }

    public function destroy(string $id): Response
    {
        $product = Product::find($id) ?? abort(404, 'Product not found');

        $product->delete();

        if ($product->picture) {
            Storage::disk(self::PICTURE_DISK)->delete($product->picture);
        }

        return response()->noContent();
    }
}
