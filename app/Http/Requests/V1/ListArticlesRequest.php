<?php

namespace App\Http\Requests\V1;

use App\Enums\ArticleStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class ListArticlesRequest extends FormRequest
{
    private const SORTS = ['title', '-title', 'published_at', '-published_at', 'created_at', '-created_at'];

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'q' => ['sometimes', 'string', 'max:100'],
            'status' => ['sometimes', new Enum(ArticleStatus::class)],
            'category' => ['sometimes', 'string', 'max:255'],
            'author' => ['sometimes', 'integer'],
            'sort' => ['sometimes', Rule::in(self::SORTS)],
            // "bail" matters: Laravel 9 runs out of memory when it measures a number like 1e999999999.
            'per_page' => ['sometimes', 'bail', 'integer', 'between:1,100'],
        ];
    }

    /**
     * @return array{string, string}
     */
    public function sorting(): array
    {
        $sort = $this->validated('sort', '-created_at');

        return [ltrim($sort, '-'), str_starts_with($sort, '-') ? 'desc' : 'asc'];
    }
}
