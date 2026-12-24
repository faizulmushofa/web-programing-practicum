<?php

use App\Models\Media;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

/*
|--------------------------------------------------------------------------
| Helper: buat user dengan role tertentu
|--------------------------------------------------------------------------
| role_id tidak ada di $fillable, jadi gunakan forceFill (sama seperti seeder).
*/
function makeUser(string $role = 'user', array $overrides = []): User
{
    $roleId = Role::firstOrCreate(['name' => $role])->id;

    $user = User::create([
        'name' => $overrides['name'] ?? ucfirst($role),
        'email' => $overrides['email'] ?? ($role . '_' . uniqid() . '@example.com'),
        'password' => 'password123',
    ]);

    $user->forceFill(['role_id' => $roleId])->save();

    return $user->refresh();
}

function tokenFor(User $user): string
{
    return auth('api')->login($user);
}

beforeEach(function () {
    Storage::fake('public');
});

/*
|--------------------------------------------------------------------------
| A. AUTH — register / login / me / logout
|--------------------------------------------------------------------------
*/

it('registers a new user with role default user (A1)', function () {
    $res = $this->postJson('/api/auth/register', [
        'name' => 'New User',
        'email' => 'newuser@example.com',
        'password' => 'password123',
    ]);

    $res->assertStatus(201)->assertJsonPath('user.email', 'newuser@example.com');

    $user = User::where('email', 'newuser@example.com')->first();
    expect($user)->not->toBeNull();
    expect($user->role?->name)->toBe('user');
    expect(Hash::check('password123', $user->password))->toBeTrue();
});

it('allows registering as user or creator but rejects admin role (A3)', function () {
    $this->postJson('/api/auth/register', [
        'name' => 'New Creator',
        'email' => 'newcreator@example.com',
        'password' => 'password123',
        'role' => 'creator',
        'role_id' => 999,
    ])->assertStatus(201);

    expect(User::where('email', 'newcreator@example.com')->first()?->role?->name)->toBe('creator');

    $this->postJson('/api/auth/register', [
        'name' => 'Sneaky Admin',
        'email' => 'sneaky@example.com',
        'password' => 'password123',
        'role' => 'admin',
    ])->assertStatus(422)
        ->assertJsonValidationErrors('role');
});

it('rejects duplicate email on register (A2)', function () {
    makeUser('user', ['email' => 'dup@example.com']);

    $this->postJson('/api/auth/register', [
        'name' => 'Dup',
        'email' => 'dup@example.com',
        'password' => 'password123',
    ])->assertStatus(422)->assertJsonValidationErrors('email');
});

it('logs in with valid credentials and returns token (A4)', function () {
    makeUser('user', ['email' => 'login@example.com']);

    $res = $this->postJson('/api/auth/login', [
        'email' => 'login@example.com',
        'password' => 'password123',
    ]);

    $res->assertStatus(200)->assertJsonStructure(['message', 'user', 'token']);
    expect($res->json('token'))->not->toBeEmpty();
});

it('rejects login with wrong password (A5)', function () {
    makeUser('user', ['email' => 'wrong@example.com']);

    $this->postJson('/api/auth/login', [
        'email' => 'wrong@example.com',
        'password' => 'salahbanget',
    ])->assertStatus(401);
});

it('rejects login with empty body (A6)', function () {
    $this->postJson('/api/auth/login', [])->assertStatus(422);
});

it('returns authenticated user on /api/auth/me with token (A7)', function () {
    $user = makeUser('user', ['email' => 'me@example.com']);
    $token = tokenFor($user);

    $this->withHeader('Authorization', "Bearer {$token}")
        ->getJson('/api/auth/me')
        ->assertStatus(200)
        ->assertJsonPath('user.email', 'me@example.com');
});

it('rejects /api/auth/me without token (A8)', function () {
    $this->getJson('/api/auth/me')->assertStatus(401);
});

it('rejects /api/auth/me with garbage token (A9)', function () {
    $this->withHeader('Authorization', 'Bearer abc.def.ghi')
        ->getJson('/api/auth/me')
        ->assertStatus(401);
});

it('blacklists token after logout — cannot be reused (A10, A11)', function () {
    $user = makeUser('user', ['email' => 'logout@example.com']);
    $token = tokenFor($user);

    $this->withHeader('Authorization', "Bearer {$token}")
        ->postJson('/api/auth/logout')
        ->assertStatus(200);

    $this->withHeader('Authorization', "Bearer {$token}")
        ->getJson('/api/auth/me')
        ->assertStatus(401);
});

