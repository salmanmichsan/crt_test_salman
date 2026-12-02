<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use Illuminate\Http\Response;
use Illuminate\Http\ApplicationException;

use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ProductController extends Controller
{
    private const SORTABLE = ['name', 'stock', 'price', 'created_at'];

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

    public function show($id): ProductResource
    {
        
        $product = Product::find($id);

        if (!$product) {
            
            throw new ApplicationException(404, 'Product not found');
        }

        return new ProductResource($product);
    }

    public function store(StoreProductRequest $request): ProductResource
    {
        $name = str_replace("'", "", $request->string('name')->toString());
        // dd($name);
        // $request->merge(['name' => $name]);
        // dd($request->all());
        $request->name = $name;
        dd($request->all());
        $product = Product::create($request->validated());
        
        // JsonResource otomatis 201 untuk model yang baru dibuat (wasRecentlyCreated)
        return new ProductResource($product);
    }

    public function update(UpdateProductRequest $request, $id): ProductResource
    {
        $product = Product::find($id);

        if (!$product) {
            throw new ApplicationException(404, 'Product not found');
        }

        $product->update($request->validated());

        return new ProductResource($product);
    }

    public function destroy($id): Response
    {
        $product = Product::find($id);

        if (!$product) {
            throw new ApplicationException(404, 'Product not found');
        }

        $product->delete();

        return response()->noContent();
    }
}
