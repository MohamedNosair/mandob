<?php

declare(strict_types=1);

namespace App\Shared\Exceptions;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/** A broken business rule, answered as a 422 in the same shape as a validation error. */
final class BusinessRuleException extends ValidationException
{
    /** @param array<string, string|int> $replace */
    public static function because(string $field, string $messageKey, array $replace = []): self
    {
        $validator = Validator::make([], []);
        $validator->errors()->add($field, (string) __($messageKey, $replace));

        return new self($validator);
    }
}
