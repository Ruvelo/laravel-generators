<?php

declare(strict_types=1);

namespace Ruvelo\Generators\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Ruvelo\Generators\Migrations\NameParser;

final class NameParserTest extends TestCase
{
    /** @return iterable<string, array{string, string, string}> */
    public static function names(): iterable
    {
        yield 'create' => ['create_posts_table', 'create', 'posts'];
        yield 'two-word table' => ['create_yearly_reports_table', 'create', 'yearly_reports'];
        yield 'add a column' => ['add_user_id_to_reports_table', 'add', 'reports'];
        yield 'remove' => ['remove_excerpt_from_posts_table', 'remove', 'posts'];
        yield 'make' => ['make_dogs_table', 'create', 'dogs'];
        yield 'drop' => ['drop_votes_from_users_table', 'remove', 'users'];
        yield 'delete' => ['delete_votes_from_users_table', 'remove', 'users'];
        yield 'destroy' => ['destroy_votes_from_users_table', 'remove', 'users'];
        yield 'append' => ['append_votes_to_users_table', 'add', 'users'];
        yield 'update' => ['update_users_table', 'add', 'users'];
        yield 'insert' => ['insert_votes_in_users_table', 'add', 'users'];
        yield 'no _table suffix' => ['create_posts', 'create', 'posts'];
        yield 'several connectors' => ['add_city_and_country_to_addresses_table', 'add', 'addresses'];
        yield 'capitalised action' => ['Create_posts_table', 'create', 'posts'];
        yield 'create keeps connectors in the table name' => ['create_terms_of_service_table', 'create', 'terms_of_service'];
        yield 'create keeps "for" in the table name' => ['create_orders_for_shops_table', 'create', 'orders_for_shops'];
        yield 'make keeps connectors too' => ['make_terms_of_service_table', 'create', 'terms_of_service'];
        yield 'insert into' => ['insert_votes_into_users_table', 'add', 'users'];
        yield 'drop a whole table' => ['drop_posts_table', 'drop', 'posts'];
        yield 'delete a whole table' => ['delete_old_posts_table', 'drop', 'old_posts'];
        yield 'unknown action' => ['rename_posts_table', 'rename', 'posts'];
    }

    #[DataProvider('names')]
    public function test_it_reads_the_action_and_table(string $name, string $action, string $table): void
    {
        $this->assertSame(['action' => $action, 'table' => $table], (new NameParser)->parse($name));
    }
}
