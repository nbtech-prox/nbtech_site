<?php

namespace Tests\Feature\Admin;

use App\Models\ContactMessage;
use App\Models\Project;
use App\Models\Service;
use App\Models\Testimonial;
use App\Models\User;
use App\Support\ContactMessageTypes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminSearchCaseInsensitiveTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        Role::findOrCreate('admin');

        $admin = User::factory()->create();
        $admin->assignRole('admin');

        return $admin;
    }

    public function test_search_is_case_insensitive_on_postgresql(): void
    {
        $admin = $this->admin();

        ContactMessage::query()->create([
            'name' => 'Rita Silva',
            'email' => 'Rita@Example.com',
            'type' => ContactMessageTypes::CONTACT,
            'message' => 'Mensagem de teste.',
        ]);

        Project::factory()->create(['title' => 'Projeto Alpha', 'slug' => 'projeto-alpha']);
        Service::factory()->create(['title' => 'Serviço Beta', 'slug' => 'servico-beta']);
        Testimonial::factory()->create(['name' => 'Carlos Pereira', 'status' => 'approved']);

        $this->actingAs($admin)->get(route('admin.messages.index', ['q' => 'rita']))
            ->assertOk()->assertSee('Rita Silva');

        $this->actingAs($admin)->get(route('admin.projects.index', ['q' => 'alpha']))
            ->assertOk()->assertSee('Projeto Alpha');

        $this->actingAs($admin)->get(route('admin.services.index', ['q' => 'beta']))
            ->assertOk()->assertSee('Serviço Beta');

        $this->actingAs($admin)->get(route('admin.testimonials.index', ['q' => 'carlos']))
            ->assertOk()->assertSee('Carlos Pereira');
    }
}
