<?php

declare(strict_types=1);

namespace Ruvelo\Generators\Migrations;

use Illuminate\Support\Str;

/**
 * Reads a `--schema` string: a comma-separated list of
 * `name:type(arguments):option:option(value)`.
 *
 * `title:string(100):nullable, price:decimal(8,2):default(0)` gives two
 * fields. A field with the `foreign` option is followed by its constraint:
 * `user_id:unsignedBigInteger:foreign` adds
 * `$table->foreign('user_id')->references('id')->on('users')`.
 *
 * @phpstan-type Field array{name: string, type: string, arguments: list<string>, options: array<string, string|true>}
 */
class SchemaParser
{
    /**
     * @return list<Field>
     */
    public function parse(?string $schema): array
    {
        $fields = [];

        foreach ($this->splitIntoFields((string) $schema) as $definition) {
            $field = $this->parseSegments($definition);

            if (! array_key_exists('foreign', $field['options'])) {
                $fields[] = $field;

                continue;
            }

            // The column itself, then its constraint.
            unset($field['options']['foreign']);

            $fields[] = $field;
            $fields[] = [
                'name' => $field['name'],
                'type' => 'foreign',
                'arguments' => [],
                'options' => [
                    'references' => "'id'",
                    'on' => "'".$this->tableFromForeignKey($field['name'])."'",
                ],
            ];
        }

        return $fields;
    }

    /**
     * Splits on commas outside parentheses, and drops empty entries: a
     * trailing comma or a double space is not a column.
     *
     * @return list<string>
     */
    private function splitIntoFields(string $schema): array
    {
        $fields = preg_split('/,(?![^()]*\))/', $schema) ?: [];

        return array_values(array_filter(array_map('trim', $fields), fn (string $field): bool => $field !== ''));
    }

    /**
     * @return Field
     */
    private function parseSegments(string $field): array
    {
        $segments = $this->splitOutsideParentheses($field, ':');

        $name = trim((string) array_shift($segments));
        $type = trim((string) array_shift($segments));
        $arguments = [];

        // Arguments for the type, like string(100) or decimal(8, 2).
        if (preg_match('/^(.+?)\((.*)\)$/s', $type, $matches)) {
            $type = trim($matches[1]);
            $arguments = array_values(array_filter(array_map('trim', explode(',', $matches[2])), fn (string $argument): bool => $argument !== ''));
        }

        return [
            'name' => $name,
            // A field without a type is a string column. The original wrote `$table->('name')`.
            'type' => $type === '' ? 'string' : $type,
            'arguments' => $arguments,
            'options' => $this->parseOptions($segments),
        ];
    }

    /**
     * @param  list<string>  $options
     * @return array<string, string|true>
     */
    private function parseOptions(array $options): array
    {
        $results = [];

        foreach ($options as $option) {
            $option = trim($option);

            if ($option === '') {
                continue;
            }

            if (preg_match('/^([a-z_][a-z0-9_]*)\((.*)\)$/is', $option, $matches)) {
                $results[$matches[1]] = $matches[2];
            } else {
                $results[$option] = true;
            }
        }

        return $results;
    }

    /**
     * `default('a:b')` keeps its colon: only colons outside parentheses
     * separate segments.
     *
     * @return list<string>
     */
    private function splitOutsideParentheses(string $value, string $separator): array
    {
        $parts = [];
        $current = '';
        $depth = 0;
        $quote = null;

        foreach (str_split($value) as $character) {
            if ($quote !== null) {
                $quote = $character === $quote ? null : $quote;
            } elseif ($character === "'" || $character === '"') {
                $quote = $character;
            } elseif ($character === '(') {
                $depth++;
            } elseif ($character === ')') {
                $depth = max(0, $depth - 1);
            } elseif ($character === $separator && $depth === 0) {
                $parts[] = $current;
                $current = '';

                continue;
            }

            $current .= $character;
        }

        $parts[] = $current;

        return $parts;
    }

    private function tableFromForeignKey(string $key): string
    {
        return Str::plural(Str::beforeLast($key, '_id'));
    }
}
