<?php

declare(strict_types=1);

namespace Serhii\ShortNumber\Exceptions;

final class LanguageNotFoundException extends ShortNumberException
{
    public function __construct(string $lang)
    {
        parent::__construct(
            "[Short Number]: Language '{$lang}' is not registered. "
            . 'Use Lang::register() to define it before selecting it or setting overwrites.',
        );
    }
}
