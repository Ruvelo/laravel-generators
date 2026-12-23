<?php

declare(strict_types=1);

namespace Ruvelo\Generators\Commands;

use Illuminate\Filesystem\Filesystem;

/**
 * @internal
 */
trait WritesMigrations
{
    /**
     * Writes database/migrations/{timestamp}_{name}.php, or the same in
     * --path: a folder relative to the app's root, or an absolute one inside
     * it. Slashes go either way.
     */
    protected function writeMigration(Filesystem $files, string $name, string $contents): ?string
    {
        $path = $this->migrationFolder().'/'.now()->format('Y_m_d_His').'_'.$name.'.php';

        if ($files->exists($path)) {
            $this->components->error(sprintf('Migration [%s] already exists.', $path));

            return null;
        }

        $files->ensureDirectoryExists(dirname($path));
        $files->put($path, $contents);

        $this->components->info(sprintf('Migration [%s] created successfully.', $path));

        return $path;
    }

    protected function migrationFolder(): string
    {
        $path = $this->option('path');

        if (! is_string($path) || trim($path) === '') {
            return $this->laravel->databasePath('migrations');
        }

        $path = rtrim(str_replace('\\', '/', trim($path)), '/');
        $root = rtrim(str_replace('\\', '/', $this->laravel->basePath()), '/');

        if ($path === $root || str_starts_with($path, $root.'/')) {
            return $path;
        }

        return $root.'/'.ltrim($path, '/');
    }

    protected function text(string $argument): string
    {
        $value = $this->argument($argument);

        return is_string($value) ? $value : '';
    }

    /**
     * @param  array<string, string>  $replacements  Placeholder name => value
     */
    protected function fill(string $stub, array $replacements): string
    {
        foreach ($replacements as $placeholder => $value) {
            $stub = str_replace('{{ '.$placeholder.' }}', $value, $stub);
        }

        return $stub;
    }
}
