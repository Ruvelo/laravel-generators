<?php

declare(strict_types=1);

namespace Ruvelo\Generators\Tests\Feature;

use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Schema;
use Laracasts\Generators\GeneratorsServiceProvider;
use Laracasts\Generators\Migrations\NameParser;
use Ruvelo\Generators\Commands\MigrationMakeCommand;
use Ruvelo\Generators\Tests\TestCase;

final class CommandsTest extends TestCase
{
    /** A folder per test: Laravel's migrator caches migration files by path. */
    private string $relative;

    private Filesystem $files;

    protected function setUp(): void
    {
        parent::setUp();

        $this->files = new Filesystem;
        $this->relative = 'database/migrations/ruvelo-generators-test/'.$this->name();
        $this->files->deleteDirectory($this->folder());
    }

    protected function tearDown(): void
    {
        $this->files->deleteDirectory(dirname($this->folder()));

        parent::tearDown();
    }

    public function test_create_writes_a_migration_that_runs_and_rolls_back(): void
    {
        $this->artisan('make:migration:schema', [
            'name' => 'create_dogs_table',
            '--schema' => 'name:string:nullable, description:text, age:integer:default(3), email:string:unique',
            '--path' => $this->relative,
        ])->assertSuccessful();

        $file = $this->onlyMigration();

        $this->assertMatchesRegularExpression('/^\d{4}_\d{2}_\d{2}_\d{6}_create_dogs_table\.php$/', basename($file));
        $this->assertStringContainsString('return new class extends Migration', $this->files->get($file));

        $this->migrate();

        $this->assertTrue(Schema::hasTable('dogs'));
        $this->assertSame(['id', 'name', 'description', 'age', 'email', 'created_at', 'updated_at'], Schema::getColumnListing('dogs'));

        $this->rollback();

        $this->assertFalse(Schema::hasTable('dogs'));
    }

    public function test_add_with_a_foreign_key_rolls_back(): void
    {
        $this->artisan('make:migration:schema', ['name' => 'create_users_table', '--path' => $this->relative])->assertSuccessful();
        $this->artisan('make:migration:schema', ['name' => 'create_posts_table', '--schema' => 'title:string', '--path' => $this->relative])->assertSuccessful();
        $this->migrate();

        $this->travel(1)->seconds();
        $this->artisan('make:migration:schema', [
            'name' => 'add_user_id_to_posts_table',
            '--schema' => 'user_id:unsignedBigInteger:nullable:foreign',
            '--path' => $this->relative,
        ])->assertSuccessful();
        $this->migrate();

        $this->assertTrue(Schema::hasColumn('posts', 'user_id'));
        $this->assertSame(['user_id'], Schema::getForeignKeys('posts')[0]['columns']);

        $this->rollback();

        $this->assertFalse(Schema::hasColumn('posts', 'user_id'));
        $this->assertSame([], Schema::getForeignKeys('posts'));
    }

    public function test_remove_drops_the_column_and_brings_it_back(): void
    {
        $this->artisan('make:migration:schema', ['name' => 'create_posts_table', '--schema' => 'title:string, excerpt:string:nullable', '--path' => $this->relative])->assertSuccessful();
        $this->migrate();

        $this->travel(1)->seconds();
        $this->artisan('make:migration:schema', ['name' => 'remove_excerpt_from_posts_table', '-s' => 'excerpt:string:nullable', '--path' => $this->relative])->assertSuccessful();
        $this->migrate();

        $this->assertFalse(Schema::hasColumn('posts', 'excerpt'));

        $this->rollback();

        $this->assertTrue(Schema::hasColumn('posts', 'excerpt'));
    }

    public function test_drop_without_a_schema_drops_the_table(): void
    {
        $this->artisan('make:migration:schema', ['name' => 'create_posts_table', '--schema' => 'title:string', '--path' => $this->relative])->assertSuccessful();
        $this->migrate();

        $this->travel(1)->seconds();
        $this->artisan('make:migration:schema', ['name' => 'drop_posts_table', '--path' => $this->relative])->assertSuccessful();

        $contents = $this->files->get($this->migrations()[1]);
        $this->assertStringContainsString("Schema::dropIfExists('posts');", $contents);
        $this->assertStringNotContainsString('Schema::table(', $contents);

        $this->migrate();
        $this->assertFalse(Schema::hasTable('posts'));

        $this->rollback();
    }

