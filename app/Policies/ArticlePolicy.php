<?php

namespace App\Policies;

use App\Enums\ArticleStatus;
use App\Enums\Permission;
use App\Models\Article;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ArticlePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAllowedTo(Permission::ArticlesView);
    }

    public function view(User $user, Article $article): Response
    {
        if (! $user->isAllowedTo(Permission::ArticlesView)) {
            return Response::deny();
        }

        return $this->canSee($user, $article) ? Response::allow() : Response::denyAsNotFound();
    }

    public function create(User $user): bool
    {
        return $user->isAllowedTo(Permission::ArticlesCreate);
    }

    public function update(User $user, Article $article): Response
    {
        return $this->whenVisible($user, $article, fn (): bool => $user->isAllowedTo(Permission::ArticlesUpdateAny)
            || $this->ownsDraft($user, $article));
    }

    public function delete(User $user, Article $article): Response
    {
        return $this->whenVisible($user, $article, fn (): bool => $user->isAllowedTo(Permission::ArticlesDeleteAny)
            || $this->ownsDraft($user, $article));
    }

    public function submit(User $user, Article $article): Response
    {
        return $this->whenVisible($user, $article, fn (): bool => $article->isWrittenBy($user)
            && $user->isAllowedTo(Permission::ArticlesCreate));
    }

    /**
     * Covers publishing, rejecting and unpublishing. A second person always
     * looks at an article, so this excludes the author whatever their role.
     */
    public function review(User $user, Article $article): Response
    {
        if ($article->isWrittenBy($user) && $user->isAllowedTo(Permission::ArticlesPublish)) {
            return Response::deny('You cannot review your own article.');
        }

        return $this->whenVisible($user, $article, fn (): bool => $user->isAllowedTo(Permission::ArticlesPublish));
    }

    private function canSee(User $user, Article $article): bool
    {
        return $article->status === ArticleStatus::Published
            || $article->isWrittenBy($user)
            || $user->isAllowedTo(Permission::ArticlesViewUnpublished);
    }

    private function ownsDraft(User $user, Article $article): bool
    {
        return $article->isWrittenBy($user)
            && $article->status === ArticleStatus::Draft
            && $user->isAllowedTo(Permission::ArticlesCreate);
    }

    /**
     * Refusing with a 403 would confirm that a hidden article exists, so that becomes a 404.
     *
     * @param  callable(): bool  $check
     */
    private function whenVisible(User $user, Article $article, callable $check): Response
    {
        if (! $this->canSee($user, $article)) {
            return Response::denyAsNotFound();
        }

        return $check() ? Response::allow() : Response::deny();
    }
}
