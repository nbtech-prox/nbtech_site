<?php

namespace Tests\Feature\Admin;

use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminProjectMediaTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_gallery_replaces_previous_gallery_and_media_is_stored(): void
    {
        Storage::fake('public');
        Role::findOrCreate('admin');

        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $payload = [
            'title' => 'Projeto com media',
            'slug' => 'projeto-com-media',
            'description' => 'Descrição do projeto com galeria.',
            'technologies' => 'Laravel, TailwindCSS',
            'category' => 'Website',
            'featured' => '1',
            'published' => '1',
        ];

        $this->actingAs($admin)->post(route('admin.projects.store'), [
            ...$payload,
            'cover_image' => UploadedFile::fake()->image('capa.jpg', 1200, 800),
            'gallery_images' => [
                UploadedFile::fake()->image('galeria-1.jpg', 1200, 800),
                UploadedFile::fake()->image('galeria-2.jpg', 1200, 800),
            ],
            'og_image' => UploadedFile::fake()->image('og.jpg', 1200, 630),
        ])->assertRedirect();

        $project = Project::query()->where('slug', 'projeto-com-media')->firstOrFail();

        $this->assertCount(1, $project->getMedia('cover'));
        $this->assertCount(2, $project->getMedia('gallery'));
        $this->assertCount(1, $project->getMedia('og_image'));

        $this->actingAs($admin)->put(route('admin.projects.update', $project), [
            ...$payload,
            'title' => 'Projeto com media atualizado',
            'gallery_images' => [
                UploadedFile::fake()->image('galeria-3.jpg', 1200, 800),
            ],
        ])->assertSessionHas('status');

        $project->refresh();

        $this->assertCount(1, $project->getMedia('cover'));
        $this->assertCount(1, $project->getMedia('gallery'));
        $this->assertSame('galeria-3.jpg', $project->getMedia('gallery')->first()->file_name);
    }
}
