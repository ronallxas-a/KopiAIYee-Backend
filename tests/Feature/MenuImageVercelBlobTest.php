<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MenuImageVercelBlobTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('menu_items');
        Schema::dropIfExists('users');

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->string('role')->default('admin');
            $table->timestamps();
        });

        Schema::create('menu_items', function (Blueprint $table) {
            $table->id();
            $table->string('image_url')->nullable();
            $table->text('image_urls')->nullable();
            $table->timestamp('deleted_at')->nullable();
            $table->timestamps();
        });
    }

    public function test_admin_menu_image_upload_uses_vercel_blob_and_cleans_up_replaced_blob(): void
    {
        config(['services.vercel_blob.token' => 'vercel_blob_rw_test_token']);

        $oldUrl = 'https://store123.public.blob.vercel-storage.com/menus/old-photo.jpg';
        $newUrl = 'https://store123.public.blob.vercel-storage.com/menus/new-photo.jpg';

        Http::fake([
            'https://blob.vercel-storage.com/menus/*' => Http::response(['url' => $newUrl], 200),
            'https://blob.vercel-storage.com/delete' => Http::response([], 200),
        ]);

        $admin = User::forceCreate([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => Hash::make('secret123'),
            'role' => 'admin',
        ]);
        Sanctum::actingAs($admin);

        $menuId = DB::table('menu_items')->insertGetId([
            'image_url' => $oldUrl,
            'image_urls' => json_encode([$oldUrl]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $sampleBytes = file_get_contents(public_path('menus/0xxeGCHx8hMVFfLjBgZSIR3KadKafHvkEXZji7J2.jpg'));
        $file = UploadedFile::fake()->createWithContent('latte.jpg', $sampleBytes);

        $this->post('/api/admin/menu-images', [
            'image' => $file,
            'menu_id' => $menuId,
            'position' => 0,
        ])->assertOk()->assertJsonPath('data.image_url', $newUrl);

        Http::assertSent(fn (Request $req) => $req->method() === 'PUT'
            && str_starts_with($req->url(), 'https://blob.vercel-storage.com/menus/')
            && $req->hasHeader('Authorization', 'Bearer vercel_blob_rw_test_token')
            && $req->hasHeader('x-api-version', '7'));

        Http::assertSent(fn (Request $req) => $req->method() === 'POST'
            && $req->url() === 'https://blob.vercel-storage.com/delete'
            && $req['urls'] === [$oldUrl]);
    }

    public function test_failed_menu_image_replacement_rolls_back_uploaded_blob(): void
    {
        config(['services.vercel_blob.token' => 'vercel_blob_rw_test_token']);

        $orphanUrl = 'https://store123.public.blob.vercel-storage.com/menus/orphan.jpg';

        Http::fake([
            'https://blob.vercel-storage.com/menus/*' => Http::response(['url' => $orphanUrl], 200),
            'https://blob.vercel-storage.com/delete' => Http::response([], 200),
        ]);

        $admin = User::forceCreate([
            'name' => 'Admin',
            'email' => 'admin2@example.com',
            'password' => Hash::make('secret123'),
            'role' => 'admin',
        ]);
        Sanctum::actingAs($admin);

        $menuId = DB::table('menu_items')->insertGetId([
            'image_url' => null,
            'image_urls' => json_encode([]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $sampleBytes = file_get_contents(public_path('menus/0xxeGCHx8hMVFfLjBgZSIR3KadKafHvkEXZji7J2.jpg'));
        $file = UploadedFile::fake()->createWithContent('latte.jpg', $sampleBytes);

        $this->postJson('/api/admin/menu-images', [
            'image' => $file,
            'menu_id' => $menuId,
            'position' => 3,
        ])->assertStatus(422);

        Http::assertSent(fn (Request $req) => $req->method() === 'POST'
            && $req->url() === 'https://blob.vercel-storage.com/delete'
            && $req['urls'] === [$orphanUrl]);
    }
}
