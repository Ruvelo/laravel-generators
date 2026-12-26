<?php

declare(strict_types=1);

namespace Ruvelo\Generators\Migrations;

use Ruvelo\Generators\GeneratorException;

/**
 * Turns parsed fields into the bodies of a migration's up() and down().
 *
 * @phpstan-import-type Field from SchemaParser
 */
class SyntaxBuilder
{
    private const INDENT = 12;

    /**
     * @param  list<Field>|null  $schema
     * @param  array{action: string, table: string}  $meta
     * @return array{up: string, down: string}
     *
     * A "drop" with no columns drops the table (and has nothing to put back
     * in down()); with columns, it drops those, as a "remove" does.
     *
     * @throws GeneratorException When the action is not create, add, remove or drop.
     */
    public function create(?array $schema, array $meta): array
    {
        $schema ??= [];
        $table = $meta['table'];

        return match ($meta['action']) {
            'create' => [
                'up' => $this->createTable($table, $schema),
                'down' => sprintf('Schema::dropIfExists(%s);', $this->quote($table)),
            ],
            'add' => [
                'up' => $this->changeTable($table, $this->addColumns($schema)),
                'down' => $this->changeTable($table, $this->dropColumns($schema)),
            ],
            'drop' => $schema === [] ? [
                'up' => sprintf('Schema::dropIfExists(%s);', $this->quote($table)),
                'down' => '//',
            ] : $this->create($schema, ['action' => 'remove', 'table' => $table]),
            'remove' => [
                'up' => $this->changeTable($table, $this->dropColumns($schema)),
                'down' => $this->changeTable($table, $this->addColumns($schema)),
            ],
            default => throw new GeneratorException,
        };
    }

    /**
     * @param  list<Field>  $schema
     */
    private function createTable(string $table, array $schema): string
    {
        $lines = $this->addColumns($schema);

        // An id column of the schema's own replaces the default one.
        if (! in_array('id', array_column(array_filter($schema, fn (array $field): bool => $field['type'] !== 'foreign'), 'name'), true)) {
            array_unshift($lines, '$table->id();');
        }

        $lines[] = '$table->timestamps();';

        return $this->wrap(sprintf('Schema::create(%s, function (Blueprint $table) {', $this->quote($table)), $lines);
    }

    /**
     * @param  list<string>  $lines
     */
    private function changeTable(string $table, array $lines): string
    {
        return $this->wrap(sprintf('Schema::table(%s, function (Blueprint $table) {', $this->quote($table)), $lines);
    }

    /**
     * @param  list<string>  $lines
     */
    private function wrap(string $opening, array $lines): string
    {
        $indent = str_repeat(' ', self::INDENT);

        $body = $lines === [] ? '//' : implode("\n".$indent, $lines);

        return $opening."\n".$indent.$body."\n".str_repeat(' ', self::INDENT - 4).'});';
    }

    /**
     * @param  list<Field>  $schema
     * @return list<string>
     */
    private function addColumns(array $schema): array
    {
        return array_map(fn (array $field): string => $this->addColumn($field), $schema);
    }

    /**
     * Foreign keys go first, so the columns they use can be dropped.
     *
     * @param  list<Field>  $schema
     * @return list<string>
     */
    private function dropColumns(array $schema): array
    {
        $keys = [];
        $columns = [];

        foreach ($schema as $field) {
            if ($field['type'] === 'foreign') {
                $keys[] = sprintf('$table->dropForeign([%s]);', $this->quote($field['name']));
            } elseif (! in_array($drop = sprintf('$table->dropColumn(%s);', $this->quote($field['name'])), $columns, true)) {
                $columns[] = $drop;
            }
        }

        return [...$keys, ...$columns];
    }

    /**
     * @param  Field  $field
     */
    private function addColumn(array $field): string
    {
        foreach ([$field['type'], ...array_keys($field['options'])] as $method) {
            if (! preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $method)) {
                throw new GeneratorException(sprintf('"%s" in the schema for "%s" is not a column type or modifier.', $method, $field['name']));
            }
        }

        $arguments = [$this->quote($field['name']), ...$field['arguments']];

        $syntax = sprintf('$table->%s(%s)', $field['type'], implode(', ', $arguments));

        foreach ($field['options'] as $method => $value) {
            $syntax .= sprintf('->%s(%s)', $method, $value === true ? '' : $value);
        }

        return $syntax.';';
    }

    private function quote(string $value): string
    {
        return "'".addcslashes($value, "'\\")."'";
    }
}
