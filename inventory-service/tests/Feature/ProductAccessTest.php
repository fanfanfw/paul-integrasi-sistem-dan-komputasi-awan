<?php

namespace Tests\Feature;

use Cotton\Jwt;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductAccessTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_staff_sees_available_stock_without_warehouse_admin_access(): void
    {
        $this->getJson('/api/products')->assertUnauthorized()->assertHeader('Content-Type', 'application/problem+json');
        $this->withToken(Jwt::user(1, 'staf'))->getJson('/api/stock/KAOS-01')
            ->assertOk()->assertJsonPath('available', 30)->assertJsonMissingPath('stock_a');
        $this->postJson('/api/transfers')->assertForbidden()->assertHeader('Content-Type', 'application/problem+json');
        $this->postJson('/api/products')->assertForbidden();
        $this->patchJson('/api/products/KAOS-01')->assertForbidden();
    }

    public function test_admin_can_create_and_edit_catalogue_without_overwriting_stock(): void
    {
        $this->withToken(Jwt::user(1, 'admin'));
        $input = ['sku' => 'KAOS-UJI', 'name' => 'Kaos Uji', 'size' => 'M', 'price' => 90000,
            'stock_a' => 3, 'stock_b' => 5, 'min_stock_a' => 2];
        $this->postJson('/api/products', $input)->assertCreated()->assertJsonPath('available', 8);
        $this->postJson('/api/products', $input)->assertUnprocessable();
        $this->patchJson('/api/products/KAOS-UJI', ['name' => 'Kaos Uji Baru', 'stock_a' => 10] + $input)
            ->assertOk()->assertJsonPath('name', 'Kaos Uji Baru')->assertJsonPath('stock_a', 3);
        $this->assertDatabaseHas('integration_outbox', ['topic' => 'jubelio.sync']);
    }
}
