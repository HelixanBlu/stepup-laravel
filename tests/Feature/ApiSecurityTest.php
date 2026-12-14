<?php

use App\Models\Challenge;
use App\Models\Comment;
use App\Models\Reward;
use App\Models\Social;
use App\Models\User;

// ---------------------------------------------------------------------------
// Helpers
// ---------------------------------------------------------------------------

/**
 * @return array{user: User, token: string}
 */
function makeUser(array $overrides = []): array
{
    $user = User::factory()->create(array_merge(['role' => 'user', 'status' => 'active', 'poin' => 500], $overrides));
    $token = $user->createToken('test')->plainTextToken;

    return ['user' => $user, 'token' => $token];
}

/**
 * @return array{user: User, token: string}
 */
function makeAdmin(): array
{
    return makeUser(['role' => 'admin']);
}

function authHeader(string $token): array
{
    return ['Authorization' => "Bearer {$token}", 'Accept' => 'application/json'];
}

// ===========================================================================
// 1. Auth Endpoints
// ===========================================================================

describe('POST /api/register', function () {
    test('creates a user and returns a token', function () {
        $this->postJson('/api/register', [
            'name' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['data' => ['token', 'user' => ['id', 'name', 'email', 'role']]]);
    });

    test('returns 422 when email is already taken', function () {
        User::factory()->create(['email' => 'taken@example.com']);

        $this->postJson('/api/register', [
            'name' => 'Test',
            'email' => 'taken@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('success', false);
    });
});

describe('POST /api/login', function () {
    test('returns token on valid credentials', function () {
        $user = User::factory()->create(['password' => bcrypt('secret123'), 'status' => 'active']);

        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'secret123'])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['data' => ['token', 'user']]);
    });

    test('returns 401 on wrong password', function () {
        $user = User::factory()->create(['password' => bcrypt('correct')]);

        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'wrong'])
            ->assertUnauthorized()
            ->assertJsonPath('success', false);
    });

    test('returns 403 when account is inactive', function () {
        $user = User::factory()->create(['password' => bcrypt('pass123'), 'status' => 'inactive']);

        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'pass123'])
            ->assertForbidden()
            ->assertJsonPath('success', false);
    });
});

describe('POST /api/logout', function () {
    test('unauthenticated request returns 401 JSON', function () {
        $this->postJson('/api/logout')
            ->assertUnauthorized()
            ->assertJsonPath('success', false);
    });

    test('authenticated user can logout', function () {
        ['token' => $token] = makeUser();

        $this->postJson('/api/logout', [], authHeader($token))
            ->assertOk()
            ->assertJsonPath('success', true);
    });
});

// ===========================================================================
// 2. Unauthenticated → 401 on protected endpoints
// ===========================================================================

describe('Unauthenticated access is blocked', function () {
    test('POST /api/challenges returns 401', function () {
        $this->postJson('/api/challenges', [])->assertUnauthorized()->assertJsonPath('success', false);
    });

    test('POST /api/rewards returns 401', function () {
        $this->postJson('/api/rewards', [])->assertUnauthorized()->assertJsonPath('success', false);
    });

    test('POST /api/community returns 401', function () {
        $this->postJson('/api/community', [])->assertUnauthorized()->assertJsonPath('success', false);
    });

    test('POST /api/rewards/redeem returns 401', function () {
        $this->postJson('/api/rewards/redeem', [])->assertUnauthorized()->assertJsonPath('success', false);
    });

    test('GET /api/me returns 401', function () {
        $this->getJson('/api/me')->assertUnauthorized()->assertJsonPath('success', false);
    });
});

// ===========================================================================
// 3. Regular user → 403 on admin-only endpoints
// ===========================================================================

