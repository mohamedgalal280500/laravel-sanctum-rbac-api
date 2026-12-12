<?php

namespace App\Actions\Articles;

use App\Enums\ArticleStatus;
use App\Models\Article;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

final class ChangeArticleStatus
{
    /**
     * The expected current status is explicit because two actions lead back to draft:
     * rejecting must never take a published article offline.
     */
    public function handle(Article $article, ArticleStatus $from, ArticleStatus $to, ?string $reviewNote = null): Article
    {
        return DB::transaction(function () use ($article, $from, $to, $reviewNote): Article {
            // Read the status again under a lock: two reviewers may decide at the same moment.
            $article = Article::query()->lockForUpdate()->findOrFail($article->id);

            if ($article->status !== $from) {
                throw new ConflictHttpException("This needs an article with status {$from->value}, but the status is {$article->status->value}.");
            }

            $article->status = $to;
            $article->review_note = $reviewNote;
            $article->published_at = $to === ArticleStatus::Published ? now() : null;
            $article->save();

            return $article;
        });
    }
}
