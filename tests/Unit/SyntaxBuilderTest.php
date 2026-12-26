<?php

declare(strict_types=1);

namespace Ruvelo\Generators\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Ruvelo\Generators\GeneratorException;
use Ruvelo\Generators\Migrations\SchemaParser;
use Ruvelo\Generators\Migrations\SyntaxBuilder;

final class SyntaxBuilderTest extends TestCase
{
    public function test_create(): void
    {
        $schema = [[
            'name' => 'email',
            'type' => 'string',
            'arguments' => ['100'],
            'options' => ['unique' => true, 'nullable' => true, 'default' => '"foo@example.com"'],
        ]];

        $body = (new SyntaxBuilder)->create($schema, ['table' => 'posts', 'action' => 'create']);

        $this->assertSame(<<<'PHP'
            Schema::create('posts', function (Blueprint $table) {
                        $table->id();
                        $table->string('email', 100)->unique()->nullable()->default("foo@example.com");
                        $table->timestamps();
                    });
            PHP, $body['up']);
        $this->assertSame("Schema::dropIfExists('posts');", $body['down']);
    }

    public function test_an_id_in_the_schema_replaces_the_default_one(): void
    {
        $body = (new SyntaxBuilder)->create((new SchemaParser)->parse('id:uuid:primary'), ['table' => 'posts', 'action' => 'create']);

        $this->assertStringNotContainsString('$table->id()', $body['up']);
        $this->assertStringContainsString("\$table->uuid('id')->primary();", $body['up']);
    }

    public function test_add_drops_its_foreign_keys_before_its_columns(): void
    {
        $body = (new SyntaxBuilder)->create((new SchemaParser)->parse('user_id:unsignedBigInteger:foreign, votes:integer'), ['table' => 'posts', 'action' => 'add']);

        $this->assertSame(<<<'PHP'
            Schema::table('posts', function (Blueprint $table) {
                        $table->unsignedBigInteger('user_id');
                        $table->foreign('user_id')->references('id')->on('users');
                        $table->integer('votes');
                    });
            PHP, $body['up']);
        $this->assertSame(<<<'PHP'
            Schema::table('posts', function (Blueprint $table) {
                        $table->dropForeign(['user_id']);
                        $table->dropColumn('user_id');
                        $table->dropColumn('votes');
                    });
            PHP, $body['down']);
    }

    public function test_remove_is_add_the_other_way_round(): void
    {
        $schema = (new SchemaParser)->parse('excerpt:string:nullable');

        $add = (new SyntaxBuilder)->create($schema, ['table' => 'posts', 'action' => 'add']);
        $remove = (new SyntaxBuilder)->create($schema, ['table' => 'posts', 'action' => 'remove']);

        $this->assertSame($add['up'], $remove['down']);
        $this->assertSame($add['down'], $remove['up']);
    }

    public function test_drop_with_no_columns_drops_the_table(): void
    {
        $body = (new SyntaxBuilder)->create(null, ['table' => 'posts', 'action' => 'drop']);

        $this->assertSame(['up' => "Schema::dropIfExists('posts');", 'down' => '//'], $body);
    }

    public function test_drop_with_columns_drops_those_columns(): void
    {
        $schema = (new SchemaParser)->parse('excerpt:string:nullable');

        $this->assertSame(
            (new SyntaxBuilder)->create($schema, ['table' => 'posts', 'action' => 'remove']),
            (new SyntaxBuilder)->create($schema, ['table' => 'posts', 'action' => 'drop']),
        );
    }

    public function test_an_empty_change_is_a_comment(): void
    {
        $body = (new SyntaxBuilder)->create([], ['table' => 'posts', 'action' => 'add']);

        $this->assertStringContainsString('//', $body['up']);
    }

    public function test_an_unknown_action_throws(): void
    {
        $this->expectException(GeneratorException::class);

        (new SyntaxBuilder)->create([], ['table' => 'posts', 'action' => 'rename']);
    }

    public function test_a_type_that_is_not_a_method_name_throws(): void
    {
        $this->expectException(GeneratorException::class);
        $this->expectExceptionMessage('"string(); exec" in the schema for "title" is not a column type or modifier.');

        (new SyntaxBuilder)->create([['name' => 'title', 'type' => 'string(); exec', 'arguments' => [], 'options' => []]], ['table' => 'posts', 'action' => 'create']);
    }

    public function test_quotes_in_names_are_escaped(): void
    {
        $body = (new SyntaxBuilder)->create([['name' => "it's", 'type' => 'string', 'arguments' => [], 'options' => []]], ['table' => 'posts', 'action' => 'create']);

        $this->assertStringContainsString("\$table->string('it\\'s');", $body['up']);
    }
}
