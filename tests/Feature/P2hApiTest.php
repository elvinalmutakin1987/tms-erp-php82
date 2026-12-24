<?php

namespace Tests\Feature;

use App\Models\P2h;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class P2hApiTest extends TestCase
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
            'username' => 'api_p2h_admin',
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

    /**
     * Tanpa token -> tidak authorized.
     */
    public function test_p2hs_require_authentication(): void
    {
        $this->getJson('/api/p2hs')->assertStatus(401);
        $this->getJson('/api/p2h-options')->assertStatus(401);
    }

    /**
     * POST /api/p2hs membuat P2H + detail inspeksi.
     */
    public function test_store_creates_p2h_with_details(): void
    {
        $user = $this->makeAdmin();
        $unit = $this->makeUnit('Light');
        $token = $user->createToken('test')->plainTextToken;

        $response = $this->withToken($token)->postJson('/api/p2hs', [
            'unit_id' => $unit->id,
            'date' => '2026-12-24',
            'shift' => 'Day',
            'driver' => 'Budi',
            'km_start' => 1000,
            'km_finish' => 1080,
            'details' => [
                [
                    'inspection_group' => 'Inspection Item',
                    'inspection_item' => 'Kondisi kemudi / Steering Condition',
                    'check' => 0,
                    'defect_listed' => null,
                    'action_taken' => null,
                ],
                [
                    'inspection_group' => 'Inspection Item',
                    'inspection_item' => 'Kondisi ban / Tire Condition',
                    'check' => 1,
                    'defect_listed' => 'Ban kempes',
                    'action_taken' => 'Isi udara',
                ],
            ],
        ]);

        $response->assertStatus(201)->assertJson(['success' => true]);

        $p2h = P2h::where('unit_id', $unit->id)->first();
        $this->assertNotNull($p2h);
        $this->assertSame('API', $p2h->input_method);
        $this->assertCount(2, $p2h->p2h_detail);
    }

    /**
     * Store tanpa driver -> gagal validasi (400, karena controller catch Throwable).
     */
    public function test_store_requires_driver(): void
    {
        $user = $this->makeAdmin();
        $unit = $this->makeUnit('Light');
        $token = $user->createToken('test')->plainTextToken;

        $response = $this->withToken($token)->postJson('/api/p2hs', [
            'unit_id' => $unit->id,
            'date' => '2026-12-24',
            'shift' => 'Day',
        ]);

        $response->assertStatus(400)->assertJson(['success' => false]);
        $this->assertDatabaseCount('p2hs', 0);
    }

    /**
     * GET /api/p2hs/{id} mengembalikan P2H + detail.
     */
    public function test_show_returns_p2h(): void
    {
        $user = $this->makeAdmin();
        $unit = $this->makeUnit('Light');
        $token = $user->createToken('test')->plainTextToken;

        $p2h = P2h::create([
            'unit_id' => $unit->id,
            'date' => '2026-12-24',
            'driver' => 'Budi',
            'input_method' => 'API',
        ]);

        $response = $this->withToken($token)->getJson('/api/p2hs/' . $p2h->id);

        $response->assertStatus(200)
            ->assertJson(['success' => true])
            ->assertJsonPath('data.id', $p2h->id);
    }

    /**
     * GET /api/p2hs/{id} -> 404 untuk data yang tidak ada.
     */
    public function test_show_returns_404_for_missing_p2h(): void
    {
        $user = $this->makeAdmin();
        $token = $user->createToken('test')->plainTextToken;

        $this->withToken($token)->getJson('/api/p2hs/9999')->assertStatus(404);
    }

    /**
     * PUT /api/p2hs/{id} memperbarui P2H.
     */
    public function test_update_modifies_p2h(): void
    {
        $user = $this->makeAdmin();
        $unit = $this->makeUnit('Light');
        $token = $user->createToken('test')->plainTextToken;

        $p2h = P2h::create([
            'unit_id' => $unit->id,
            'date' => '2026-12-24',
            'driver' => 'Budi',
            'input_method' => 'API',
        ]);

        $response = $this->withToken($token)->putJson('/api/p2hs/' . $p2h->id, [
            'unit_id' => $unit->id,
            'date' => '2026-12-24',
            'driver' => 'Siti',
            'km_start' => 1000,
            'km_finish' => 1090,
            'details' => [
                [
                    'inspection_group' => 'Inspection Item',
                    'inspection_item' => 'Klakson / horn',
                    'check' => 0,
                ],
            ],
        ]);

        $response->assertStatus(200)->assertJson(['success' => true]);
        $this->assertDatabaseHas('p2hs', [
            'id' => $p2h->id,
            'driver' => 'Siti',
        ]);
        $this->assertCount(1, $p2h->fresh()->p2h_detail);
    }

    /**
     * DELETE /api/p2hs/{id} menghapus P2H + detail.
     */
    public function test_destroy_removes_p2h(): void
    {
        $user = $this->makeAdmin();
        $unit = $this->makeUnit('Light');
        $token = $user->createToken('test')->plainTextToken;

        $p2h = P2h::create([
            'unit_id' => $unit->id,
            'date' => '2026-12-24',
            'driver' => 'Budi',
            'input_method' => 'API',
        ]);
        $p2h->p2h_detail()->create([
            'request_token' => $p2h->request_token,
            'inspection_group' => 'Inspection Item',
            'inspection_item' => 'Klakson / horn',
            'check' => 0,
        ]);

        $response = $this->withToken($token)->deleteJson('/api/p2hs/' . $p2h->id);

        $response->assertStatus(200)->assertJson(['success' => true]);
        $this->assertSoftDeleted('p2hs', ['id' => $p2h->id]);
    }

    /**
     * GET /api/p2h-options mengembalikan master data form input.
     */
    public function test_options_returns_master_data_for_input_form(): void
    {
        $user = $this->makeAdmin();
        $unit = $this->makeUnit('Fuel Truck');
        $token = $user->createToken('test')->plainTextToken;

        $response = $this->withToken($token)->getJson('/api/p2h-options');

        $response->assertStatus(200)
            ->assertJson(['success' => true])
            ->assertJsonPath('data.units.0.id', $unit->id)
            ->assertJsonPath('data.units.0.vehicle_no', $unit->vehicle_no)
            ->assertJsonPath('data.shifts.0', 'Day')
            ->assertJsonCount(1, 'data.units')
            ->assertJsonStructure([
                'data' => ['inspection_items'],
            ]);
    }

    /**
     * POST /api/p2hs dengan request_token sama bersifat idempoten.
     */
    public function test_store_with_same_request_token_does_not_duplicate_p2h(): void
    {
        $user = $this->makeAdmin();
        $unit = $this->makeUnit('Light');
        $token = $user->createToken('test')->plainTextToken;
        $requestToken = (string) Str::uuid();
        $payload = [
            'request_token' => $requestToken,
            'unit_id' => $unit->id,
            'date' => '2026-12-24',
            'shift' => 'Day',
            'driver' => 'Budi',
            'details' => [
                [
                    'inspection_group' => 'Inspection Item',
                    'inspection_item' => 'Kondisi kemudi / Steering Condition',
                    'check' => 0,
                ],
            ],
        ];

        $first = $this->withToken($token)->postJson('/api/p2hs', $payload);
        $second = $this->withToken($token)->postJson('/api/p2hs', $payload);

        $first->assertStatus(201)->assertJson(['success' => true]);
        $second->assertStatus(200)->assertJson(['success' => true]);

        $this->assertDatabaseCount('p2hs', 1);
        $this->assertSame($first->json('data.id'), $second->json('data.id'));
        $this->assertDatabaseHas('p2hs', [
            'request_token' => $requestToken,
            'input_method' => 'API',
        ]);
    }

    /**
     * GET /api/p2hs (index) dengan filter unit.
     */
    public function test_index_filters_by_unit(): void
    {
        $user = $this->makeAdmin();
        $unit = $this->makeUnit('Light');
        $other = $this->makeUnit('Light');
        $token = $user->createToken('test')->plainTextToken;

        P2h::create(['unit_id' => $unit->id, 'date' => '2026-12-24', 'driver' => 'Budi']);
        P2h::create(['unit_id' => $other->id, 'date' => '2026-12-24', 'driver' => 'Siti']);

        $response = $this->withToken($token)->getJson('/api/p2hs?unit_id=' . $unit->id);

        $response->assertStatus(200)
            ->assertJson(['success' => true])
            ->assertJsonCount(1, 'data');
    }
}