describe('Regular user blocked from admin endpoints', function () {
    test('POST /api/challenges returns 403', function () {
        ['token' => $token] = makeUser();

        $this->postJson('/api/challenges', [
            'title' => 'Test',
            'challenge_type' => 'steps',
            'goal_type' => 'steps',
            'goal_value' => 1000,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDay()->toDateString(),
        ], authHeader($token))
            ->assertForbidden()
            ->assertJsonPath('success', false);
    });

    test('POST /api/rewards returns 403', function () {
        ['token' => $token] = makeUser();

        $this->postJson('/api/rewards', [
            'name_reward' => 'Test Reward',
            'description' => 'Desc',
            'poin' => 100,
        ], authHeader($token))
            ->assertForbidden()
            ->assertJsonPath('success', false);
    });

    test('GET /api/users returns 403', function () {
        ['token' => $token] = makeUser();

        $this->getJson('/api/users', authHeader($token))
            ->assertForbidden()
            ->assertJsonPath('success', false);
    });

    test('DELETE /api/users/{id} returns 403 for regular user', function () {
        ['token' => $token] = makeUser();
        $other = User::factory()->create();

        $this->deleteJson("/api/users/{$other->user_id}", [], authHeader($token))
            ->assertForbidden()
            ->assertJsonPath('success', false);
    });
});

// ===========================================================================
// 4. Ownership checks — user cannot touch other user's data
// ===========================================================================

describe('Ownership checks on community posts', function () {
    test('user cannot update another user\'s post', function () {
        ['user' => $owner] = makeUser();
        ['token' => $attackerToken] = makeUser();

        $post = Social::create([
            'user_id' => $owner->user_id,
            'deskripsi' => 'Original post',
        ]);

        $this->putJson("/api/community/{$post->social_id}", ['deskripsi' => 'Hacked'], authHeader($attackerToken))
            ->assertForbidden()
            ->assertJsonPath('success', false);
    });

    test('user cannot delete another user\'s post', function () {
        ['user' => $owner] = makeUser();
        ['token' => $attackerToken] = makeUser();

        $post = Social::create(['user_id' => $owner->user_id, 'deskripsi' => 'Post']);

        $this->deleteJson("/api/community/{$post->social_id}", [], authHeader($attackerToken))
            ->assertForbidden()
            ->assertJsonPath('success', false);
    });

    test('user cannot delete another user\'s comment', function () {
        ['user' => $owner] = makeUser();
        ['token' => $attackerToken] = makeUser();

        $post = Social::create(['user_id' => $owner->user_id, 'deskripsi' => 'Post']);
        $comment = Comment::create([
            'social_id' => $post->social_id,
            'user_id' => $owner->user_id,
            'komentar' => 'Komentar orang lain',
        ]);

        $this->deleteJson("/api/community/comments/{$comment->comment_id}", [], authHeader($attackerToken))
            ->assertForbidden()
            ->assertJsonPath('success', false);
    });

    test('post owner can delete their own post', function () {
        ['user' => $owner, 'token' => $token] = makeUser();

        $post = Social::create(['user_id' => $owner->user_id, 'deskripsi' => 'My Post']);

        $this->deleteJson("/api/community/{$post->social_id}", [], authHeader($token))
            ->assertOk()
            ->assertJsonPath('success', true);
    });

    test('admin can delete any post', function () {
        ['user' => $owner] = makeUser();
        ['token' => $adminToken] = makeAdmin();

        $post = Social::create(['user_id' => $owner->user_id, 'deskripsi' => 'Post']);

        $this->deleteJson("/api/community/{$post->social_id}", [], authHeader($adminToken))
            ->assertOk()
            ->assertJsonPath('success', true);
    });
});

// ===========================================================================
// 5. Ownership checks — profile endpoints
// ===========================================================================

describe('Profile ownership checks', function () {
    test('user cannot view another user\'s profile', function () {
        ['token' => $token] = makeUser();
        $other = User::factory()->create();

        $this->getJson("/api/profile/get/{$other->user_id}", authHeader($token))
            ->assertForbidden()
            ->assertJsonPath('success', false);
    });

    test('user can view own profile', function () {
        ['user' => $user, 'token' => $token] = makeUser();

        $this->getJson("/api/profile/get/{$user->user_id}", authHeader($token))
            ->assertOk()
            ->assertJsonPath('success', true);
    });

    test('user cannot change another user\'s password', function () {
        ['token' => $token] = makeUser();
        $other = User::factory()->create();

        $this->putJson("/api/profile/update_password/{$other->user_id}", [
            'current_password' => 'any',
            'password' => 'newpass123',
            'password_confirmation' => 'newpass123',
        ], authHeader($token))
            ->assertForbidden()
            ->assertJsonPath('success', false);
    });
});

