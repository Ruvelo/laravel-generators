<?php

declare(strict_types=1);

namespace Ruvelo\Generators\Commands;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputOption;

#[AsCommand(name: 'make:migration:pivot')]
class PivotMigrationMakeCommand extends Command
{
    use WritesMigrations;

    /** @var string */
    protected $name = 'make:migration:pivot';

    /** @var string */
    protected $description = 'Create a new migration pivot class';

    public function __construct(protected Filesystem $files)
    {
        parent::__construct();
    }

    /**
     * `make:migration:pivot tags posts` writes create_post_tag_pivot_table:
     * the singular names, in alphabetical order, as Eloquent's belongsToMany()
     * expects them.
     */
    public function handle(): int
    {
        // Singular name => the table it comes from, in alphabetical order.
        $tables = [];

        foreach (['tableOne', 'tableTwo'] as $argument) {
            $table = strtolower(trim($this->text($argument)));
            $tables[Str::singular($table)] = $table;
        }

        if (count($tables) < 2) {
            $this->components->error('Give two different tables.');

            return self::FAILURE;
        }

        ksort($tables, SORT_STRING);

        $columns = array_map('strval', array_keys($tables));
        $plural = array_values($tables);

        $pivot = implode('_', $columns);

        $stub = $this->files->get($this->stubPath('migration.pivot.stub', 'pivot.stub'));

        $contents = $this->fill($stub, [
            'pivotTable' => $pivot,
            'columnOne' => $columns[0],
            'columnTwo' => $columns[1],
            'tableOne' => $plural[0],
            'tableTwo' => $plural[1],
        ]);

        return $this->writeMigration($this->files, 'create_'.$pivot.'_pivot_table', $contents) === null
            ? self::FAILURE
            : self::SUCCESS;
    }

    /**
     * @return list<array{0: string, 1: int, 2: string}>
     */
    protected function getArguments(): array
    {
        return [
            ['tableOne', InputArgument::REQUIRED, 'The name of the first table.'],
            ['tableTwo', InputArgument::REQUIRED, 'The name of the second table.'],
        ];
    }

    /**
     * @return list<array{0: string, 1: string|null, 2: int, 3: string, 4: mixed}>
     */
    protected function getOptions(): array
    {
        return [
            ['path', null, InputOption::VALUE_OPTIONAL, 'The folder to write the migration in, relative to the app root', null],
        ];
    }
}
