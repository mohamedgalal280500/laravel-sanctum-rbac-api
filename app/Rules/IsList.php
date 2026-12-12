<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\InvokableRule;

/**
 * Laravel's "array" rule also accepts JSON objects, whose keys would end up in the database and in answers.
 */
final class IsList implements InvokableRule
{
    /**
     * @param  string  $attribute
     * @param  mixed  $value
     * @param  Closure(string): mixed  $fail
     */
    public function __invoke($attribute, $value, $fail): void
    {
        if (! is_array($value) || ! array_is_list($value)) {
            $fail('The :attribute must be a list.');
        }
    }
}
