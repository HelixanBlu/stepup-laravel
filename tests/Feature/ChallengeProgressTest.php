<?php

use App\Models\Challenge;
use App\Models\ChallengeParticipant;
use App\Models\User;

// ---------------------------------------------------------------------------
// Helpers
// ---------------------------------------------------------------------------

function activeChallenge(array $overrides = []): Challenge
{
    return Challenge::create(array_merge([
        'title' => 'Test Challenge',
        'description' => null,
        'challenge_type' => 'daily',
        'goal_type' => 'steps',
        'goal_value' => 1000,
        'reward_points' => 100,
        'badge_reward' => null,
        'start_date' => now()->toDateString(),
        'end_date' => now()->addDays(7)->toDateString(),
        'status' => 'active',
    ], $overrides));
}

function joinChallenge(Challenge $challenge, User $user): ChallengeParticipant
{
    return ChallengeParticipant::create([
        'challenge_id' => $challenge->challenge_id,
        'user_id' => $user->user_id,
        'current_progress' => 0,
        'completion_status' => 'in_progress',
    ]);
}

// ---------------------------------------------------------------------------
// Web controller (incremental mode via User\ChallengeController)
// ---------------------------------------------------------------------------

test('web log_progress awards points when challenge completes', function () {
    $user = User::factory()->create(['poin' => 50]);
    $challenge = activeChallenge(['goal_value' => 1000, 'reward_points' => 100]);
    joinChallenge($challenge, $user);

    $this->actingAs($user)
        ->postJson(route('user.challenges.log_progress'), [
            'challenge_id' => $challenge->challenge_id,
            'progress_value' => 1000,
        ])
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.just_completed', true)
        ->assertJsonPath('data.completion_status', 'completed');

    expect($user->fresh()->poin)->toBe(150);
});

test('web log_progress does not award points twice when challenge already completed', function () {
    $user = User::factory()->create(['poin' => 150]);
    $challenge = activeChallenge(['goal_value' => 1000, 'reward_points' => 100]);
    ChallengeParticipant::create([
        'challenge_id' => $challenge->challenge_id,
        'user_id' => $user->user_id,
        'current_progress' => 1000,
        'completion_status' => 'completed',
    ]);

    $this->actingAs($user)
        ->postJson(route('user.challenges.log_progress'), [
            'challenge_id' => $challenge->challenge_id,
            'progress_value' => 500,
        ])
        ->assertStatus(422)
        ->assertJsonPath('success', false);

    expect($user->fresh()->poin)->toBe(150); // unchanged
});

test('web log_progress works incrementally', function () {
    $user = User::factory()->create(['poin' => 0]);
    $challenge = activeChallenge(['goal_value' => 1000, 'reward_points' => 50]);
    joinChallenge($challenge, $user);

    // First increment: 400
    $this->actingAs($user)
        ->postJson(route('user.challenges.log_progress'), [
            'challenge_id' => $challenge->challenge_id,
            'progress_value' => 400,
        ])
        ->assertOk()
        ->assertJsonPath('data.just_completed', false)
        ->assertJsonPath('data.current_progress', 400);

    expect($user->fresh()->poin)->toBe(0); // no points yet

    // Second increment: 600 — total 1000 → completes
    $this->actingAs($user)
        ->postJson(route('user.challenges.log_progress'), [
            'challenge_id' => $challenge->challenge_id,
            'progress_value' => 600,
        ])
        ->assertOk()
        ->assertJsonPath('data.just_completed', true);

    expect($user->fresh()->poin)->toBe(50);
});

// ---------------------------------------------------------------------------
// API controller (absolute mode via Api\ChallengeController)
// ---------------------------------------------------------------------------

test('api log_progress awards points when challenge completes', function () {
    $user = User::factory()->create(['poin' => 20]);
    $token = $user->createToken('test')->plainTextToken;
    $challenge = activeChallenge(['goal_value' => 500, 'reward_points' => 200]);
    joinChallenge($challenge, $user);

    $this->postJson("/api/challenges/{$challenge->challenge_id}/log_progress", [
        'progress' => 500,
    ], ['Authorization' => "Bearer {$token}", 'Accept' => 'application/json'])
        ->assertOk()
        ->assertJsonPath('success', true);

    expect($user->fresh()->poin)->toBe(220);
});

test('api log_progress does not award points twice when already completed', function () {
    $user = User::factory()->create(['poin' => 220]);
    $token = $user->createToken('test')->plainTextToken;
    $challenge = activeChallenge(['goal_value' => 500, 'reward_points' => 200]);
    ChallengeParticipant::create([
        'challenge_id' => $challenge->challenge_id,
        'user_id' => $user->user_id,
        'current_progress' => 500,
        'completion_status' => 'completed',
    ]);

    $this->postJson("/api/challenges/{$challenge->challenge_id}/log_progress", [
        'progress' => 500,
    ], ['Authorization' => "Bearer {$token}", 'Accept' => 'application/json'])
        ->assertOk()
        ->assertJsonPath('success', true);

    expect($user->fresh()->poin)->toBe(220); // unchanged
});

// ---------------------------------------------------------------------------
// Email unique validation — BUG-02
// ---------------------------------------------------------------------------

test('updating own email via api profile does not fail unique validation', function () {
    $user = User::factory()->create(['email' => 'original@test.com']);
    $token = $user->createToken('test')->plainTextToken;

    $this->postJson("/api/profile/update/{$user->user_id}", [
        'email' => 'original@test.com', // same email — should not be "taken"
    ], ['Authorization' => "Bearer {$token}", 'Accept' => 'application/json'])
        ->assertOk()
        ->assertJsonPath('success', true);
});

test('updating email to one already taken by another user fails', function () {
    User::factory()->create(['email' => 'taken@test.com']);
    $user = User::factory()->create(['email' => 'mine@test.com']);
    $token = $user->createToken('test')->plainTextToken;

    $this->postJson("/api/profile/update/{$user->user_id}", [
        'email' => 'taken@test.com',
    ], ['Authorization' => "Bearer {$token}", 'Accept' => 'application/json'])
        ->assertStatus(422);
});

// ---------------------------------------------------------------------------
// Admin case-insensitive search — BUG-14
// ---------------------------------------------------------------------------

test('admin user search is case-insensitive', function () {
    $admin = User::factory()->admin()->create();
    User::factory()->create(['name' => 'Budi Santoso', 'email' => 'budi@test.com']);

    // Search with lowercase should still find the user
    $this->actingAs($admin)
        ->get(route('admin.users.index', ['search' => 'budi']))
        ->assertOk()
        ->assertSee('Budi Santoso');

    // Search with uppercase
    $this->actingAs($admin)
        ->get(route('admin.users.index', ['search' => 'BUDI']))
        ->assertOk()
        ->assertSee('Budi Santoso');
});
