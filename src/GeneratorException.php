<?php

declare(strict_types=1);

namespace Ruvelo\Generators;

use RuntimeException;

/**
 * The migration's name doesn't say what to do: it starts with none of
 * create, make, add, append, update, insert, remove, delete, destroy or drop.
 */
class GeneratorException extends RuntimeException
{
    public function __construct(string $message = 'Could not determine what you are trying to do. Sorry! Check your migration name.')
    {
        parent::__construct($message);
    }
}
