<?php

declare(strict_types=1);

namespace Ruvelo\Generators\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Ruvelo\Generators\Migrations\SchemaParser;

final class SchemaParserTest extends TestCase
{
    public function test_a_basic_field(): void
    {
        $this->assertSame([
            ['name' => 'name', 'type' => 'string', 'arguments' => [], 'options' => []],
        ], (new SchemaParser)->parse('name:string'));
    }

    public function test_several_fields(): void
    {
        $this->assertSame([
            ['name' => 'name', 'type' => 'string', 'arguments' => [], 'options' => []],
            ['name' => 'age', 'type' => 'integer', 'arguments' => [], 'options' => []],
        ], (new SchemaParser)->parse('name:string, age:integer'));
    }

    public function test_options(): void
    {
        $this->assertSame([
            ['name' => 'age', 'type' => 'integer', 'arguments' => [], 'options' => ['nullable' => true, 'default' => '21']],
        ], (new SchemaParser)->parse('age:integer:nullable:default(21)'));
    }

    public function test_type_arguments(): void
    {
        $this->assertSame([
            ['name' => 'amount', 'type' => 'decimal', 'arguments' => ['5', '2'], 'options' => []],
        ], (new SchemaParser)->parse('amount:decimal(5,2)'));
    }

    public function test_fields_without_spaces(): void
    {
        $this->assertSame([
            ['name' => 'name', 'type' => 'string', 'arguments' => [], 'options' => []],
            ['name' => 'amount', 'type' => 'decimal', 'arguments' => ['5', '2'], 'options' => []],
        ], (new SchemaParser)->parse('name:string,amount:decimal(5,2)'));
    }

    public function test_a_foreign_constraint(): void
    {
        $this->assertSame([
            ['name' => 'user_id', 'type' => 'integer', 'arguments' => [], 'options' => []],
            ['name' => 'user_id', 'type' => 'foreign', 'arguments' => [], 'options' => ['references' => "'id'", 'on' => "'users'"]],
        ], (new SchemaParser)->parse('user_id:integer:foreign'));
    }

    public function test_extra_spaces_and_a_trailing_comma(): void
    {
        $this->assertSame([
            ['name' => 'title', 'type' => 'string', 'arguments' => ['100'], 'options' => []],
            ['name' => 'body', 'type' => 'text', 'arguments' => [], 'options' => ['nullable' => true]],
        ], (new SchemaParser)->parse('  title:string( 100 ),   body:text:nullable, '));
    }

    public function test_a_colon_or_comma_inside_a_value(): void
    {
        $this->assertSame([
            ['name' => 'starts', 'type' => 'string', 'arguments' => [], 'options' => ['default' => "'09:00'"]],
            ['name' => 'tags', 'type' => 'string', 'arguments' => [], 'options' => ['default' => "'a,b'"]],
        ], (new SchemaParser)->parse("starts:string:default('09:00'), tags:string:default('a,b')"));
    }

    public function test_a_field_without_a_type_is_a_string(): void
    {
        $this->assertSame([
            ['name' => 'title', 'type' => 'string', 'arguments' => [], 'options' => []],
        ], (new SchemaParser)->parse('title'));
    }

    public function test_no_schema(): void
    {
        $this->assertSame([], (new SchemaParser)->parse(null));
        $this->assertSame([], (new SchemaParser)->parse(''));
    }
}
