# Rules for AI agents: lara-well/base

- Namespace `Larawell\Base\`, PHP ^8.5, Laravel 13, Pest + Orchestra Testbench. No migrations; the only database code is the key helpers in `Database/`.
- The envelope is a public contract: `{"type", "code", "data"}` and `message` on errors. Do not add, rename or reorder keys; clients of several applications parse it.
- Error codes are stable snake_case strings. A new built-in code needs a text in `resources/lang/{en,sk}/errors.php` (Slovak formal address, neutral wording: applications override the tone through `base.errors.translations`).
- `ApiExceptionRenderer::render()` decides nothing about hosts or paths; the application chooses the requests in `bootstrap/app.php`. Unexpected exceptions never leak details unless `app.debug` is on.
- The base classes carry behaviour every API of ours needs and nothing project-specific. Keep them small; a helper used by one project belongs to that project.
- `BaseCollection` keeps one shape for all lists: `items` and `meta`. Cursor pagination is the default for large tables.
- Key type: never hardcode `ulid()`, `foreignUlid()` or `HasUlids` in lara-well packages. Migrations use `Keys::*`, models use `HasKey`, validation uses `KeyType::current()->validationRule()`. The type comes only from `base.database.key_type`.
- The service provider lives in `src/Providers/` (namespace `…\Providers`), like in every lara-well package.
- Before a commit: `composer test`, `composer analyse` (Larastan level 8), `composer format`.

## Repository and development
The package has its own repository, `https://github.com/lara-well/base`. Locally it sits in a `lara-well/` folder next to the applications that use it; they link `../lara-well/*` with a Composer path repository (symlink), and their CI clones the public repositories their `composer.lock` takes from that folder.

Run the checks here after `composer install` (the path repository `../*` finds the sibling lara-well packages): `composer test`, `composer analyse`, `composer format`. An application that links the package may run the suite on its own autoloader instead, so the folder needs no `vendor`.

Keep `version` in `composer.json` equal to the newest tag (`0.1.0` and `v0.1.0`): a path repository reads the version from the file, Packagist checks it against the tag. Raise both together with the changelog.