/*
|--------------------------------------------------------------------------
| B. RBAC — creator studio protected by auth:api + role:creator
|--------------------------------------------------------------------------
*/

it('rejects creator studio without token (R2)', function () {
    $this->getJson('/api/creator/contents')->assertStatus(401);
});

it('rejects creator studio for role user with 403 (R3)', function () {
    $token = tokenFor(makeUser('user'));

    $this->withHeader('Authorization', "Bearer {$token}")
        ->getJson('/api/creator/contents')
        ->assertStatus(403);
});

it('allows creator studio for role creator (R4)', function () {
    $token = tokenFor(makeUser('creator'));

    $this->withHeader('Authorization', "Bearer {$token}")
        ->getJson('/api/creator/contents')
        ->assertStatus(200);
});

/*
|--------------------------------------------------------------------------
| C. CREATOR STUDIO CRUD + FILE UPLOAD
|--------------------------------------------------------------------------
*/

it('creates content with thumbnail upload (C1, C2)', function () {
    $creator = makeUser('creator');
    $token = tokenFor($creator);

    $res = $this->withHeader('Authorization', "Bearer {$token}")
        ->post('/api/creator/contents', [
            'title' => 'Konten Baru',
            'description' => 'deskripsi',
            'thumbnail' => UploadedFile::fake()->image('cover.png', 100, 100),
        ], ['Accept' => 'application/json']);

    $res->assertStatus(201)
        ->assertJsonPath('data.title', 'Konten Baru');

    $media = Media::find($res->json('data.id'));
    expect($media->url_image)->toStartWith('thumbnails/');
    expect($res->json('data.url_image'))->toContain('/storage/thumbnails/');
    Storage::disk('public')->assertExists($media->url_image);

    expect($media->user_id)->toBe($creator->id);
});

it('rejects create content without title (C3)', function () {
    $token = tokenFor(makeUser('creator'));

    $this->withHeader('Authorization', "Bearer {$token}")
        ->post('/api/creator/contents', [
            'description' => 'tanpa judul',
        ], ['Accept' => 'application/json'])
        ->assertStatus(422)
        ->assertJsonValidationErrors('title');
});

it('rejects invalid thumbnail file type (C4)', function () {
    $token = tokenFor(makeUser('creator'));

    $this->withHeader('Authorization', "Bearer {$token}")
        ->post('/api/creator/contents', [
            'title' => 'Bad File',
            'thumbnail' => UploadedFile::fake()->create('doc.pdf', 100, 'application/pdf'),
        ], ['Accept' => 'application/json'])
        ->assertStatus(422)
        ->assertJsonValidationErrors('thumbnail');
});

it('rejects thumbnail larger than 10MB (C5)', function () {
    $token = tokenFor(makeUser('creator'));

    $this->withHeader('Authorization', "Bearer {$token}")
        ->post('/api/creator/contents', [
            'title' => 'Too Big',
            'thumbnail' => UploadedFile::fake()->image('big.png')->size(11000),
        ], ['Accept' => 'application/json'])
        ->assertStatus(422)
        ->assertJsonValidationErrors('thumbnail');
});

it('lists only own contents (C6)', function () {
    $creator = makeUser('creator');
    $other = makeUser('creator');

    Media::create(['user_id' => $creator->id, 'title' => 'Mine']);
    Media::create(['user_id' => $other->id, 'title' => 'Not Mine']);

    $res = $this->withHeader('Authorization', 'Bearer ' . tokenFor($creator))
        ->getJson('/api/creator/contents');

    $res->assertStatus(200);
    $titles = collect($res->json('data'))->pluck('title');
    expect($titles)->toContain('Mine')->not->toContain('Not Mine');
});

it('shows a content detail and 404 for missing (C7, C8)', function () {
    $creator = makeUser('creator');
    $media = Media::create(['user_id' => $creator->id, 'title' => 'Detail']);
    $token = tokenFor($creator);

    $this->withHeader('Authorization', "Bearer {$token}")
        ->getJson("/api/creator/contents/{$media->id}")
        ->assertStatus(200)
        ->assertJsonPath('data.title', 'Detail');

    $this->withHeader('Authorization', "Bearer {$token}")
        ->getJson('/api/creator/contents/99999')
        ->assertStatus(404);
});

