<?php

namespace App\Http\Requests\V1;

class UpdateArticleRequest extends StoreArticleRequest
{
    /**
     * The same rules as for a new article, for the fields that are sent.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return array_map(fn (array $rules): array => ['sometimes', ...$rules], parent::rules());
    }
}
