<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Comment\StoreCommentRequest;
use App\Models\Task;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class CommentController extends Controller
{
    public function store(StoreCommentRequest $request, Task $task): JsonResponse
    {
        Gate::authorize('comment', $task);

        $comment = $task->comments()->create([
            'body' => $request->validated('body'),
            'user_id' => auth('api')->id(),
        ]);

        return response()->json([
            'message' => 'Comentario agregado correctamente.',
            'data' => $comment->load('user:id,name,email,role'),
        ], 201);
    }
}
