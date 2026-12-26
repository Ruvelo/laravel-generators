<p align="center">
  <a href="#moving-from-laracastsgenerators"><strong>Moving from laracasts/generators</strong></a> &nbsp;&nbsp;&nbsp;
  <a href="#the-schema"><strong>The schema</strong></a> &nbsp;&nbsp;&nbsp;
  <a href="CHANGELOG.md"><strong>Changelog</strong></a>
</p>

<p align="center">
  <a href="https://github.com/Ruvelo/laravel-generators/actions/workflows/tests.yml"><img src="https://github.com/Ruvelo/laravel-generators/actions/workflows/tests.yml/badge.svg" alt="Tests"></a>
  <img src="https://img.shields.io/badge/Laravel-12%20%7C%2013-3d4eff" alt="Laravel 12 | 13">
  <img src="https://img.shields.io/badge/PHP-8.3%2B-3d4eff" alt="PHP 8.3+">
  <img src="https://img.shields.io/badge/PHPStan-level%208-3d4eff" alt="PHPStan level 8">
  <a href="LICENSE"><img src="https://img.shields.io/badge/license-MIT-3d4eff" alt="MIT license"></a>
</p>

# Laravel Generators

Write the columns in the command, get a migration you can run: `make:migration:schema` and `make:migration:pivot`, with the API of `laracasts/generators`. That package stops at Laravel 10. This one is for Laravel 12 and 13, writes migrations the way Laravel's own `make:migration` does, and its rollbacks work when there are foreign keys.

