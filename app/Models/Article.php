<?php

namespace App\Models;

use App\Enums\ArticleStatus;
use App\Enums\Permission;
use App\Models\Concerns\Searchable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Article extends Model
{
    use HasFactory;
    use Searchable;

    /**
     * The status is left out on purpose: it only changes through ChangeArticleStatus.
     */
    protected $fillable = [
        'category_id',
        'title',
        'body',
    ];

    protected $attributes = [
        'status' => 'draft',
        'review_note' => null,
        'published_at' => null,
    ];

    protected $casts = [
        'status' => ArticleStatus::class,
        'published_at' => 'datetime',
    ];

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function isWrittenBy(User $user): bool
    {
        return $this->author_id === $user->id;
    }

    /**
     * The list version of ArticlePolicy::view(). Keep the two in step.
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if ($user->isAllowedTo(Permission::ArticlesViewUnpublished)) {
            return;
        }

        $query->where(fn (Builder $query) => $query
            ->where('status', ArticleStatus::Published)
            ->orWhere('author_id', $user->id));
    }
}
