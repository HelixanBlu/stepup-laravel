<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ChallengeController;
use App\Http\Controllers\Api\JavafxController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\RedemptionController;
use App\Http\Controllers\Api\RewardController;
use App\Http\Controllers\Api\SocialController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Auth Endpoints
|--------------------------------------------------------------------------
*/
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

/*
|--------------------------------------------------------------------------
| Public Read-Only Catalog (no token required)
|--------------------------------------------------------------------------
*/
Route::get('challenges', [ChallengeController::class, 'index']);
Route::get('challenges/{challenge}', [ChallengeController::class, 'show'])->whereNumber('challenge');

Route::get('rewards', [RewardController::class, 'index']);
Route::get('rewards/{reward}', [RewardController::class, 'show'])->whereNumber('reward');

Route::get('community', [SocialController::class, 'index']);
Route::get('community/{community}', [SocialController::class, 'show'])->whereNumber('community');
Route::get('community/{community}/comments', [SocialController::class, 'getComments'])->whereNumber('community');

/*
|--------------------------------------------------------------------------
| Authenticated User Endpoints  (auth:sanctum)
|--------------------------------------------------------------------------
*/
Route::middleware('auth:sanctum')->group(function () {

    // Auth management
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    // Challenge actions (user joins & logs progress)
    Route::post('challenges/{challenge}/join', [ChallengeController::class, 'join'])->whereNumber('challenge');
    Route::post('challenges/{challenge}/log_progress', [ChallengeController::class, 'logProgress'])->whereNumber('challenge');

    // Redemptions
    Route::post('rewards/redeem', [RedemptionController::class, 'redeem']);
    Route::get('users/{user}/redemptions', [RedemptionController::class, 'history'])->whereNumber('user');

    // Community posts & comments (write operations)
    Route::post('community', [SocialController::class, 'store']);
    Route::put('community/{community}', [SocialController::class, 'update'])->whereNumber('community');
    Route::patch('community/{community}', [SocialController::class, 'update'])->whereNumber('community');
    Route::delete('community/{community}', [SocialController::class, 'destroy'])->whereNumber('community');
    Route::post('community/{community}/comments', [SocialController::class, 'postComment'])->whereNumber('community');
    Route::delete('community/comments/{comment}', [SocialController::class, 'deleteComment']);

    // Profile (owner or admin only — ownership checked inside the controller)
    Route::get('profile/get/{id}', [ProfileController::class, 'show'])->whereNumber('id');
    Route::put('profile/update/{id}', [ProfileController::class, 'update'])->whereNumber('id');
    Route::patch('profile/update/{id}', [ProfileController::class, 'update'])->whereNumber('id');
    // POST kept for multipart/form-data clients that cannot send PUT with files
    Route::post('profile/update/{id}', [ProfileController::class, 'update'])->whereNumber('id');
    Route::put('profile/update_password/{id}', [ProfileController::class, 'updatePassword'])->whereNumber('id');
    Route::patch('profile/update_password/{id}', [ProfileController::class, 'updatePassword'])->whereNumber('id');

    /*
    |----------------------------------------------------------------------
    | Admin-Only Endpoints  (auth:sanctum + api.admin)
    |----------------------------------------------------------------------
    */
    Route::middleware('api.admin')->group(function () {

        // Challenge management
        Route::post('challenges', [ChallengeController::class, 'store']);
        Route::put('challenges/{challenge}', [ChallengeController::class, 'update'])->whereNumber('challenge');
        Route::patch('challenges/{challenge}', [ChallengeController::class, 'update'])->whereNumber('challenge');
        Route::delete('challenges/{challenge}', [ChallengeController::class, 'destroy'])->whereNumber('challenge');

        // Reward management
        Route::post('rewards', [RewardController::class, 'store']);
        Route::put('rewards/{reward}', [RewardController::class, 'update'])->whereNumber('reward');
        Route::patch('rewards/{reward}', [RewardController::class, 'update'])->whereNumber('reward');
        Route::delete('rewards/{reward}', [RewardController::class, 'destroy'])->whereNumber('reward');

        // User management
        Route::get('users', [UserController::class, 'index']);
        Route::get('users/{user}', [UserController::class, 'show'])->whereNumber('user');
        Route::put('users/{user}', [UserController::class, 'update'])->whereNumber('user');
        Route::patch('users/{user}', [UserController::class, 'update'])->whereNumber('user');
        Route::delete('users/{user}', [UserController::class, 'destroy'])->whereNumber('user');
    });
});

/*
|--------------------------------------------------------------------------
| Legacy Profile Endpoints (kept for backward-compat — now alias to above)
|--------------------------------------------------------------------------
*/
Route::prefix('profile')->middleware('auth:sanctum')->group(function () {
    // These are covered by the unified routes above; kept here only so
    // any old client that hits the legacy URIs still works.
});

/*
|--------------------------------------------------------------------------
| JavaFX dedicated endpoints — untouched per project requirements
|--------------------------------------------------------------------------
*/
Route::prefix('javafx')->group(function () {
    Route::post('/auth_login', [JavafxController::class, 'login']);
    Route::post('/auth_register', [JavafxController::class, 'register']);

    Route::get('/users_get', [JavafxController::class, 'usersGet']);
    Route::post('/users_update', [JavafxController::class, 'usersUpdate']);
    Route::post('/users_delete', [JavafxController::class, 'usersDelete']);

    Route::get('/community_feed_get', [JavafxController::class, 'communityGet']);
    Route::post('/community_feed_post', [JavafxController::class, 'communityPost']);
    Route::post('/community_feed_update', [JavafxController::class, 'communityUpdate']);
    Route::post('/community_feed_delete', [JavafxController::class, 'communityDelete']);

    Route::get('/rewards_get', [JavafxController::class, 'rewardsGet']);
    Route::post('/rewards_post', [JavafxController::class, 'rewardsPost']);
    Route::post('/rewards_update', [JavafxController::class, 'rewardsUpdate']);
    Route::post('/rewards_delete', [JavafxController::class, 'rewardsDelete']);
    Route::post('/rewards_redeem', [JavafxController::class, 'rewardsRedeem']);
    Route::get('/rewards_history', [JavafxController::class, 'rewardsHistory']);
});
