<?php
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\TodoController;
use App\Models\User;

// Public
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login',    [AuthController::class, 'login']);

// Protected: semua user harus login
Route::middleware('auth:sanctum')->group(function () {

    Route::get('/todos/{todo}/attachment', function (\App\Models\Todo $todo) {
    $user = request()->user();

    if ($user->role !== 'admin' && $todo->user_id !== $user->id) {
        abort(403, 'Forbidden');
    }

    if (! $todo->attachment_path || ! Storage::disk('public')->exists($todo->attachment_path)) {
        abort(404, 'Attachment not found');
    }

    return response()->download(
        Storage::disk('public')->path($todo->attachment_path)
        );
    });

    // CRUD todo milik user login
    Route::apiResource('todos', TodoController::class);

    // logout
    Route::post('/logout', [AuthController::class, 'logout']);

    // ------------------
    // ADMIN ONLY ROUTES
    // ------------------
    Route::middleware('role:admin')->group(function () {

        // 1. List semua user
        Route::get('/admin/users', function () {
            return User::select('id','name','email','role','created_at')->get();
        });

        // 2. List semua todos
        Route::get('/admin/todos', function () {
            return \App\Models\Todo::with('user')->get();
        });

    });
});