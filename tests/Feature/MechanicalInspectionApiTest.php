<?php

namespace Tests\Feature;

use App\Models\Mechanical_inspection;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MechanicalInspectionApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Role::create(['name' => 'superadmin', 'guard_name' => 'web']);
    }

    private function makeAdmin(): User
    {
        $user = User::factory()->create([
            'username' => 'api_mi_admin',
            'password' => Hash::make('123456'),
            'request_token' => (string) Str::uuid(),
            'pass_mobile' => '123456',
        ]);
        $user->assignRole('superadmin');
        return $user;
    }

    private function makeUnit(string $type = 'Light'): Unit
    {
        return Unit::create([
            'type' => $type,
            'vehicle_no' => 'TRK-' . Str::random(4),
            'status' => 'active',
        ]);
    }

    public function test_mechanical_inspections_require_authentication(): void
    {
        $this->getJson('/api/mechanical-inspections')->assertStatus(401);
        $this->getJson('/api/mechanical-inspection-options')->assertStatus(401);
    }

    public function test_store_creates_mechanical_inspection_with_details(): void
    {
        $user = $this->makeAdmin();
        $unit = $this->makeUnit('Light');
        $token = $user->createToken('test')->plainTextToken;

        $response = $this->withToken($token)->postJson('/api/mechanical-inspections', [
            'unit_id' => $unit->id,
            'date' => '2026-12-24',
            'inspector' => 'Andi',
            'details' => [
                ['inspection_group' => 'Engine', 'inspection_item' => 'Kebocoran Oli', 'check' => 0, 'remarks' => 'OK'],
                ['inspection_group' => 'Brake', 'inspection_item' => 'Air Dryer', 'check' => 1, 'remarks' => 'Ganti', 'inspected_by' => 'Andi'],
            ],
        ]);

        file_put_contents(__DIR__ . '/debug-output.txt', $response->getContent());
        $response->assertStatus(201)->assertJson(['success' => true]);

        $inspection = Mechanical_inspection::where('unit_id', $unit->id)->first();
        $this->assertNotNull($inspection);
        $this->assertSame('API', $inspection->input_method);
        $this->assertCount(2, $inspection->mechanical_inspection_detail);
    }

    public function test_store_requires_inspector(): void
    {
        $user = $this->makeAdmin();
        $unit = $this->makeUnit('Light');
        $token = $user->createToken('test')->plainTextToken;

        $response = $this->withToken($token)->postJson('/api/mechanical-inspections', [
            'unit_id' => $unit->id,
            'date' => '2026-12-24',
        ]);

        $response->assertStatus(400)->assertJson(['success' => false]);
        $this->assertDatabaseCount('mechanical_inspections', 0);
    }

    public function test_show_returns_mechanical_inspection(): void
    {
        $user = $this->makeAdmin();
        $unit = $this->makeUnit('Light');
        $token = $user->createToken('test')->plainTextToken;

        $inspection = Mechanical_inspection::create([
            'unit_id' => $unit->id,
            'date' => '2026-12-24',
            'inspector' => 'Andi',
            'input_method' => 'API',
        ]);

        $response = $this->withToken($token)->getJson('/api/mechanical-inspections/' . $inspection->id);

        $response->assertStatus(200)
            ->assertJson(['success' => true])
            ->assertJsonPath('data.id', $inspection->id);
    }

    public function test_update_modifies_mechanical_inspection(): void
    {
        $user = $this->makeAdmin();
        $unit = $this->makeUnit('Light');
        $token = $user->createToken('test')->plainTextToken;

        $inspection = Mechanical_inspection::create([
            'unit_id' => $unit->id,
            'date' => '2026-12-24',
            'inspector' => 'Andi',
            'input_method' => 'API',
        ]);

        $response = $this->withToken($token)->putJson('/api/mechanical-inspections/' . $inspection->id, [
            'unit_id' => $unit->id,
            'date' => '2026-12-24',
            'inspector' => 'Siti',
            'details' => [
                ['inspection_group' => 'Engine', 'inspection_item' => 'Kebocoran Oli', 'check' => 0, 'remarks' => 'OK'],
            ],
        ]);

        $response->assertStatus(200)->assertJson(['success' => true]);
        $this->assertDatabaseHas('mechanical_inspections', ['id' => $inspection->id, 'inspector' => 'Siti']);
        $this->assertCount(1, $inspection->fresh()->mechanical_inspection_detail);
    }

    public function test_destroy_removes_mechanical_inspection(): void
    {
        $user = $this->makeAdmin();
        $unit = $this->makeUnit('Light');
        $token = $user->createToken('test')->plainTextToken;

        $inspection = Mechanical_inspection::create([
            'unit_id' => $unit->id,
            'date' => '2026-12-24',
            'inspector' => 'Andi',
            'input_method' => 'API',
        ]);
        $inspection->mechanical_inspection_detail()->create([
            'request_token' => $inspection->request_token,
            'inspection_group' => 'Engine',
            'inspection_item' => 'Kebocoran Oli',
            'check' => 0,
        ]);

        $response = $this->withToken($token)->deleteJson('/api/mechanical-inspections/' . $inspection->id);

        $response->assertStatus(200)->assertJson(['success' => true]);
        $this->assertSoftDeleted('mechanical_inspections', ['id' => $inspection->id]);
    }

    public function test_options_returns_master_data(): void
    {
        $user = $this->makeAdmin();
        $unit = $this->makeUnit('Fuel Truck');
        $token = $user->createToken('test')->plainTextToken;

        $response = $this->withToken($token)->getJson('/api/mechanical-inspection-options');

        $response->assertStatus(200)
            ->assertJson(['success' => true])
            ->assertJsonPath('data.units.0.id', $unit->id)
            ->assertJsonStructure(['data' => ['inspection_items']]);
    }

    public function test_store_with_same_request_token_is_idempotent(): void
    {
        $user = $this->makeAdmin();
        $unit = $this->makeUnit('Light');
        $token = $user->createToken('test')->plainTextToken;
        $requestToken = (string) Str::uuid();
        $payload = [
            'request_token' => $requestToken,
            'unit_id' => $unit->id,
            'date' => '2026-12-24',
            'inspector' => 'Andi',
            'details' => [
                ['inspection_group' => 'Engine', 'inspection_item' => 'Kebocoran Oli', 'check' => 0],
            ],
        ];

        $first = $this->withToken($token)->postJson('/api/mechanical-inspections', $payload);
        $second = $this->withToken($token)->postJson('/api/mechanical-inspections', $payload);

        $first->assertStatus(201)->assertJson(['success' => true]);
        $second->assertStatus(200)->assertJson(['success' => true]);

        $this->assertDatabaseCount('mechanical_inspections', 1);
        $this->assertSame($first->json('data.id'), $second->json('data.id'));
    }

    public function test_index_filters_by_unit(): void
    {
        $user = $this->makeAdmin();
        $unit = $this->makeUnit('Light');
        $other = $this->makeUnit('Light');
        $token = $user->createToken('test')->plainTextToken;

        Mechanical_inspection::create(['unit_id' => $unit->id, 'date' => '2026-12-24', 'inspector' => 'Andi']);
        Mechanical_inspection::create(['unit_id' => $other->id, 'date' => '2026-12-24', 'inspector' => 'Siti']);

        $response = $this->withToken($token)->getJson('/api/mechanical-inspections?unit_id=' . $unit->id);

        $response->assertStatus(200)
            ->assertJson(['success' => true])
            ->assertJsonCount(1, 'data');
    }
}