Built to [the Ruvelo Five](https://ruvelo.github.io/#five): compact, correct, clear, complete, customisable.

## Quick start

```
composer require --dev ruvelo/laravel-generators
```

```
php artisan make:migration:schema create_posts_table --schema="user_id:foreignId:constrained, title:string, body:text, published_at:timestamp:nullable"
```

```php
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained();
            $table->string('title');
            $table->text('body');
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('posts');
    }
};
```

There's nothing to publish or configure.

Coming from laracasts/generators? Swap the package; the commands and the syntax are the same. See [Moving from laracasts/generators](#moving-from-laracastsgenerators).

## Commands

| Command | Writes |
|---|---|
| `make:migration:schema create_posts_table --schema="…"` | `Schema::create()` with an `id`, the columns and `timestamps`; `down()` drops the table |
| `make:migration:schema add_votes_to_users_table --schema="…"` | `Schema::table()` adding the columns; `down()` drops them |
| `make:migration:schema remove_votes_from_users_table --schema="…"` | `Schema::table()` dropping the columns; `down()` adds them back as described |
| `make:migration:schema drop_posts_table` | `Schema::dropIfExists()`; `down()` is left for you to fill in |
| `make:migration:pivot tags posts` | The `post_tag` table: `post_id` and `tag_id`, both keyed to their table with cascading deletes, as the primary key |

The name says what to do. It starts with `create` or `make`; `add`, `append`, `update` or `insert`; or `remove`, `delete`, `destroy` or `drop`. For a create, the table is everything between `create_` and an optional `_table`, as Laravel reads it: `create_terms_of_service_table` creates `terms_of_service`. Otherwise it is the last word or words, before an optional `_table` and after `to`, `from`, `into`, `and`, `with`, `for`, `in`, `of` or `on`: `insert_votes_into_users_table` changes `users`. A drop with none of those, like `drop_posts_table`, drops the whole table; give it `--schema` to drop only those columns. Give the pivot command the two tables in any order: the table name is their singular names in alphabetical order, as `belongsToMany()` expects.

| Option | |
|---|---|
| `--schema`, `-s` | The columns: see below |
| `--model` | Also run `make:model` for the table: `Post` for `posts`. `--model=true` works too. Create migrations only: on others it's skipped with a warning |
| `--path` | The folder for the migration, relative to the app root: `--path=database/migrations/billing`. Both commands |

## Your own stubs

To change the file the commands write, put your own stub in the app's `stubs/` folder: `stubs/migration.schema.stub` for `make:migration:schema`, `stubs/migration.pivot.stub` for `make:migration:pivot`. Start from the package's (`vendor/ruvelo/laravel-generators/stubs/migration.stub` and `pivot.stub`) and keep the placeholders: `{{ up }}` and `{{ down }}`; `{{ pivotTable }}`, `{{ columnOne }}`, `{{ columnTwo }}`, `{{ tableOne }}` and `{{ tableTwo }}`. Without them the package's stubs are used.

The parsers come from the container, so an app can bind its own `NameParser`, `SchemaParser` or `SyntaxBuilder`.

## The schema

A comma-separated list of columns, each `name:type`, then any modifiers:

```
name:type(arguments):modifier:modifier(value)
```

```
title:string
title:string(100)
price:decimal(8,2):default(0)
email:string:unique
excerpt:text:nullable
starts_at:time:default('09:00')
user_id:foreignId:constrained:cascadeOnDelete
```

The type is any [column method](https://laravel.com/docs/migrations#available-column-types) of Laravel's `Blueprint`, its arguments come after the column name, and each modifier is a method chained after it: `price:decimal(8,2):default(0)` is `$table->decimal('price', 8, 2)->default(0)`. A column with no type is a string.

### Foreign keys

`foreignId` and `constrained` are usually all you need. The original's shortcut still works: `:foreign` adds a constraint on the table named after the column.

```
--schema="user_id:unsignedBigInteger:foreign"
```

```php
$table->unsignedBigInteger('user_id');
$table->foreign('user_id')->references('id')->on('users');
```

Rolling back drops the key before the column.

## Moving from laracasts/generators

```
composer remove --dev laracasts/generators
composer require --dev ruvelo/laravel-generators
```

That's all. The commands, their options and the `--schema` syntax are the same, and `Laracasts\Generators\…` class names answer as this package's classes, for an app that registers the provider itself or extends a command. Nothing loads until an old name is used.

Migrations you already generated are yours: nothing about them changes.

### What changed, on purpose

The tables and columns are the same. These are the differences:

| | laracasts/generators | Now |
|---|---|---|
| Laravel 12 and 13 | Doesn't install: its last release stops at 10 | Supported |
| The migration | A named class, `class CreatePostsTable extends Migration`, then `composer dump-autoload` | An anonymous class with `void` return types and the `Schema` import, as `make:migration` writes it. No dump-autoload |
| The id | `$table->bigIncrements('id')`, even when the schema has its own `id` | `$table->id()`, the same column, left out when the schema has one |
| Pivot columns | `unsignedBigInteger()->index()` and `foreign()->references()->on()->onDelete('cascade')` | `foreignId()->index()->constrained()->cascadeOnDelete()`: the same |
| Rolling back a `:foreign` column | Dropped the column twice and left the key: failed | Drops the key, then the column |
| `--model` with no value; `--model=false` | No model; a model | A model; no model |
| `--path` | Appended to the app root as typed | Relative to the app root with or without a leading `/`, `\` or `/`, or absolute inside the app |
| `--schema` with double spaces, a trailing comma or `default('09:00')` | A column named ` title`, an empty column, a value split at the colon | Read as meant |
| A column with no type | `$table->('title')` | `$table->string('title')` |
| A name it can't read, or a type that isn't a method | An exception; or a file that doesn't parse | An error naming it, and no file |
| `create_terms_of_service_table` | The table `service` | The table `terms_of_service`, as `make:migration` reads it |
| `drop_posts_table` with no `--schema` | Empty `Schema::table()` blocks | `Schema::dropIfExists('posts')` |
| `--model` on an add or remove migration | Ran `make:model`, which fails when the model exists | No model: create migrations only |
| Laravel | 6 to 10 | 12 and 13 |

## Laravel Boost

The package ships guidelines for [Laravel Boost](https://github.com/laravel/boost), so AI coding assistants in your project use these commands and their syntax. Run `php artisan boost:install` after installing.

## Requirements

- PHP 8.3+
- Laravel 12 or 13

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md). Run `composer check` before sending a pull request.

## Credits

- [François Bultez](https://github.com/francoisbultez)
- The commands come from [laracasts/generators](https://github.com/laracasts/Laravel-5-Generators-Extended), by Jeffrey Way, maintained by Cristian Tabacitu and the Backpack for Laravel team, MIT licensed.

## License

MIT, as the original. See [LICENSE](LICENSE) and [NOTICE](NOTICE).
