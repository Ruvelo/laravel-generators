# Contributing to Laravel Generators

Thanks for helping! Bug reports, docs fixes and features are all welcome.

## Before you start

- **A migration that comes out wrong:** [open an issue](https://github.com/Ruvelo/laravel-generators/issues/new) with the command you ran, the migration you got, the one you expected, and your Laravel version.
- **Features:** open an issue first if it's more than a small change, so we can agree on the shape before you spend time on it.
- **Security issues:** don't open an issue. See [SECURITY.md](https://github.com/Ruvelo/.github/blob/main/SECURITY.md).

## Setup

You need PHP 8.3+, the `pdo_sqlite` extension and Composer.

```bash
git clone https://github.com/<you>/laravel-generators && cd laravel-generators
composer install
composer check
```

`composer check` runs exactly what CI runs:

| Command | What it does |
|---|---|
| `composer test` | PHPUnit, through Orchestra Testbench |
| `composer lint` | Code style check (Laravel Pint) |
| `composer format` | Fix code style |
| `composer analyse` | Static analysis (PHPStan level 8 with Larastan) |

## Making a change

1. Branch from `main`.
2. Write a test that fails without your change: `tests/Unit` for the parsers and the builder, `tests/Feature/CommandsTest.php` for a migration that should run and roll back.
3. Keep laracasts/generators' API working: its commands, options, `--schema` syntax and class names are what apps moving over rely on. If a change alters the migrations written, add it to the table in the README.
4. Run `composer format` and `composer check`.
5. Add a line under **Unreleased** in [CHANGELOG.md](CHANGELOG.md).
6. Open the pull request.

## Where things live

| Path | What |
|---|---|
| `src/Migrations/NameParser.php` | Reads the action and table from a migration's name |
| `src/Migrations/SchemaParser.php` | Reads `--schema` into columns |
| `src/Migrations/SyntaxBuilder.php` | Writes the bodies of `up()` and `down()` |
| `src/Commands/` | `make:migration:schema` and `make:migration:pivot` |
| `stubs/` | The migration files they fill in (an app's own `stubs/migration.schema.stub` and `migration.pivot.stub` win) |
| `src/LegacyAliases.php` | laracasts/generators' class names |