it('updates content with a new thumbnail and deletes the old file (C9)', function () {
    $creator = makeUser('creator');
    $token = tokenFor($creator);

    // buat konten awal dengan thumbnail
    $create = $this->withHeader('Authorization', "Bearer {$token}")
        ->post('/api/creator/contents', [
            'title' => 'Awal',
            'thumbnail' => UploadedFile::fake()->image('old.png'),
        ], ['Accept' => 'application/json']);
    $id = $create->json('data.id');
    $oldPath = Media::find($id)->url_image;
    Storage::disk('public')->assertExists($oldPath);

    // update via POST + _method=PATCH (multipart) mengganti thumbnail
    $this->withHeader('Authorization', "Bearer {$token}")
        ->post("/api/creator/contents/{$id}", [
            '_method' => 'PATCH',
            'title' => 'Berubah',
            'thumbnail' => UploadedFile::fake()->image('new.png'),
        ], ['Accept' => 'application/json'])
        ->assertStatus(200)
        ->assertJsonPath('data.title', 'Berubah');

    Storage::disk('public')->assertMissing($oldPath);
});

it('updates content via PATCH raw json without file (C10)', function () {
    $creator = makeUser('creator');
    $media = Media::create(['user_id' => $creator->id, 'title' => 'Lama']);

    $this->withHeader('Authorization', 'Bearer ' . tokenFor($creator))
        ->patchJson("/api/creator/contents/{$media->id}", ['title' => 'Baru'])
        ->assertStatus(200)
        ->assertJsonPath('data.title', 'Baru');
});

it('deletes content and its thumbnail file (C11)', function () {
    $creator = makeUser('creator');
    $token = tokenFor($creator);

    $create = $this->withHeader('Authorization', "Bearer {$token}")
        ->post('/api/creator/contents', [
            'title' => 'Hapus',
            'thumbnail' => UploadedFile::fake()->image('del.png'),
        ], ['Accept' => 'application/json']);
    $id = $create->json('data.id');
    $path = Media::find($id)->url_image;

    $this->withHeader('Authorization', "Bearer {$token}")
        ->deleteJson("/api/creator/contents/{$id}")
        ->assertStatus(200);

    expect(Media::find($id))->toBeNull();
    Storage::disk('public')->assertMissing($path);
});

it('forbids a creator from modifying another creator content (ownership)', function () {
    $owner = makeUser('creator');
    $intruder = makeUser('creator');
    $media = Media::create(['user_id' => $owner->id, 'title' => 'Milik Owner']);

    $this->withHeader('Authorization', 'Bearer ' . tokenFor($intruder))
        ->patchJson("/api/creator/contents/{$media->id}", ['title' => 'Hijack'])
        ->assertStatus(403);
});

/*
|--------------------------------------------------------------------------
| C2. ADMIN — superuser: akses seluruh konten creator
|--------------------------------------------------------------------------
*/

it('lets admin see all creator contents, not the public catalog', function () {
    $admin = makeUser('admin');
    $c1 = makeUser('creator');
    $c2 = makeUser('creator');

    Media::create(['user_id' => $c1->id, 'title' => 'Konten C1']);
    Media::create(['user_id' => $c2->id, 'title' => 'Konten C2']);
    Media::create(['title' => 'Katalog Publik']); // user_id null

    $res = $this->withHeader('Authorization', 'Bearer ' . tokenFor($admin))
        ->getJson('/api/creator/contents');

    $res->assertStatus(200);
    $titles = collect($res->json('data'))->pluck('title');
    expect($titles)->toContain('Konten C1')
        ->toContain('Konten C2')
        ->not->toContain('Katalog Publik');
});

it('lets admin show, update and delete any creator content', function () {
    $admin = makeUser('admin');
    $creator = makeUser('creator');
    $media = Media::create(['user_id' => $creator->id, 'title' => 'Milik Creator']);
    $token = tokenFor($admin);

    $this->withHeader('Authorization', "Bearer {$token}")
        ->getJson("/api/creator/contents/{$media->id}")
        ->assertStatus(200)
        ->assertJsonPath('data.title', 'Milik Creator');

    $this->withHeader('Authorization', "Bearer {$token}")
        ->patchJson("/api/creator/contents/{$media->id}", ['title' => 'Diubah Admin'])
        ->assertStatus(200)
        ->assertJsonPath('data.title', 'Diubah Admin');

    $this->withHeader('Authorization', "Bearer {$token}")
        ->deleteJson("/api/creator/contents/{$media->id}")
        ->assertStatus(200);

    expect(Media::find($media->id))->toBeNull();
});

it('still forbids plain user role from creator studio (admin exists)', function () {
    $token = tokenFor(makeUser('user'));

    $this->withHeader('Authorization', "Bearer {$token}")
        ->getJson('/api/creator/contents')
        ->assertStatus(403);
});

/*
|--------------------------------------------------------------------------
| D. PUBLIC vs PROTECTED — fitur Modul 4 tetap berjalan
|--------------------------------------------------------------------------
*/

