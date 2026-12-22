<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileControllerTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'username' => 'john',
            'request_token' => (string) \Illuminate\Support\Str::uuid(),
            'pass_mobile' => '123456',
            'sign_path' => null,
        ], $attributes));
    }

    /**
     * Test: update profil hanya mengganti name (tanpa password & sign).
     */
    public function test_update_profile_changes_name_only(): void
    {
        Storage::fake('public');
        $user = $this->makeUser();

        $response = $this->actingAs($user)->putJson(route('profile.update', $user->id), [
            'name' => 'John Updated',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'title' => 'Updated!',
            ]);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'John Updated',
        ]);
        // password tidak berubah
        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    /**
     * Test: update profil mengganti name dan password sekaligus.
     */
    public function test_update_profile_changes_name_and_password(): void
    {
        Storage::fake('public');
        $user = $this->makeUser();

        $response = $this->actingAs($user)->putJson(route('profile.update', $user->id), [
            'name' => 'John New',
            'password' => 'secretnew',
            'password_confirmation' => 'secretnew',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'title' => 'Updated!',
            ]);

        $fresh = $user->fresh();
        $this->assertSame('John New', $fresh->name);
        $this->assertTrue(Hash::check('secretnew', $fresh->password));
    }

    /**
     * Test: password tidak valid (min 6 & konfirmasi harus sama) ditolak.
     * Controller menangkap \Throwable dan mengembalikan 400 JSON (pola UserController).
     */
    public function test_update_profile_rejects_invalid_password(): void
    {
        Storage::fake('public');
        $user = $this->makeUser();

        $response = $this->actingAs($user)->putJson(route('profile.update', $user->id), [
            'name' => 'John',
            'password' => 'abc',
            'password_confirmation' => 'xyz',
        ]);

        $response->assertStatus(400)
            ->assertJson([
                'success' => false,
            ]);
        // data tidak berubah karena validasi gagal
        $this->assertDatabaseMissing('users', [
            'id' => $user->id,
            'name' => 'John',
        ]);
    }

    /**
     * Test: update profil dengan upload file sign baru.
     */
    public function test_update_profile_saves_new_sign_file(): void
    {
        Storage::fake('public');
        $user = $this->makeUser();

        $file = UploadedFile::fake()->image('sign.png', 50, 20);

        $response = $this->actingAs($user)->put(route('profile.update', $user->id), [
            'name' => 'John Signed',
            'sign_path' => $file,
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'title' => 'Updated!',
            ]);

        $fresh = $user->fresh();
        $this->assertNotNull($fresh->sign_path);
        $this->assertStringStartsWith('sign_path/', $fresh->sign_path);
        $this->assertStringEndsWith('.png', $fresh->sign_path);
        Storage::disk('public')->assertExists($fresh->sign_path);
    }

    /**
     * Test: update tanpa sign tidak menyentuh sign lama.
     */
    public function test_update_profile_keeps_existing_sign_when_no_upload(): void
    {
        Storage::fake('public');
        $oldPath = 'sign_path/old.png';
        $user = $this->makeUser(['sign_path' => $oldPath]);

        $response = $this->actingAs($user)->putJson(route('profile.update', $user->id), [
            'name' => 'John Keep Sign',
        ]);

        $response->assertStatus(200);
        $this->assertSame($oldPath, $user->fresh()->sign_path);
    }

    /**
     * Test: update user yang tidak ada -> 400 (controller catch Throwable, pola UserController).
     */
    public function test_update_returns_400_for_non_existent_user(): void
    {
        Storage::fake('public');
        $user = $this->makeUser();

        $response = $this->actingAs($user)->putJson(route('profile.update', 999999), [
            'name' => 'Ghost',
        ]);

        $response->assertStatus(400)
            ->assertJson([
                'success' => false,
            ]);
    }

    /**
     * Test: endpoint butuh autentikasi.
     */
    public function test_update_requires_authentication(): void
    {
        $user = $this->makeUser();

        $response = $this->putJson(route('profile.update', $user->id), [
            'name' => 'Nope',
        ]);

        $response->assertUnauthorized();
    }
}
