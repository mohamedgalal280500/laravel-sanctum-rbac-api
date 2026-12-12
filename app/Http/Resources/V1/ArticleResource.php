<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;

class ArticleResource extends ArticleSummaryResource
{
    /**
     * @param  Request  $request
     * @return array<string, mixed>
     */
    public function toArray($request): array
    {
        return [...parent::toArray($request), 'body' => $this->body];
    }
}
