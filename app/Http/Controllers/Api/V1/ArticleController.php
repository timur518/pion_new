<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Article;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ArticleController
{
    /**
     * Получить список активных статей
     */
    public function index(Request $request): JsonResponse
    {
        $query = Article::withoutGlobalScopes()
            ->where('is_active', true);

        // Фильтрация по городу
        if ($request->has('city_id')) {
            $cityId = $request->input('city_id');
            $query->where(function ($q) use ($cityId) {
                $q->where('city_id', $cityId)
                    ->orWhereNull('city_id');
            });
        }

        $articles = $query
            ->orderBy('created_at', 'desc')
            ->get(['id', 'title', 'slug', 'image', 'city_id', 'created_at']);

        return response()->json([
            'success' => true,
            'data' => $articles->map(function ($article) {
                return [
                    'id' => $article->id,
                    'title' => $article->title,
                    'slug' => $article->slug,
                    'image' => $article->image ? url(Storage::disk('public')->url($article->image)) : null,
                    'city_id' => $article->city_id,
                    'created_at' => $article->created_at->toIso8601String(),
                ];
            }),
        ]);
    }

    /**
     * Получить статью по slug
     */
    public function show(string $slug): JsonResponse
    {
        $article = Article::withoutGlobalScopes()
            ->where('slug', $slug)
            ->where('is_active', true)
            ->first();

        if (!$article) {
            return response()->json([
                'success' => false,
                'message' => 'Статья не найдена',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $article->id,
                'title' => $article->title,
                'slug' => $article->slug,
                'content' => $article->content,
                'tags' => collect(explode(',', $article->tags ?? ''))
                    ->map(fn (string $tag): string => trim($tag))
                    ->filter(fn (string $tag): bool => $tag !== '')
                    ->uniqueStrict()
                    ->values()
                    ->all(),
                'image' => $article->image ? url(Storage::disk('public')->url($article->image)) : null,
                'city_id' => $article->city_id,
                'created_at' => $article->created_at->toIso8601String(),
            ],
        ]);
    }
}
