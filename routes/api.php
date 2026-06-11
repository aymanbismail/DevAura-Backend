<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\WebsiteAuthController;
use App\Http\Controllers\Dashboard\AiToolCategoryController;
use App\Http\Controllers\Dashboard\AiToolsController;
use App\Http\Controllers\Dashboard\LearningTrackController;
use App\Http\Controllers\Dashboard\PermissionController;
use App\Http\Controllers\Dashboard\ResourceCategoryController;
use App\Http\Controllers\Dashboard\ResourceController;
use App\Http\Controllers\Dashboard\RoleController;
use App\Http\Controllers\Dashboard\SuggestionController;
use App\Http\Controllers\Dashboard\SummaryController;
use App\Http\Controllers\Dashboard\TeamController;
use App\Http\Controllers\Dashboard\UserController;
use App\Http\Controllers\Dashboard\WebsiteUsersController;
use App\Http\Controllers\Web\AiToolWebController;
use App\Http\Controllers\Web\LearningTrackWebController;
use App\Http\Controllers\Web\ResourceWebController;
use App\Http\Controllers\Web\SuggestionWebController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::post('/login', [AuthController::class, 'login']);
Route::post('/refresh', [AuthController::class, 'refresh']);

// Route::post('/forgot-password', [ForgotPasswordController::class, 'forgotPassword']);
// Route::post('/verify-reset-token', [ForgotPasswordController::class, 'verifyResetToken']);
// Route::post('/reset-password', [ForgotPasswordController::class, 'resetPassword']);


/*
|--------------------------------------------------------------------------
| Website User Routes
|--------------------------------------------------------------------------
*/
Route::prefix('website')->group(function () {
    // Public routes
    Route::post('register', [WebsiteAuthController::class, 'register']);
    Route::post('verify-email', [WebsiteAuthController::class, 'verifyEmail']);
    Route::post('resend-verification', [WebsiteAuthController::class, 'resendVerificationCode']);
    Route::post('login', [WebsiteAuthController::class, 'login']);

    // Password Reset Routes (Public)
    Route::post('forgot-password', [PasswordResetController::class, 'forgotPassword']);
    Route::post('verify-reset-token', [PasswordResetController::class, 'verifyResetToken']);
    Route::post('reset-password', [PasswordResetController::class, 'resetPassword']);


    Route::get('learning-tracks', [LearningTrackWebController::class, 'index']);
    // Route::get('learning-tracks/most-liked', [LearningTrackWebController::class, 'mostLiked']);
    Route::get('learning-tracks/{slug}', [LearningTrackWebController::class, 'show']);
    Route::post('learning-tracks/{slug}/view', [LearningTrackWebController::class, 'incrementView']);
    Route::get('learning-tracks/{slug}/likes/users', [LearningTrackWebController::class, 'getLikedUsers']);

    Route::get('getAllAiCategories', [AiToolWebController::class, 'getAllAiCategories']);
    Route::get('ai-tools', [AiToolWebController::class, 'index']);


    Route::get('team', [TeamController::class, 'websiteTeam']);

    Route::get('getAllResourceCategories', [ResourceWebController::class, 'getAllResourceCategories']);
    Route::get('resources', [ResourceWebController::class, 'index']);
    // Route::get('resources/most-liked', [ResourceWebController::class, 'mostLiked']);
    Route::get('resources/{slug}', [ResourceWebController::class, 'show']);
    Route::post('resources/{slug}/view', [ResourceWebController::class, 'incrementView']);
    Route::get('resources/{slug}/likes/users', [ResourceWebController::class, 'getLikedUsers']);

    Route::post('suggestions', [SuggestionWebController::class, 'store']);




    // Protected routes
    Route::middleware('auth:website')->group(function () {
        Route::post('logout', [WebsiteAuthController::class, 'logout']);
        Route::get('me', [WebsiteAuthController::class, 'me']);
        Route::post('refresh', [WebsiteAuthController::class, 'refresh']);
        Route::post('update-profile', [WebsiteAuthController::class, 'updateProfile']);
        Route::post('change-password', [WebsiteAuthController::class, 'changePassword']);

        // User Favorites Routes
        Route::get('favorites', [WebsiteAuthController::class, 'getFavorites']);
        Route::get('favorites/resources', [WebsiteAuthController::class, 'getLikedResources']);
        Route::get('favorites/tracks', [WebsiteAuthController::class, 'getLikedTracks']);


        Route::post('resources/{slug}/like', [ResourceWebController::class, 'toggleLike']);
        Route::post('learning-tracks/{slug}/like', [LearningTrackWebController::class, 'toggleLike']);
    });
});


Route::middleware('auth:api')->prefix('dashboard')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::post('/change-password', [AuthController::class, 'changePassword']);
    Route::get('/me', [AuthController::class, 'Me']);
    Route::get('/getUserPermissions', [UserController::class, 'getUserPermissions']);
    Route::get('/getPermissions', [RoleController::class, 'getPermissions']);
    Route::get('/getPermissionsForEdit/{id}', [RoleController::class, 'getPermissionsForEdit']);
    Route::get('/getRolesForEdit/{id}', [UserController::class, 'getRolesForEdit']);
    Route::apiResource('/user', UserController::class);
    Route::apiResource('/role', RoleController::class);
    Route::apiResource('/permission', PermissionController::class);


    Route::get('/getAllAiCategories', [AiToolCategoryController::class, 'getAllAiCategories']);
    Route::apiResource('/ai-tool-categories', AiToolCategoryController::class);


    Route::apiResource('/ai-tools', AiToolsController::class);

    Route::apiResource('/learning-tracks', LearningTrackController::class);

    Route::get('/getAllResourceCategories', [ResourceCategoryController::class, 'getAllResourceCategories']);
    Route::apiResource('/resource-categories', ResourceCategoryController::class);

    Route::apiResource('/resources', ResourceController::class);

    Route::apiResource('/teams', TeamController::class);

    Route::get('/summary', [SummaryController::class, 'summary']);


    Route::get('/webusers', [WebsiteUsersController::class, 'index']);
    Route::get('/webusers/{id}', [WebsiteUsersController::class, 'show']);
    Route::delete('/webusers/{id}', [WebsiteUsersController::class, 'destroy']);


    Route::get('/suggestions', [SuggestionController::class, 'index']);
    Route::get('/suggestions/{id}', [SuggestionController::class, 'show']);
    Route::patch('/suggestions/{id}', [SuggestionController::class, 'update']);
    Route::delete('/suggestions/{id}', [SuggestionController::class, 'destroy']);
});
