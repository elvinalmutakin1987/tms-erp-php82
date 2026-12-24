<?php

namespace Tests\Feature;

use App\Models\Daily_report;
use App\Models\Location;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DailyReportApiTest extends TestCase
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
            'username' => 'api_admin',
            'password' => Hash::make('123456'),
            'request_token' => (string) Str::uuid(),
            'pass_mobile' => '123456',
        ]);
        $user->assignRole('superadmin');
        return $user;
    }

    private function makeUnit(string $type = 'Non LCT'): Unit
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
    public function test_daily_reports_require_authentication(): void
    {
        $this->getJson('/api/daily-reports')->assertStatus(401);
    }

    /**
     * POST /api/login (email-only) menerbitkan token Sanctum.
     */
    public function test_login_issues_token(): void
    {
        $user = $this->makeAdmin();

        $response = $this->postJson('/api/login', [
            'email' => $user->email,
        ]);

        $response->assertStatus(200)
            ->assertJson(['success' => true])
            ->assertJsonPath('data.user.username', 'api_admin');

        $this->assertNotEmpty($response->json('data.token'));
    }

    /**
     * Login dengan email yang tidak terdaftar -> 404.
     */
    public function test_login_rejects_unknown_email(): void
    {
        $this->makeAdmin();

        $response = $this->postJson('/api/login', [
            'email' => 'nobody@example.com',
        ]);

        $response->assertStatus(404)
            ->assertJson(['success' => false]);
    }

    /**
     * Login tanpa email -> 400 (gagal validasi).
     */
    public function test_login_requires_email(): void
    {
        $response = $this->postJson('/api/login', []);

        $response->assertStatus(400)
            ->assertJson(['success' => false]);
    }

    /**
     * POST /api/daily-reports membuat report + detail.
     */
    public function test_store_creates_daily_report_with_details(): void
    {
        $user = $this->makeAdmin();
        $unit = $this->makeUnit('Non LCT');
        $token = $user->createToken('test')->plainTextToken;

        $response = $this->withToken($token)->postJson('/api/daily-reports', [
            'unit_id' => $unit->id,
            'date' => '2026-12-23',
            'km_start' => 100,
            'km_finish' => 180,
            'km_total' => 80,
            'operator' => 'Budi',
            'service_type' => 'Transportation',
            'details' => [
                [
                    'unit_id' => $unit->id,
                    'item' => 'Pasir',
                    'uom_1' => 'm3',
                    'value_1' => 12,
                    'uom_2' => 'ltr',
                    'value_2' => 5,
                ],
            ],
        ]);

        $response->assertStatus(201)
            ->assertJson(['success' => true]);

        $report = Daily_report::where('unit_id', $unit->id)->first();
        $this->assertNotNull($report);
        $this->assertSame('API', $report->input_method);
        $this->assertSame('Non LCT', $report->type);
        $this->assertCount(1, $report->daily_report_detail);
    }

    /**
     * Unit LCT: validasi km tidak wajib, durasi trip dihitung.
     */
    public function test_store_lct_unit_computes_trip_duration(): void
    {
        $user = $this->makeAdmin();
        $unit = $this->makeUnit('LCT');
        $token = $user->createToken('test')->plainTextToken;

        $response = $this->withToken($token)->postJson('/api/daily-reports', [
            'unit_id' => $unit->id,
            'date' => '2026-12-23',
            'trip_1_departed_at' => '08:00',
            'trip_1_berthing_at' => '12:30',
        ]);

        $response->assertStatus(201)->assertJson(['success' => true]);

        $report = Daily_report::where('unit_id', $unit->id)->first();
        $this->assertSame('LCT', $report->type);
        $this->assertSame('04:30:00', $report->duration_trip_1);
    }

    /**
     * Store non-LCT tanpa km -> gagal validasi (400, karena controller catch Throwable).
     */
    public function test_store_non_lct_requires_km_fields(): void
    {
        $user = $this->makeAdmin();
        $unit = $this->makeUnit('Non LCT');
        $token = $user->createToken('test')->plainTextToken;

        $response = $this->withToken($token)->postJson('/api/daily-reports', [
            'unit_id' => $unit->id,
            'date' => '2026-12-23',
        ]);

        $response->assertStatus(400)
            ->assertJson(['success' => false]);
        $this->assertDatabaseCount('daily_reports', 0);
    }

    /**
     * GET /api/daily-reports/{id} mengembalikan report + detail.
     */
    public function test_show_returns_daily_report(): void
    {
        $user = $this->makeAdmin();
        $unit = $this->makeUnit('Non LCT');
        $token = $user->createToken('test')->plainTextToken;

        $report = Daily_report::create([
            'unit_id' => $unit->id,
            'date' => '2026-12-23',
            'km_total' => 80,
            'type' => 'Non LCT',
            'input_method' => 'API',
        ]);

        $response = $this->withToken($token)->getJson('/api/daily-reports/' . $report->id);

        $response->assertStatus(200)
            ->assertJson(['success' => true])
            ->assertJsonPath('data.id', $report->id);
    }

    /**
     * PUT /api/daily-reports/{id} memperbarui report.
     */
    public function test_update_modifies_daily_report(): void
    {
        $user = $this->makeAdmin();
        $unit = $this->makeUnit('Non LCT');
        $token = $user->createToken('test')->plainTextToken;

        $report = Daily_report::create([
            'unit_id' => $unit->id,
            'date' => '2026-12-23',
            'km_total' => 80,
            'type' => 'Non LCT',
            'input_method' => 'API',
        ]);

        $response = $this->withToken($token)->putJson('/api/daily-reports/' . $report->id, [
            'unit_id' => $unit->id,
            'date' => '2026-12-23',
            'km_start' => 50,
            'km_finish' => 130,
            'km_total' => 80,
            'operator' => 'Siti',
        ]);

        $response->assertStatus(200)->assertJson(['success' => true]);
        $this->assertDatabaseHas('daily_reports', [
            'id' => $report->id,
            'operator' => 'Siti',
        ]);
    }

    /**
     * DELETE /api/daily-reports/{id} menghapus report + detail.
     */
    public function test_destroy_removes_daily_report(): void
    {
        $user = $this->makeAdmin();
        $unit = $this->makeUnit('Non LCT');
        $token = $user->createToken('test')->plainTextToken;

        $report = Daily_report::create([
            'unit_id' => $unit->id,
            'date' => '2026-12-23',
            'km_total' => 80,
            'type' => 'Non LCT',
            'input_method' => 'API',
        ]);
        $report->daily_report_detail()->create([
            'unit_id' => $unit->id,
            'item' => 'Pasir',
            'value_1' => 10,
        ]);

        $response = $this->withToken($token)->deleteJson('/api/daily-reports/' . $report->id);

        $response->assertStatus(200)->assertJson(['success' => true]);
        $this->assertSoftDeleted('daily_reports', ['id' => $report->id]);
    }

    /**
     * GET /api/daily-report-options mengembalikan master data form input.
     */
    public function test_options_returns_master_data_for_input_form(): void
    {
        $user = $this->makeAdmin();
        $unit = $this->makeUnit('Non LCT');
        $token = $user->createToken('test')->plainTextToken;

        Location::create(['loc_type' => 'Project Location', 'name' => 'Sangatta']);
        Location::create(['loc_type' => 'Unit Location', 'name' => 'Bengalon']);

        $response = $this->withToken($token)->getJson('/api/daily-report-options');

        $response->assertStatus(200)
            ->assertJson(['success' => true])
            ->assertJsonPath('data.units.0.id', $unit->id)
            ->assertJsonPath('data.units.0.vehicle_no', $unit->vehicle_no)
            ->assertJsonCount(1, 'data.locations')
            ->assertJsonPath('data.locations.0.name', 'Sangatta')
            ->assertJsonPath('data.service_types.0', 'Transportation')
            ->assertJsonPath('data.shifts.0', 'Day')
            ->assertJsonPath('data.refuel_types.0', 'KPC');
    }

    public function test_options_requires_authentication(): void
    {
        $this->getJson('/api/daily-report-options')->assertStatus(401);
    }

    /**
     * POST /api/daily-reports dengan request_token sama bersifat idempoten
     * agar sinkronisasi ulang dari aplikasi tidak membuat data ganda.
     */
    public function test_store_with_same_request_token_does_not_duplicate_report(): void
    {
        $user = $this->makeAdmin();
        $unit = $this->makeUnit('Non LCT');
        $token = $user->createToken('test')->plainTextToken;
        $requestToken = (string) Str::uuid();
        $payload = [
            'request_token' => $requestToken,
            'unit_id' => $unit->id,
            'date' => '2026-12-23',
            'km_start' => 100,
            'km_finish' => 180,
            'km_total' => 80,
            'operator' => 'Budi',
            'details' => [
                [
                    'unit_id' => $unit->id,
                    'item' => 'Pasir',
                    'uom_1' => 'm3',
                    'value_1' => 12,
                ],
            ],
        ];

        $first = $this->withToken($token)->postJson('/api/daily-reports', $payload);
        $second = $this->withToken($token)->postJson('/api/daily-reports', $payload);

        $first->assertStatus(201)->assertJson(['success' => true]);
        $second->assertStatus(200)->assertJson(['success' => true]);

        $this->assertDatabaseCount('daily_reports', 1);
        $this->assertDatabaseCount('daily_report_details', 1);
        $this->assertSame($first->json('data.id'), $second->json('data.id'));
        $this->assertDatabaseHas('daily_reports', [
            'request_token' => $requestToken,
            'input_method' => 'API',
        ]);
    }

    /**
     * GET /api/daily-reports (index) dengan filter unit.
     */
    public function test_index_filters_by_unit(): void
    {
        $user = $this->makeAdmin();
        $unit = $this->makeUnit('Non LCT');
        $other = $this->makeUnit('Non LCT');
        $token = $user->createToken('test')->plainTextToken;

        Daily_report::create(['unit_id' => $unit->id, 'date' => '2026-12-23', 'km_total' => 10, 'type' => 'Non LCT']);
        Daily_report::create(['unit_id' => $other->id, 'date' => '2026-12-23', 'km_total' => 20, 'type' => 'Non LCT']);

        $response = $this->withToken($token)->getJson('/api/daily-reports?unit_id=' . $unit->id);

        $response->assertStatus(200)
            ->assertJson(['success' => true])
            ->assertJsonCount(1, 'data');
    }
}
