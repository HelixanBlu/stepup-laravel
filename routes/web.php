<?php

use App\Http\Controllers\Admin\ChallengeController as AdminChallengeController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\RewardController as AdminRewardController;
use App\Http\Controllers\Admin\SocialController as AdminSocialController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\User\ChallengeController as UserChallengeController;
use App\Http\Controllers\User\DashboardController as UserDashboardController;
use App\Http\Controllers\User\RewardController as UserRewardController;
use App\Http\Controllers\User\SocialController as UserSocialController;
use Illuminate\Support\Facades\Route;

// Landing page
Route::get('/', function () {
    return view('welcome');
});

// Profile (Breeze default)
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// =====================================================================
// USER ROUTES — semua role (user & admin), hanya perlu auth + verified
// =====================================================================
Route::middleware(['auth', 'verified'])->prefix('user')->name('user.')->group(function () {

    // Dashboard user — ringkasan personal
    Route::get('dashboard', [UserDashboardController::class, 'index'])->name('dashboard');

    // Rewards
    Route::get('rewards', [UserRewardController::class, 'index'])->name('rewards.index');
    Route::post('rewards/redeem', [UserRewardController::class, 'redeem'])->name('rewards.redeem');
    Route::get('rewards/history', [UserRewardController::class, 'history'])->name('rewards.history');

    // Challenges
    Route::get('challenges', [UserChallengeController::class, 'index'])->name('challenges.index');
    Route::post('challenges/join', [UserChallengeController::class, 'join'])->name('challenges.join');
    Route::delete('challenges/unjoin', [UserChallengeController::class, 'unjoin'])->name('challenges.unjoin');
    Route::post('challenges/log_progress', [UserChallengeController::class, 'logProgress'])->name('challenges.log_progress');

    // Socials
    Route::get('socials', [UserSocialController::class, 'index'])->name('socials.index');
    Route::get('socials/posts', [UserSocialController::class, 'getPosts'])->name('socials.posts');
    Route::get('socials/leaderboard', [UserSocialController::class, 'leaderboard'])->name('socials.leaderboard');
    Route::post('socials', [UserSocialController::class, 'store'])->name('socials.store');
    Route::delete('socials/{id}', [UserSocialController::class, 'destroy'])->name('socials.destroy')->whereNumber('id');
    Route::get('socials/{id}/comments', [UserSocialController::class, 'getComments'])->name('socials.comments')->whereNumber('id');
    Route::post('socials/comment', [UserSocialController::class, 'postComment'])->name('socials.comment');
    Route::delete('socials/comments/{id}', [UserSocialController::class, 'destroyComment'])->name('socials.comments.destroy')->whereNumber('id');
});

// =====================================================================
// ADMIN ROUTES — hanya role admin
// =====================================================================
Route::middleware(['auth', 'verified', 'admin'])->prefix('admin')->name('admin.')->group(function () {

    // Dashboard admin — ringkasan statistik platform
    Route::get('dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

    Route::resource('rewards', AdminRewardController::class)->except(['show']);
    Route::resource('challenges', AdminChallengeController::class)->except(['show']);

    // Users management
    Route::resource('users', AdminUserController::class)->except(['create', 'store', 'show']);

    // Socials moderation
    Route::get('socials', [AdminSocialController::class, 'index'])->name('socials.index');
    Route::delete('socials/{social}', [AdminSocialController::class, 'destroy'])->name('socials.destroy');
    Route::get('socials/{social}/comments', [AdminSocialController::class, 'showComments'])->name('socials.comments');
    Route::delete('socials/{social}/comments/{comment}', [AdminSocialController::class, 'destroyComment'])->name('socials.comments.destroy');
});

require __DIR__.'/auth.php';
