<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Articles\ChangeArticleStatus;
use App\Enums\ArticleStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\V1\RejectArticleRequest;
use App\Http\Resources\V1\ArticleResource;
use App\Models\Article;

/**
 * draft -> in_review -> published, with a way back to draft from both.
 */
class ArticleStatusController extends Controller
{
    public function __construct(private ChangeArticleStatus $changeStatus) {}

    public function submit(Article $article): ArticleResource
    {
        return new ArticleResource($this->changeStatus->handle($article, ArticleStatus::Draft, ArticleStatus::InReview));
    }

    public function publish(Article $article): ArticleResource
    {
        return new ArticleResource($this->changeStatus->handle($article, ArticleStatus::InReview, ArticleStatus::Published));
    }

    public function reject(RejectArticleRequest $request, Article $article): ArticleResource
    {
        return new ArticleResource($this->changeStatus->handle(
            $article,
            ArticleStatus::InReview,
            ArticleStatus::Draft,
            $request->validated('note'),
        ));
    }

    public function unpublish(Article $article): ArticleResource
    {
        return new ArticleResource($this->changeStatus->handle($article, ArticleStatus::Published, ArticleStatus::Draft));
    }
}