    public function test_create_keeps_connectors_in_the_table_name(): void
    {
        $this->artisan('make:migration:schema', ['name' => 'create_terms_of_service_table', '--path' => $this->relative])->assertSuccessful();
        $this->migrate();

        $this->assertTrue(Schema::hasTable('terms_of_service'));
    }

    public function test_the_apps_own_stubs_are_used_when_it_has_them(): void
    {
        $stubs = $this->app->basePath('stubs');
        $this->files->ensureDirectoryExists($stubs);
        $this->files->put($stubs.'/migration.schema.stub', "<?php // custom schema stub\n// {{ up }}\n// {{ down }}\n");
        $this->files->put($stubs.'/migration.pivot.stub', "<?php // custom pivot stub {{ pivotTable }}\n");

        try {
            $this->artisan('make:migration:schema', ['name' => 'create_dogs_table', '--path' => $this->relative])->assertSuccessful();
            $this->artisan('make:migration:pivot', ['tableOne' => 'tags', 'tableTwo' => 'posts', '--path' => $this->relative])->assertSuccessful();

            $contents = implode("\n", array_map(fn (string $file): string => $this->files->get($file), $this->migrations()));

            $this->assertStringContainsString("<?php // custom schema stub\n// Schema::create('dogs'", $contents);
            $this->assertStringContainsString('<?php // custom pivot stub post_tag', $contents);
        } finally {
            $this->files->delete([$stubs.'/migration.schema.stub', $stubs.'/migration.pivot.stub']);
        }
    }

    public function test_the_parsers_come_from_the_container(): void
    {
        $this->app->instance(\Ruvelo\Generators\Migrations\NameParser::class, new class extends \Ruvelo\Generators\Migrations\NameParser
        {
            public function parse(string $name): array
            {
                return ['action' => 'create', 'table' => 'swapped'];
            }
        });

        $this->artisan('make:migration:schema', ['name' => 'create_dogs_table', '--path' => $this->relative])->assertSuccessful();

        $this->assertStringContainsString("Schema::create('swapped'", $this->files->get($this->onlyMigration()));
    }

    public function test_foreign_id_and_constrained_pass_through(): void
    {
        $this->artisan('make:migration:schema', ['name' => 'create_users_table', '--path' => $this->relative])->assertSuccessful();
        $this->travel(1)->seconds();
        $this->artisan('make:migration:schema', ['name' => 'create_posts_table', '--schema' => 'user_id:foreignId:constrained:cascadeOnDelete', '--path' => $this->relative])->assertSuccessful();

        $this->assertStringContainsString("\$table->foreignId('user_id')->constrained()->cascadeOnDelete();", $this->files->get($this->migrations()[1]));

        $this->migrate();

        $this->assertSame('users', Schema::getForeignKeys('posts')[0]['foreign_table']);
    }

    public function test_pivot_names_the_table_as_eloquent_expects(): void
    {
        $this->artisan('make:migration:schema', ['name' => 'create_posts_table', '--path' => $this->relative])->assertSuccessful();
        $this->artisan('make:migration:schema', ['name' => 'create_tags_table', '--path' => $this->relative])->assertSuccessful();
        $this->travel(1)->seconds();
        $this->artisan('make:migration:pivot', ['tableOne' => 'tags', 'tableTwo' => 'posts', '--path' => $this->relative])->assertSuccessful();

        $this->assertStringEndsWith('_create_post_tag_pivot_table.php', $this->migrations()[2]);

        $this->migrate();

        $this->assertSame(['post_id', 'tag_id'], Schema::getColumnListing('post_tag'));
        $this->assertEqualsCanonicalizing(['posts', 'tags'], array_column(Schema::getForeignKeys('post_tag'), 'foreign_table'));

        $this->rollback();

        $this->assertFalse(Schema::hasTable('post_tag'));
    }

    public function test_pivot_keeps_each_column_with_its_own_table(): void
    {
        $this->artisan('make:migration:pivot', ['tableOne' => 'People', 'tableTwo' => 'categories', '--path' => $this->relative])->assertSuccessful();

        $contents = $this->files->get($this->onlyMigration());

        $this->assertStringContainsString("Schema::create('category_person'", $contents);
        $this->assertStringContainsString("\$table->foreignId('category_id')->index()->constrained('categories')", $contents);
        $this->assertStringContainsString("\$table->foreignId('person_id')->index()->constrained('people')", $contents);
    }