it('serves media catalog publicly (index/show)', function () {
    $media = Media::create(['title' => 'Public Anime']);

    $this->getJson('/api/media')->assertStatus(200);
    $this->getJson("/api/media/{$media->id}")->assertStatus(200);
});

it('protects media write operations for admin only', function () {
    $this->postJson('/api/media', ['title' => 'X'])->assertStatus(401);

    $this->withHeader('Authorization', 'Bearer ' . tokenFor(makeUser('user')))
        ->postJson('/api/media', ['title' => 'By User'])
        ->assertStatus(403);

    $this->withHeader('Authorization', 'Bearer ' . tokenFor(makeUser('creator')))
        ->postJson('/api/media', ['title' => 'By Creator'])
        ->assertStatus(403);

    $this->withHeader('Authorization', 'Bearer ' . tokenFor(makeUser('admin')))
        ->postJson('/api/media', ['title' => 'By Admin'])
        ->assertStatus(201);
});

it('restricts /api/users management to admin only', function () {
    $this->withHeader('Authorization', 'Bearer ' . tokenFor(makeUser('user')))
        ->getJson('/api/users')
        ->assertStatus(403);

    $this->withHeader('Authorization', 'Bearer ' . tokenFor(makeUser('creator')))
        ->getJson('/api/users')
        ->assertStatus(403);

    $this->withHeader('Authorization', 'Bearer ' . tokenFor(makeUser('admin')))
        ->getJson('/api/users')
        ->assertStatus(200);
});

it('forbids admin from accessing public catalog via creator studio', function () {
    $publicMedia = Media::create(['title' => 'Katalog Publik']);

    $this->withHeader('Authorization', 'Bearer ' . tokenFor(makeUser('admin')))
        ->getJson("/api/creator/contents/{$publicMedia->id}")
        ->assertStatus(404);
});

/*
|--------------------------------------------------------------------------
| E. BOOKMARK (tabel pivot media_user)
|--------------------------------------------------------------------------
*/

it('lists bookmarks of a user', function () {
    $user = makeUser('user');
    $media = Media::create(['title' => 'Bookmarked Anime']);
    $user->media()->attach($media->id);

    $token = tokenFor($user);

    $this->withHeader('Authorization', "Bearer {$token}")
        ->getJson("/api/users/{$user->id}/media")
        ->assertStatus(200)
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.title', 'Bookmarked Anime');
});

it('attaches a bookmark and rejects duplicates with 409', function () {
    $user = makeUser('user');
    $media = Media::create(['title' => 'Anime Baru']);
    $token = tokenFor($user);

    $this->withHeader('Authorization', "Bearer {$token}")
        ->postJson("/api/users/{$user->id}/media/{$media->id}")
        ->assertStatus(201);

    expect($user->media()->where('media_id', $media->id)->exists())->toBeTrue();

    $this->withHeader('Authorization', "Bearer {$token}")
        ->postJson("/api/users/{$user->id}/media/{$media->id}")
        ->assertStatus(409);
});

it('detaches a bookmark', function () {
    $user = makeUser('user');
    $media = Media::create(['title' => 'Anime Hapus']);
    $user->media()->attach($media->id);
    $token = tokenFor($user);

    $this->withHeader('Authorization', "Bearer {$token}")
        ->deleteJson("/api/users/{$user->id}/media/{$media->id}")
        ->assertStatus(200);

    expect($user->media()->where('media_id', $media->id)->exists())->toBeFalse();
});

it('requires authentication for bookmark endpoints', function () {
    $user = makeUser('user');

    $this->getJson("/api/users/{$user->id}/media")->assertStatus(401);
});

it('forbids users from accessing another user bookmarks while admin can', function () {
    $owner = makeUser('user');
    $other = makeUser('user');
    $admin = makeUser('admin');
    $media = Media::create(['title' => 'Private Bookmark']);
    $owner->media()->attach($media->id);

    $this->withHeader('Authorization', 'Bearer ' . tokenFor($other))
        ->getJson("/api/users/{$owner->id}/media")
        ->assertStatus(403);

    $this->withHeader('Authorization', 'Bearer ' . tokenFor($other))
        ->postJson("/api/users/{$owner->id}/media/{$media->id}")
        ->assertStatus(403);

    $this->withHeader('Authorization', 'Bearer ' . tokenFor($admin))
        ->getJson("/api/users/{$owner->id}/media")
        ->assertStatus(200);
});

