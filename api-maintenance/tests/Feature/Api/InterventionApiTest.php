<?php

namespace Tests\Feature\Api;

use App\Models\Equipment;
use App\Models\Intervention;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class InterventionApiTest extends TestCase
{
    use RefreshDatabase;

    private function interventionPayload(Equipment $equipment, array $overrides = []): array
    {
        return array_merge([
            'title' => 'Panne moteur convoyeur',
            'description' => 'Le moteur du convoyeur principal ne démarre plus depuis ce matin.',
            'priority' => 'high',
            'status' => 'open',
            'estimated_cost' => 500,
            'reported_at' => '2026-12-01',
            'resolved_at' => null,
            'is_urgent' => true,
            'equipment_id' => $equipment->id,
            'tags' => [],
        ], $overrides);
    }

    public function test_can_list_interventions_publicly(): void
    {
        $user = User::factory()->create();
        $equipment = Equipment::factory()->create(['name' => 'Pompe', 'slug' => 'pompe']);
        Intervention::factory()->count(2)->create([
            'user_id' => $user->id,
            'equipment_id' => $equipment->id,
        ]);

        $response = $this->getJson('/api/interventions');

        $response->assertOk()
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id', 'title', 'description', 'priority', 'status', 'estimated_cost', 'reported_at', 'is_urgent', 'user', 'equipment', 'tags'],
                ],
                'links',
                'meta',
            ])
            ->assertJsonCount(2, 'data');
    }

    public function test_can_filter_interventions_by_equipment_slug(): void
    {
        $user = User::factory()->create();
        $pompe = Equipment::factory()->create(['name' => 'Pompe', 'slug' => 'pompe']);
        $compresseur = Equipment::factory()->create(['name' => 'Compresseur', 'slug' => 'compresseur']);

        Intervention::factory()->create(['user_id' => $user->id, 'equipment_id' => $pompe->id, 'title' => 'Panne pompe']);
        Intervention::factory()->create(['user_id' => $user->id, 'equipment_id' => $compresseur->id, 'title' => 'Panne compresseur']);

        $response = $this->getJson('/api/interventions?equipment=pompe');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Panne pompe')
            ->assertJsonPath('data.0.equipment.slug', 'pompe');
    }

    public function test_can_show_single_intervention(): void
    {
        $intervention = Intervention::factory()->create();

        $response = $this->getJson('/api/interventions/'.$intervention->id);

        $response->assertOk()
            ->assertJsonPath('data.id', $intervention->id)
            ->assertJsonPath('data.title', $intervention->title);
    }

    public function test_returns_404_for_unknown_intervention(): void
    {
        $this->getJson('/api/interventions/999999')->assertNotFound();
    }

    public function test_authenticated_user_can_create_intervention(): void
    {
        $user = User::factory()->create();
        $equipment = Equipment::factory()->create();
        $tags = Tag::factory()->count(2)->create();

        Sanctum::actingAs($user);

        $payload = $this->interventionPayload($equipment, ['tags' => $tags->pluck('id')->all()]);

        $response = $this->postJson('/api/interventions', $payload);

        $response->assertCreated()
            ->assertJsonPath('data.title', 'Panne moteur convoyeur')
            ->assertJsonPath('data.user.id', $user->id)
            ->assertJsonPath('data.equipment.id', $equipment->id)
            ->assertJsonCount(2, 'data.tags');

        $this->assertDatabaseHas('interventions', [
            'title' => 'Panne moteur convoyeur',
            'user_id' => $user->id,
            'equipment_id' => $equipment->id,
        ]);
    }

    public function test_guest_cannot_create_intervention(): void
    {
        $equipment = Equipment::factory()->create();

        $this->postJson('/api/interventions', $this->interventionPayload($equipment))
            ->assertUnauthorized();
    }

    public function test_store_validation_returns_422(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/interventions', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['title', 'description', 'priority', 'status', 'estimated_cost', 'reported_at', 'equipment_id']);
    }

    public function test_owner_can_update_intervention(): void
    {
        $user = User::factory()->create();
        $intervention = Intervention::factory()->create(['user_id' => $user->id, 'title' => 'Ancien titre']);

        Sanctum::actingAs($user);

        $response = $this->putJson('/api/interventions/'.$intervention->id, [
            'title' => 'Titre mis a jour',
            'status' => 'in_progress',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.title', 'Titre mis a jour')
            ->assertJsonPath('data.status', 'in_progress');

        $this->assertDatabaseHas('interventions', ['id' => $intervention->id, 'title' => 'Titre mis a jour']);
    }

    public function test_non_owner_cannot_update_intervention(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $intervention = Intervention::factory()->create(['user_id' => $owner->id]);

        Sanctum::actingAs($other);

        $this->putJson('/api/interventions/'.$intervention->id, ['title' => 'Hack'])
            ->assertForbidden();
    }

    public function test_owner_can_delete_intervention(): void
    {
        $user = User::factory()->create();
        $intervention = Intervention::factory()->create(['user_id' => $user->id]);

        Sanctum::actingAs($user);

        $this->deleteJson('/api/interventions/'.$intervention->id)->assertNoContent();

        $this->assertDatabaseMissing('interventions', ['id' => $intervention->id]);
    }

    public function test_non_owner_cannot_delete_intervention(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $intervention = Intervention::factory()->create(['user_id' => $owner->id]);

        Sanctum::actingAs($other);

        $this->deleteJson('/api/interventions/'.$intervention->id)->assertForbidden();
        $this->assertDatabaseHas('interventions', ['id' => $intervention->id]);
    }
}
