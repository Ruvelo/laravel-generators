## ruvelo/laravel-generators

`make:migration:schema` and `make:migration:pivot`, with the columns in the command. It replaces `laracasts/generators`: same commands and `--schema` syntax.

@verbatim
<code-snippet name="Migrations" lang="bash">
php artisan make:migration:schema create_posts_table --schema="user_id:foreignId:constrained, title:string(150), body:text, published_at:timestamp:nullable" --model
php artisan make:migration:schema add_votes_to_posts_table --schema="votes:integer:default(0)"
php artisan make:migration:schema remove_votes_from_posts_table --schema="votes:integer:default(0)"
php artisan make:migration:pivot tags posts   # post_tag, post_id + tag_id
</code-snippet>
@endverbatim

- The name decides: `create_…`/`make_…` creates the table (with `id()` and `timestamps()`), `add_…_to_…` adds columns, `remove_…_from_…` drops them. Anything else is an error.
- Each column is `name:type(arguments):modifier:modifier(value)`: the type and modifiers are `Blueprint` methods. Separate columns with commas.
- For `remove_…`, describe the columns as they are, so `down()` can add them back.
- `--model` also runs `make:model`; `--path=database/migrations/billing` writes elsewhere.
- Review the file it writes, then run `php artisan migrate`.
