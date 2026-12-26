<?php

declare(strict_types=1);

namespace Ruvelo\Generators\Commands;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;
use Ruvelo\Generators\GeneratorException;
use Ruvelo\Generators\Migrations\NameParser;
use Ruvelo\Generators\Migrations\SchemaParser;
use Ruvelo\Generators\Migrations\SyntaxBuilder;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputOption;

#[AsCommand(name: 'make:migration:schema')]
class MigrationMakeCommand extends Command
{
    use WritesMigrations;

    /** @var string */
    protected $name = 'make:migration:schema';

    /** @var string */
    protected $description = 'Create a new migration class and apply schema at the same time';

    public function __construct(protected Filesystem $files)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $name = Str::snake(trim($this->text('name')));
        $meta = $this->laravel->make(NameParser::class)->parse($name);

        try {
            $schema = $this->laravel->make(SchemaParser::class)->parse($this->schemaOption());
            $body = $this->laravel->make(SyntaxBuilder::class)->create($schema, $meta);
        } catch (GeneratorException $e) {
            $this->components->error($e->getMessage());

            return self::FAILURE;
        }

        $stub = $this->files->get($this->stubPath('migration.schema.stub', 'migration.stub'));

        if ($this->writeMigration($this->files, $name, $this->fill($stub, $body)) === null) {
            return self::FAILURE;
        }

        if ($this->wantsModel()) {
            if ($meta['action'] === 'create') {
                $this->call('make:model', ['name' => Str::studly(Str::singular($meta['table']))]);
            } else {
                $this->components->warn('No model made: --model only applies to create migrations.');
            }
        }

        return self::SUCCESS;
    }

    private function schemaOption(): ?string
    {
        $schema = $this->option('schema');

        return is_string($schema) ? $schema : null;
    }

    /**
     * `--model`, `--model=true` and `--model=1` ask for one; leaving the
     * option out, `--model=false` and `--model=0` don't.
     */
    private function wantsModel(): bool
    {
        $model = $this->option('model');

        if ($model === false) {
            return false;
        }

        return $model === null || filter_var($model, FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * @return list<array{0: string, 1: int, 2: string}>
     */
    protected function getArguments(): array
    {
        return [
            ['name', InputArgument::REQUIRED, 'The name of the migration, like create_posts_table or add_votes_to_users_table'],
        ];
    }

    /**
     * @return list<array{0: string, 1: string|null, 2: int, 3: string, 4: mixed}>
     */
    protected function getOptions(): array
    {
        return [
            ['schema', 's', InputOption::VALUE_OPTIONAL, 'The columns, like "title:string, body:text:nullable, user_id:foreignId:constrained"', null],
            ['model', null, InputOption::VALUE_OPTIONAL, 'Also create a model for the table (create migrations only)', false],
            ['path', null, InputOption::VALUE_OPTIONAL, 'The folder to write the migration in, relative to the app root', null],
        ];
    }
}
