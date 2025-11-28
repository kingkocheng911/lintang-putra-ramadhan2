<?php
use App\Models\User;
use App\Models\Todo;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\TodoController;

// -------------------------
// Public routes
// -------------------------
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login'])->name('login'); // beri nama login

// -------------------------
// Protected routes
// -------------------------
Route::middleware('auth:sanctum')->group(function () {

    // CRUD todos
    Route::apiResource('todos', TodoController::class);

    // Logout
    Route::post('/logout', [AuthController::class, 'logout']);

    // Admin only routes
    Route::middleware('role:admin')->group(function () {
        Route::get('/admin/users', function () {
            return User::all();
        });

        Route::get('/admin/todos', function () {
            return Todo::with('user')->get();
        });
    });

    // Attachment route, bisa diakses admin atau owner
    Route::get('/todos/{todo}/attachment', function (Todo $todo) {
        $user = request()->user();

        // Jika bukan admin dan bukan pemilik, Forbidden
        if ($user->role !== 'admin' && $todo->user_id !== $user->id) {
            abort(403, 'Forbidden');
        }

        // Cek file ada
        if (! $todo->attachment_path || ! Storage::disk('public')->exists($todo->attachment_path)) {
            abort(404, 'Attachment not found');
        }

        return response()->download(
            Storage::disk('public')->path($todo->attachment_path)
        );
    });

});
