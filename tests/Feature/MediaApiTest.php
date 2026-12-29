<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Tymon\JWTAuth\Facades\JWTAuth;
use Tests\TestCase;

class MediaApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Auth::forgetGuards();
    }

    public function test_public_catalog_and_creator_studio_media_crud_work(): void
    {
        $creatorHeaders = $this->bearerHeaders($this->userWithRole('creator'));
        $payload = $this->mediaPayload('The Clockwork Fable');

        $created = $this->postJson('/api/creator/studio/media', $payload, $creatorHeaders)
            ->assertCreated()
            ->assertJsonPath('data.title', 'The Clockwork Fable')
            ->assertJsonPath('data.users', []);

        $mediaId = $created->json('data.id');

        $this->getJson("/api/creator/studio/media/{$mediaId}", $creatorHeaders)
            ->assertOk()
            ->assertJsonPath('data.id', $mediaId);

        $this->getJson('/api/media?search=Clockwork')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $mediaId);

        $this->getJson("/api/media/{$mediaId}")
            ->assertOk()
            ->assertJsonPath('data.id', $mediaId)
            ->assertJsonPath('data.users', []);

        $this->patchJson("/api/creator/studio/media/{$mediaId}", [
            'title' => 'The Clockwork Fable: Revised',
        ], $creatorHeaders)->assertOk()
            ->assertJsonPath('data.title', 'The Clockwork Fable: Revised');

        $this->deleteJson("/api/creator/studio/media/{$mediaId}", [], $creatorHeaders)
            ->assertNoContent();
        $this->getJson("/api/media/{$mediaId}")->assertNotFound();
    }

    public function test_invalid_and_duplicate_media_titles_return_json_422(): void
    {
        $creatorHeaders = $this->bearerHeaders($this->userWithRole('creator'));

        $this->postJson('/api/creator/studio/media', [
            'category' => 'Anime',
            'genre' => 'Fantasy',
            'synopsis' => 'A required title is missing.',
            'release_year' => 2025,
        ], $creatorHeaders)->assertUnprocessable()
            ->assertJsonValidationErrors(['title']);

        $payload = $this->mediaPayload('Unique Demo Title');
        $this->postJson('/api/creator/studio/media', $payload, $creatorHeaders)->assertCreated();

        $this->postJson('/api/creator/studio/media', $payload, $creatorHeaders)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['title']);
    }

    public function test_only_creator_role_can_access_creator_studio(): void
    {
        $userHeaders = $this->bearerHeaders($this->userWithRole('user'));

        $this->getJson('/api/creator/studio/media', $userHeaders)->assertForbidden();
        $this->postJson('/api/creator/studio/media', $this->mediaPayload('Blocked User Write'), $userHeaders)
            ->assertForbidden();
    }

    public function test_creator_role_can_access_creator_studio(): void
    {
        $creatorHeaders = $this->bearerHeaders($this->userWithRole('creator'));

        $this->getJson('/api/creator/studio/media', $creatorHeaders)->assertOk();
    }

    public function test_user_can_manage_only_their_own_collection(): void
    {
        $user = $this->userWithRole('user');
        $otherUser = $this->userWithRole('user');
        $userHeaders = $this->bearerHeaders($user);
        $media = Media::create($this->mediaPayload('Collection Test Media'));

        $this->getJson("/api/users/{$user->id}/collection", $userHeaders)
            ->assertOk()
            ->assertJsonPath('data.media', []);

        $this->postJson("/api/users/{$user->id}/collection/{$media->id}", [], $userHeaders)
            ->assertCreated()
            ->assertJsonPath('data.media.0.id', $media->id)
            ->assertJsonPath('data.media.0.title', 'Collection Test Media');

        $this->getJson("/api/users/{$otherUser->id}/collection", $userHeaders)->assertForbidden();

        $this->getJson("/api/users/{$user->id}/collection", $userHeaders)
            ->assertOk()
            ->assertJsonPath('data.media.0.id', $media->id);

        $this->deleteJson("/api/users/{$user->id}/collection/{$media->id}", [], $userHeaders)
            ->assertOk()
            ->assertJsonPath('data.media', []);
    }

    public function test_missing_media_and_user_return_json_404(): void
    {
        $user = $this->userWithRole('user');
        $this->getJson("/api/users/{$user->id}/collection")->assertUnauthorized();
        $userHeaders = $this->bearerHeaders($user);

        $this->getJson('/api/media/999999')->assertNotFound();
        $this->getJson('/api/users/999999/collection', $userHeaders)->assertNotFound();
    }

    public function test_jwt_register_login_profile_and_logout_flow(): void
    {
        $payload = [
            'name' => 'Registered Demo User',
            'email' => 'registered-demo@example.test',
            'password' => 'DemoPass123!',
            'password_confirmation' => 'DemoPass123!',
            'role' => 'creator',
        ];

        $registered = $this->postJson('/api/auth/register', $payload)->assertCreated();
        $this->assertDatabaseHas('users', ['email' => $payload['email'], 'role' => 'user']);
        $this->assertSame('user', $registered->json('data.role'));

        $login = $this->postJson('/api/auth/login', [
            'email' => $payload['email'],
            'password' => $payload['password'],
        ])->assertOk()
            ->assertJsonPath('data.role', 'user')
            ->assertJsonPath('token_type', 'Bearer');

        $token = $login->json('access_token');
        $headers = ['Authorization' => 'Bearer '.$token];

        $this->getJson('/api/me', $headers)
            ->assertOk()
            ->assertJsonPath('data.email', $payload['email']);

        $this->postJson('/api/auth/logout', [], $headers)->assertOk();
        Auth::forgetGuards();
        $this->getJson('/api/me', $headers)->assertUnauthorized();

        $this->postJson('/api/auth/login', [
            'email' => $payload['email'],
            'password' => 'wrong-password',
        ])->assertUnauthorized();
    }

    public function test_cover_upload_checks_file_type_and_size_and_serves_a_public_url(): void
    {
        Storage::fake('public');

        $creatorHeaders = $this->bearerHeaders($this->userWithRole('creator'));
        $media = Media::create($this->mediaPayload('Cover Upload Test'));
        $uploadUrl = "/api/creator/studio/media/{$media->id}/cover";

        $this->post($uploadUrl, [
            'cover' => UploadedFile::fake()->createWithContent('notes.txt', 'not an image'),
        ], ['Accept' => 'application/json'] + $creatorHeaders)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['cover']);

        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADUlEQVR4nGP4z8AAAAMBAQDJ/pLvAAAAAElFTkSuQmCC');
        $largePng = $png.str_repeat('A', 2 * 1024 * 1024);
        $this->post($uploadUrl, [
            'cover' => UploadedFile::fake()->createWithContent('large.png', $largePng),
        ], ['Accept' => 'application/json'] + $creatorHeaders)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['cover']);

        $upload = $this->post($uploadUrl, [
            'cover' => UploadedFile::fake()->createWithContent('cover.png', $png),
        ], ['Accept' => 'application/json'] + $creatorHeaders)
            ->assertOk();

        $coverPath = $upload->json('data.cover_path');
        $this->assertStringStartsWith('covers/', $coverPath);
        Storage::disk('public')->assertExists($coverPath);

        $coverUrl = $upload->json('data.cover_url');
        $this->assertStringEndsWith("/api/media/{$media->id}/cover", $coverUrl);
        $this->get($coverUrl)->assertOk()->assertHeader('Content-Type', 'image/png');
    }

    /**
     * @return array<string, string>
     */
    private function bearerHeaders(User $user): array
    {
        $token = JWTAuth::fromUser($user);
        Auth::forgetGuards();

        return ['Authorization' => 'Bearer '.$token];
    }

    private function userWithRole(string $role): User
    {
        return User::factory()->create(['role' => $role]);
    }

    /**
     * @return array<string, mixed>
     */
    private function mediaPayload(string $title): array
    {
        return [
            'title' => $title,
            'category' => 'Anime',
            'genre' => 'Fantasy · Adventure',
            'synopsis' => 'A test story for the FlipPlay media API.',
            'release_year' => 2025,
        ];
    }
}
