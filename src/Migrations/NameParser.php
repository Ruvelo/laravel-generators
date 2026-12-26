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

    private const CONNECTORS = ['to', 'from', 'into', 'and', 'with', 'for', 'in', 'of', 'on'];

    /**
     * `create_terms_of_service_table` creates "terms_of_service", as Laravel
     * reads it: for a create, the table is everything between the action and
     * `_table`. Other actions name the table after the last connector:
     * `add_votes_to_users_table` changes "users".
     *
     * A remove with no connector, like `drop_posts_table`, is a "drop": the
     * whole table goes.
     *
     * @return array{action: string, table: string}
     */
    public function parse(string $name): array
    {
        $segments = array_reverse(explode('_', trim($name)));

        if (strtolower($segments[0]) === 'table') {
            array_shift($segments);
        }

        $verb = strtolower((string) array_pop($segments));
        $action = self::ACTIONS[$verb] ?? $verb;

        $table = [];
        $connected = false;

        foreach ($segments as $segment) {
            if ($action !== 'create' && in_array(strtolower($segment), self::CONNECTORS, true)) {
                $connected = true;

                break;
            }

            $table[] = $segment;
        }

        if ($action === 'remove' && ! $connected) {
            $action = 'drop';
        }

        return [
            'action' => $action,
            'table' => implode('_', array_reverse($table)),
        ];
    }
}
