<?php

declare(strict_types=1);

namespace Ruvelo\Generators;

/**
 * Answers for laracasts/generators' class names, so an app that lists
 * `Laracasts\Generators\GeneratorsServiceProvider` itself, or extends one of
 * its commands, runs unchanged.
 *
 * Registered by Composer's autoloader. Lazy: nothing loads until an old name
 * is used. composer.json conflicts with the old package, so the names are
 * free.
 *
 * @internal
 */
final class LegacyAliases
{
    private const NAMESPACE = 'laracasts\\generators\\';

    /** @var array<string, class-string> Lower-case name, after the namespace => class */
    private const CLASSES = [
        'generatorsserviceprovider' => GeneratorsServiceProvider::class,
        'generatorexception' => GeneratorException::class,
        'commands\\migrationmakecommand' => Commands\MigrationMakeCommand::class,
        'commands\\pivotmigrationmakecommand' => Commands\PivotMigrationMakeCommand::class,
        'migrations\\nameparser' => Migrations\NameParser::class,
        'migrations\\schemaparser' => Migrations\SchemaParser::class,
        'migrations\\syntaxbuilder' => Migrations\SyntaxBuilder::class,
    ];

    private static bool $registered = false;

    public static function register(): void
    {
        if (self::$registered) {
            return;
        }

        self::$registered = true;

        spl_autoload_register(static function (string $class): void {
            $name = strtolower(ltrim($class, '\\'));

            if (str_starts_with($name, self::NAMESPACE) && isset(self::CLASSES[$name = substr($name, strlen(self::NAMESPACE))])) {
                class_alias(self::CLASSES[$name], $class);
            }
        });
    }
}