    public function test_pivot_needs_two_tables(): void
    {
        $this->artisan('make:migration:pivot', ['tableOne' => 'tags', 'tableTwo' => 'tag', '--path' => $this->relative])->assertFailed();

        $this->assertSame([], $this->migrations());
    }

    public function test_an_unclear_name_fails_and_writes_nothing(): void
    {
        $this->artisan('make:migration:schema', ['name' => 'rename_posts_table', '--path' => $this->relative])
            ->expectsOutputToContain('Could not determine what you are trying to do')
            ->assertFailed();

        $this->assertSame([], $this->migrations());
    }

    public function test_the_default_folder_is_database_migrations(): void
    {
        $folder = $this->app->databasePath('migrations');
        $before = glob($folder.'/*.php') ?: [];

        try {
            $this->artisan('make:migration:schema', ['name' => 'create_ruvelo_default_folder_table'])->assertSuccessful();

            $this->assertCount(1, glob($folder.'/*_create_ruvelo_default_folder_table.php') ?: []);
        } finally {
            foreach (array_diff(glob($folder.'/*.php') ?: [], $before) as $file) {
                unlink($file);
            }
        }
    }

    public function test_path_takes_backslashes_and_an_absolute_path(): void
    {
        $this->artisan('make:migration:schema', ['name' => 'create_dogs_table', '--path' => '\\'.str_replace('/', '\\', $this->relative)])->assertSuccessful();
        $this->travel(1)->seconds();
        $this->artisan('make:migration:schema', ['name' => 'create_cats_table', '--path' => $this->folder()])->assertSuccessful();

        $this->assertCount(2, $this->migrations());
    }

    public function test_model_is_only_made_when_asked(): void
    {
        $models = $this->app->path('Models');
        $made = [];

        try {
            foreach (['Dog' => null, 'Cat' => 'true', 'Bird' => '1'] as $model => $value) {
                $this->artisan('make:migration:schema', ['name' => 'create_'.strtolower($model).'s_table', '--model' => $value, '--path' => $this->relative])->assertSuccessful();
                $this->assertFileExists($made[] = $models.'/'.$model.'.php');
            }

            foreach (['Fish' => 'false', 'Frog' => '0'] as $model => $value) {
                $this->artisan('make:migration:schema', ['name' => 'create_'.strtolower($model).'s_table', '--model' => $value, '--path' => $this->relative])->assertSuccessful();
                $this->assertFileDoesNotExist($models.'/'.$model.'.php');
            }

            $this->artisan('make:migration:schema', ['name' => 'create_snakes_table', '--path' => $this->relative])->assertSuccessful();
            $this->assertFileDoesNotExist($models.'/Snake.php');

            // Only a create makes one: Dog exists already, and make:model would fail on it.
            $this->artisan('make:migration:schema', ['name' => 'add_age_to_dogs_table', '-s' => 'age:integer', '--model' => 'true', '--path' => $this->relative])
                ->expectsOutputToContain('--model only applies to create migrations')
                ->assertSuccessful();
            $this->artisan('make:migration:schema', ['name' => 'add_age_to_horses_table', '-s' => 'age:integer', '--model' => 'true', '--path' => $this->relative])->assertSuccessful();
            $this->assertFileDoesNotExist($models.'/Horse.php');
        } finally {
            array_map(fn (string $file) => $this->files->delete($file), $made);
        }
    }

    public function test_the_old_class_names_still_resolve(): void
    {
        $this->assertInstanceOf(MigrationMakeCommand::class, $this->app->make(\Laracasts\Generators\Commands\MigrationMakeCommand::class));
        $this->assertTrue(is_a(GeneratorsServiceProvider::class, \Ruvelo\Generators\GeneratorsServiceProvider::class, true));
        $this->assertSame(['action' => 'create', 'table' => 'posts'], (new NameParser)->parse('create_posts_table'));
    }

    private function folder(): string
    {
        return $this->app->basePath($this->relative);
    }

    /** @return list<string> */
    private function migrations(): array
    {
        $files = glob($this->folder().'/*.php') ?: [];
        sort($files);

        return $files;
    }

    private function onlyMigration(): string
    {
        $files = $this->migrations();
        $this->assertCount(1, $files);

        return $files[0];
    }

    private function migrate(): void
    {
        $this->artisan('migrate', ['--path' => $this->folder(), '--realpath' => true])->assertSuccessful();
    }

    private function rollback(): void
    {
        $this->artisan('migrate:rollback', ['--path' => $this->folder(), '--realpath' => true, '--step' => 1])->assertSuccessful();
    }
}
