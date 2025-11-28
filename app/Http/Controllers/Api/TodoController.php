<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Todo;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class TodoController extends Controller
{
    // GET /api/todos
    public function index()
    {
        $user = Auth::user();

        if ($user->role === 'admin') {
            return Todo::with('user')->orderByDesc('id')->get();
        }

        return $user->todos()->orderByDesc('id')->get();
    }

    // POST /api/todos
    public function store(Request $request)
    {
        $data = $request->validate([
            'title'      => 'required|string|max:100',
            'completed'  => 'boolean',
            'attachment' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:2048',
        ]);

        $attachmentPath = null;
        if ($request->hasFile('attachment')) {
            $attachmentPath = $request->file('attachment')
                ->store('todo_attachments', 'public');
        }

        $todo = Auth::user()->todos()->create([
            'title'           => $data['title'],
            'completed'       => $data['completed'] ?? false,
            'attachment_path' => $attachmentPath
        ]);

        return response()->json($todo, 201);
    }

    // GET /api/todos/{todo}
    public function show(Todo $todo)
    {
        $user = Auth::user();
        if ($user->role !== 'admin' && $todo->user_id !== $user->id) {
            abort(403, 'Forbidden');
        }

        return $todo;
    }

    // PATCH /api/todos/{todo}
    public function update(Request $request, Todo $todo)
    {
        $user = Auth::user();
        if ($user->role !== 'admin' && $todo->user_id !== $user->id) {
            abort(403, 'Forbidden');
        }

        $data = $request->validate([
            'title'      => 'sometimes|string|max:100',
            'completed'  => 'sometimes|boolean',
            'attachment' => 'sometimes|file|mimes:jpg,jpeg,png,pdf|max:2048',
        ]);

        if (isset($data['title'])) {
            $todo->title = $data['title'];
        }
        if (isset($data['completed'])) {
            $todo->completed = $data['completed'];
        }

        if ($request->hasFile('attachment')) {
            if ($todo->attachment_path) {
                Storage::disk('public')->delete($todo->attachment_path);
            }
            $todo->attachment_path = $request->file('attachment')
                ->store('todo_attachments', 'public');
        }

        $todo->save();

        return $todo;
    }

    // DELETE /api/todos/{todo}
    public function destroy(Todo $todo)
    {
        $user = Auth::user();
        if ($user->role !== 'admin' && $todo->user_id !== $user->id) {
            abort(403, 'Forbidden');
        }

        if ($todo->attachment_path) {
            Storage::disk('public')->delete($todo->attachment_path);
        }

        $todo->delete();

        return response()->noContent();
    }
}
