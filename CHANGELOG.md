# Changelog

All notable changes to this project are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the project uses
[Semantic Versioning](https://semver.org/).

## [Unreleased]

## [1.1.0] - 2026-12-26

### Added

- The app's own stubs: `stubs/migration.schema.stub` and `stubs/migration.pivot.stub` are used when they exist.
- `into` reads as a connector: `insert_votes_into_users_table` changes `users`.
- `NameParser`, `SchemaParser` and `SyntaxBuilder` are resolved through the container, so an app can bind its own.

### Fixed

- A create's table is everything between `create_` and `_table`, as Laravel reads it: `create_terms_of_service_table` creates `terms_of_service`, not `service`, and `create_orders_for_shops_table` creates `orders_for_shops`.
- `drop_posts_table` with no `--schema` writes `Schema::dropIfExists('posts')` instead of empty `Schema::table()` blocks. `NameParser` reports such a name as a `drop`; with `--schema` it drops the columns, as before.
- `--model` only runs `make:model` for create migrations. On add and remove migrations it's skipped with a warning, instead of failing on a model that exists.

## [1.0.0] - 2026-12-24

First release: laracasts/generators' commands, for Laravel 12 and 13 on PHP 8.3+.

### Added

- laracasts/generators' commands: `make:migration:schema {name} --schema= --model --path` and `make:migration:pivot {tableOne} {tableTwo}`, with the same `--schema` syntax (`name:type(arguments):option:option(value)`, the `foreign` shortcut), the same reading of migration names (create/make, add/append/update/insert, remove/delete/destroy/drop) and the same tables, columns and pivot names.
- Its class names keep working: `Laracasts\Generators\GeneratorsServiceProvider`, `GeneratorException`, `Commands\MigrationMakeCommand`, `Commands\PivotMigrationMakeCommand` and `Migrations\NameParser`, `SchemaParser` and `SyntaxBuilder` answer as this package's classes.
- `make:migration:pivot --path`.
- Guidelines for Laravel Boost.

### Changed, from laracasts/generators

- Installs on Laravel 12 and 13. The original's last release allows Laravel 10 at most.
- Migrations are written as Laravel's own `make:migration` writes them: an anonymous class with `void` return types and the `Schema` facade imported. Two migrations with the same name no longer clash, and there is no `composer dump-autoload` after each one.
- `$table->id()` instead of `$table->bigIncrements('id')`: the same column. A schema with its own `id` column (`id:uuid:primary`) replaces it rather than adding a second one.
- Pivot tables use `foreignId()->constrained()->cascadeOnDelete()`: the same columns, index, keys and cascade as before. Each column's key points at its own table, also when singular and plural names sort differently.
- Rolling back a column added with `:foreign`, or bringing back one removed with it, drops the foreign key before the column. The original dropped the column twice and left the key, so the rollback failed.
- `--model` on its own, `--model=true` and `--model=1` make the model; `--model=false` and `--model=0` don't. The original ignored a bare `--model` and made one for `--model=false`.
- `--path` takes a folder relative to the app root with or without a leading slash, backslashes as well as slashes, or an absolute path inside the app. Folders are created as needed.
- Extra spaces and a trailing comma in `--schema` are ignored, a colon inside an option's value (`default('09:00')`) is kept, and a column with no type is a `string`. The original wrote ` title` as a column name, split the value, and wrote `$table->('title')`.
- A type or modifier that isn't a method name, or a migration name the commands can't read, is an error that names it, and nothing is written.

[Unreleased]: https://github.com/Ruvelo/laravel-generators/compare/v1.1.0...HEAD
[1.1.0]: https://github.com/Ruvelo/laravel-generators/compare/v1.0.0...v1.1.0
[1.0.0]: https://github.com/Ruvelo/laravel-generators/releases/tag/v1.0.0
