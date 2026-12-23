<?php

declare(strict_types=1);

namespace Ruvelo\Generators\Migrations;

/**
 * Reads what a migration's name asks for: `add_votes_to_users_table` is an
 * "add" on "users".
 */
class NameParser
{
    private const ACTIONS = [
        'create' => 'create',
        'make' => 'create',
        'delete' => 'remove',
        'destroy' => 'remove',
        'drop' => 'remove',
        'remove' => 'remove',
        'add' => 'add',
        'append' => 'add',
        'update' => 'add',
        'insert' => 'add',
    ];

    private const CONNECTORS = ['to', 'from', 'and', 'with', 'for', 'in', 'of', 'on'];

    /**
     * @return array{action: string, table: string}
     */
    public function parse(string $name): array
    {
        $segments = array_reverse(explode('_', trim($name)));

        if (strtolower($segments[0]) === 'table') {
            array_shift($segments);
        }

        $action = strtolower((string) array_pop($segments));

        $table = [];

        foreach ($segments as $segment) {
            if (in_array(strtolower($segment), self::CONNECTORS, true)) {
                break;
            }

            $table[] = $segment;
        }

        return [
            'action' => self::ACTIONS[$action] ?? $action,
            'table' => implode('_', array_reverse($table)),
        ];
    }
}
