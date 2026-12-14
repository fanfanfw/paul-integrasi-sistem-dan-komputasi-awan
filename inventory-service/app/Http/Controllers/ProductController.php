<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Cotton\Outbox;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProductController extends Controller
{
    private const DETAILS = [
        'name' => ['required', 'string', 'max:120'],
        'size' => ['required', 'string', 'max:10'],
        'price' => ['required', 'integer:strict', 'between:0,1000000000'],
        'min_stock_a' => ['required', 'integer:strict', 'between:0,1000000'],
    ];

    public function index(Request $request): JsonResponse
    {
        return response()->json(Product::orderBy('sku')->get()->map(
            fn (Product $product) => $this->present($request, $product)
        ));
    }

    public function show(Request $request, string $sku): JsonResponse
    {
        return response()->json($this->present($request, Product::findOrFail($sku)));
    }

    public function store(Request $request, Outbox $outbox): JsonResponse
    {
        $data = $request->validate(self::DETAILS + [
            'sku' => ['required', 'string', 'max:64', 'regex:/\A[A-Z0-9][A-Z0-9_-]*\z/', 'unique:products,sku'],
            'stock_a' => ['required', 'integer:strict', 'between:0,1000000'],
            'stock_b' => ['required', 'integer:strict', 'between:0,1000000'],
        ]);
        try {
            $product = DB::transaction(function () use ($data, $outbox) {
                $product = Product::create($data)->refresh();
                $outbox->enqueue('jubelio.sync', ['sku' => $product->sku, 'available' => $product->available]);

                return $product;
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['sku' => 'SKU sudah dipakai.']);
        }

        return response()->json($product, 201);
    }

    public function update(Request $request, string $sku): JsonResponse
    {
        $product = Product::findOrFail($sku);
        $product->update($request->validate(self::DETAILS));

        return response()->json($product->refresh());
    }

    private function present(Request $request, Product $product): Product|array
    {
        return $request->attributes->get('jwt')->role === 'admin'
            ? $product
            : $product->only(['sku', 'name', 'size', 'price', 'available']);
    }
}