// ===========================================================================
// 6. Redemption history ownership
// ===========================================================================

describe('Redemption history ownership', function () {
    test('user cannot view another user\'s redemption history', function () {
        ['token' => $token] = makeUser();
        $other = User::factory()->create();

        $this->getJson("/api/users/{$other->user_id}/redemptions", authHeader($token))
            ->assertForbidden()
            ->assertJsonPath('success', false);
    });

    test('user can view own redemption history', function () {
        ['user' => $user, 'token' => $token] = makeUser();

        $this->getJson("/api/users/{$user->user_id}/redemptions", authHeader($token))
            ->assertOk()
            ->assertJsonPath('success', true);
    });
});

// ===========================================================================
// 7. Admin self-delete prevention
// ===========================================================================

describe('Admin cannot delete own account', function () {
    test('DELETE /api/users/{own_id} returns 422', function () {
        ['user' => $admin, 'token' => $token] = makeAdmin();

        $this->deleteJson("/api/users/{$admin->user_id}", [], authHeader($token))
            ->assertUnprocessable()
            ->assertJsonPath('success', false);
    });
});

// ===========================================================================
// 8. Happy path — Challenge join & log progress
// ===========================================================================

describe('Challenge join and log progress happy path', function () {
    test('authenticated user can join a challenge', function () {
        ['token' => $token] = makeUser();

        $challenge = Challenge::create([
            'title' => 'Test Challenge',
            'challenge_type' => 'steps',
            'goal_type' => 'steps',
            'goal_value' => 1000,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(7)->toDateString(),
            'status' => 'active',
        ]);

        $this->postJson("/api/challenges/{$challenge->challenge_id}/join", [], authHeader($token))
            ->assertCreated()
            ->assertJsonPath('success', true);
    });

    test('duplicate join returns 409', function () {
        ['token' => $token] = makeUser();

        $challenge = Challenge::create([
            'title' => 'Test Challenge',
            'challenge_type' => 'steps',
            'goal_type' => 'steps',
            'goal_value' => 1000,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(7)->toDateString(),
            'status' => 'active',
        ]);

        $this->postJson("/api/challenges/{$challenge->challenge_id}/join", [], authHeader($token));
        $this->postJson("/api/challenges/{$challenge->challenge_id}/join", [], authHeader($token))
            ->assertStatus(409)
            ->assertJsonPath('success', false);
    });
});

// ===========================================================================
// 9. Happy path — Redemption (body no longer needs user_id)
// ===========================================================================

describe('Redemption redeem happy path', function () {
    test('authenticated user can redeem a reward using only reward_id in body', function () {
        ['user' => $user, 'token' => $token] = makeUser(['poin' => 500]);

        $reward = Reward::create([
            'name_reward' => 'Voucher Test',
            'description' => 'Test',
            'poin' => 100,
            'stok' => 5,
        ]);

        $this->postJson('/api/rewards/redeem', ['reward_id' => $reward->reward_id], authHeader($token))
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.sisa_poin', 400);
    });
});

// ===========================================================================
// 10. Public endpoints still accessible without token
// ===========================================================================

describe('Public catalog endpoints accessible without token', function () {
    test('GET /api/challenges returns 200 without token', function () {
        $this->getJson('/api/challenges')->assertOk()->assertJsonPath('success', true);
    });

    test('GET /api/rewards returns 200 without token', function () {
        $this->getJson('/api/rewards')->assertOk()->assertJsonPath('success', true);
    });

    test('GET /api/community returns 200 without token', function () {
        $this->getJson('/api/community')->assertOk()->assertJsonPath('success', true);
    });
});
