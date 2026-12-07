<?php

declare(strict_types=1);

namespace Serhii\ShortNumber\Exceptions;

final class LanguageAlreadyExistsException extends ShortNumberException
{
    public function __construct(string $lang)
    {
        parent::__construct(
            "[Short Number]: Language '{$lang}' is already registered. "
            . 'Use Lang::setOverwrites() or Lang::overwrite() to customize its suffixes.',
        );
    }
}
