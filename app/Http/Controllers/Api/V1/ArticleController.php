<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\V1\ListArticlesRequest;
use App\Http\Requests\V1\StoreArticleRequest;
use App\Http\Requests\V1\UpdateArticleRequest;
use App\Http\Resources\V1\ArticleResource;
use App\Http\Resources\V1\ArticleSummaryResource;
use App\Models\Article;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class ArticleController extends Controller
{
    public function __construct()
    {
        $this->authorizeResource(Article::class);
    }

    public function index(ListArticlesRequest $request): AnonymousResourceCollection
    {
        $articles = Article::query()
            ->visibleTo($request->user())
            ->with(['author', 'category'])
            ->when($request->validated('q'), fn (Builder $query, string $term) => $query->search(['title'], $term))
            ->when($request->validated('status'), fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($request->validated('author'), fn (Builder $query, string $author) => $query->where('author_id', $author))
            ->when($request->validated('category'), fn (Builder $query, string $slug) => $query
                ->whereHas('category', fn (Builder $query) => $query->where('slug', $slug)))
            ->orderBy(...$request->sorting())
            ->orderByDesc('id')
            ->paginate($request->validated('per_page', 20))
            ->withQueryString();

        return ArticleSummaryResource::collection($articles);
    }

    public function store(StoreArticleRequest $request): ArticleResource
    {
        $article = new Article($request->validated());
        $article->author()->associate($request->user());
        $article->save();

        return new ArticleResource($article);
    }

    public function show(Article $article): ArticleResource
    {
        return new ArticleResource($article);
    }

    public function update(UpdateArticleRequest $request, Article $article): ArticleResource
    {
        $article->update($request->validated());

        return new ArticleResource($article);
    }

    public function destroy(Article $article): Response
    {
        $article->delete();

        return response()->noContent();
    }
}