it('rejects duplicate media title on create and update', function () {
    $creator = makeUser('creator');
    $token = tokenFor($creator);

    $first = Media::create(['user_id' => $creator->id, 'title' => 'Judul Unik']);
    $second = Media::create(['user_id' => $creator->id, 'title' => 'Judul Kedua']);

    $this->withHeader('Authorization', "Bearer {$token}")
        ->postJson('/api/creator/contents', ['title' => 'Judul Unik'])
        ->assertStatus(422)
        ->assertJsonValidationErrors('title');

    $this->withHeader('Authorization', "Bearer {$token}")
        ->patchJson("/api/creator/contents/{$second->id}", ['title' => 'Judul Unik'])
        ->assertStatus(422)
        ->assertJsonValidationErrors('title');

    // Update dengan judul sendiri tetap lolos
    $this->withHeader('Authorization', "Bearer {$token}")
        ->patchJson("/api/creator/contents/{$first->id}", ['title' => 'Judul Unik'])
        ->assertStatus(200);
});

it('rejects duplicate user email on admin user management', function () {
    $admin = makeUser('admin');
    $existing = makeUser('user', ['email' => 'ada@example.com']);
    $other = makeUser('user', ['email' => 'lain@example.com']);
    $token = tokenFor($admin);

    $this->withHeader('Authorization', "Bearer {$token}")
        ->postJson('/api/users', [
            'name' => 'Dup',
            'email' => 'ada@example.com',
            'password' => 'password123',
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('email');

    $this->withHeader('Authorization', "Bearer {$token}")
        ->patchJson("/api/users/{$other->id}", ['email' => 'ada@example.com'])
        ->assertStatus(422)
        ->assertJsonValidationErrors('email');

    // Update dengan email sendiri tetap lolos
    $this->withHeader('Authorization', "Bearer {$token}")
        ->patchJson("/api/users/{$existing->id}", ['email' => 'ada@example.com'])
        ->assertStatus(200);
});

it('unifies link and uploaded thumbnail in url_image and cleans up local file when replaced by link', function () {
    $creator = makeUser('creator');
    $token = tokenFor($creator);

    $create = $this->withHeader('Authorization', "Bearer {$token}")
        ->post('/api/creator/contents', [
            'title' => 'Unified Cover',
            'thumbnail' => UploadedFile::fake()->image('cover.png'),
        ], ['Accept' => 'application/json'])
        ->assertStatus(201);

    $id = $create->json('data.id');
    $localPath = Media::find($id)->url_image;
    expect($localPath)->toStartWith('thumbnails/');
    expect($create->json('data.url_image'))->toContain('/storage/thumbnails/');
    Storage::disk('public')->assertExists($localPath);

    // Ganti dengan link eksternal -> file lokal lama terhapus
    $update = $this->withHeader('Authorization', "Bearer {$token}")
        ->patchJson("/api/creator/contents/{$id}", [
            'url_image' => 'https://example.com/poster.jpg',
        ])
        ->assertStatus(200)
        ->assertJsonPath('data.url_image', 'https://example.com/poster.jpg');

    Storage::disk('public')->assertMissing($localPath);
});

it('restricts /api/roles read-only listing to admin and lets admin assign role_id to user', function () {
    $this->withHeader('Authorization', 'Bearer '.tokenFor(makeUser('user')))
        ->getJson('/api/roles')
        ->assertStatus(403);

    $this->withHeader('Authorization', 'Bearer '.tokenFor(makeUser('creator')))
        ->getJson('/api/roles')
        ->assertStatus(403);

    $adminToken = tokenFor(makeUser('admin'));

    $this->withHeader('Authorization', "Bearer {$adminToken}")
        ->getJson('/api/roles')
        ->assertStatus(200);

    $creatorRole = Role::where('name', 'creator')->firstOrFail();

    // Admin assign role creator ke user
    $targetUser = makeUser('user');
    $this->withHeader('Authorization', "Bearer {$adminToken}")
        ->patchJson("/api/users/{$targetUser->id}", ['role_id' => $creatorRole->id])
        ->assertStatus(200)
        ->assertJsonPath('data.role', 'creator');
});

it('returns CORS headers only for allowed frontend origins on /api/*', function () {
    $this->withHeaders([
        'Origin' => 'http://localhost:5173',
        'Access-Control-Request-Method' => 'GET',
    ])->options('/api/media')
        ->assertStatus(204)
        ->assertHeader('Access-Control-Allow-Origin', 'http://localhost:5173');

    $this->withHeaders([
        'Origin' => 'https://evil.example.com',
        'Access-Control-Request-Method' => 'GET',
    ])->options('/api/media')
        ->assertStatus(204)
        ->assertHeaderMissing('Access-Control-Allow-Origin');
});
