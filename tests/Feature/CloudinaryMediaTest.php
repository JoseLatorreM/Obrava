<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductImage;
use App\Services\Media\CloudinaryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CloudinaryMediaTest extends TestCase
{
    use RefreshDatabase;

    public function test_cloudinary_service_signs_and_uploads_image(): void
    {
        config()->set('services.cloudinary', [
            'cloud_name' => 'demo-cloud',
            'api_key' => '123456',
            'api_secret' => 'super-secret',
            'folder' => 'obrava/productos',
        ]);

        Http::fake([
            'https://api.cloudinary.com/v1_1/demo-cloud/image/upload' => Http::response([
                'secure_url' => 'https://res.cloudinary.com/demo-cloud/image/upload/v1700000000/obrava/productos/casco.jpg',
                'public_id' => 'obrava/productos/casco',
                'width' => 800,
                'height' => 600,
                'bytes' => 45210,
            ], 200),
        ]);

        $file = UploadedFile::fake()->create('casco.jpg', 10, 'image/jpeg');
        $result = app(CloudinaryService::class)->upload($file);

        $this->assertSame(
            'https://res.cloudinary.com/demo-cloud/image/upload/v1700000000/obrava/productos/casco.jpg',
            $result['secure_url']
        );
        $this->assertSame('obrava/productos/casco', $result['public_id']);

        Http::assertSent(function (HttpRequest $request): bool {
            return $request->url() === 'https://api.cloudinary.com/v1_1/demo-cloud/image/upload'
                && str_contains($request->body(), '123456')
                && str_contains($request->body(), 'obrava/productos');
        });
    }

    public function test_product_primary_image_url_optimizes_cloudinary_urls(): void
    {
        $product = Product::create([
            'obrava_sku' => 'OBR-CLD-001',
            'sku' => 'CLD-001',
            'name' => 'Casco dieléctrico Cloudinary',
            'price' => 14990,
            'unit' => 'unidad',
            'is_active' => true,
            'has_authorized_image' => true,
        ]);

        $image = ProductImage::create([
            'product_id' => $product->id,
            'source_url' => 'https://res.cloudinary.com/demo-cloud/image/upload/v1700000000/obrava/productos/casco.jpg',
            'path' => null,
            'sort_order' => 0,
        ]);

        $expected = 'https://res.cloudinary.com/demo-cloud/image/upload/f_auto,q_auto,w_900/v1700000000/obrava/productos/casco.jpg';

        $this->assertSame($expected, $product->fresh()->primaryImageUrl());
        $this->assertSame($expected, $image->url());
        $this->assertSame($expected, CloudinaryService::optimizeUrl($expected));
    }
}
