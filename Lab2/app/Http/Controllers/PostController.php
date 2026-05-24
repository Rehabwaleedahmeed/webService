<?php

namespace App\Http\Controllers;

use App\Models\Post;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class PostController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => Post::all(),
            'message' => 'Posts fetched successfully',
        ], 200);
    }

    public function show(int $id): JsonResponse
    {
        $post = Post::find($id);

        if (! $post) {
            return $this->notFound();
        }

        return response()->json([
            'success' => true,
            'data' => $post,
            'message' => 'Post fetched successfully',
        ], 200);
    }

    public function store(Request $request): JsonResponse
    {
        $validator = $this->validatePost($request);

        if ($validator->fails()) {
            return $this->validationError($validator->errors()->toArray());
        }

        $post = Post::create([
            'title' => $request->input('title'),
            'content' => $request->input('content'),
            'user_id' => Auth::id(),
        ]);

        return response()->json([
            'success' => true,
            'data' => $post,
            'message' => 'Post created successfully',
        ], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $post = Post::find($id);

        if (! $post) {
            return $this->notFound();
        }

        if ((int) Auth::id() !== (int) $post->user_id) {
            return $this->forbidden();
        }

        $validator = $this->validatePost($request);

        if ($validator->fails()) {
            return $this->validationError($validator->errors()->toArray());
        }

        $post->update($validator->validated());

        return response()->json([
            'success' => true,
            'data' => $post,
            'message' => 'Post updated successfully',
        ], 200);
    }

    public function destroy(int $id): JsonResponse
    {
        $post = Post::find($id);

        if (! $post) {
            return $this->notFound();
        }

        if ((int) Auth::id() !== (int) $post->user_id) {
            return $this->forbidden();
        }

        $post->delete();

        return response()->json([
            'success' => true,
            'data' => [],
            'message' => 'Post deleted successfully',
        ], 200);
    }

    private function validatePost(Request $request)
    {
        return Validator::make($request->all(), [
            'title' => ['required', 'string', 'min:5'],
            'content' => ['required', 'string'],
        ]);
    }

    private function validationError(array $errors): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => 'Validation Failed',
            'errors' => $errors,
        ], 422);
    }

    private function notFound(): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => 'Post not found',
            'errors' => new \stdClass(),
        ], 404);
    }

    private function forbidden(): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => 'Forbidden',
            'errors' => new \stdClass(),
        ], 403);
    }
}
