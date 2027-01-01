# Local development and test commands

## Runtime and setup

- PHP 8.4 or newer, Node.js 22.12+ (or supported Node 20.19+), Composer and npm.
- `composer install` installs the locked PHP dependencies and generates TCPDF 7 font assets when necessary. The font generator uses Composer/network access. `composer pdf:fonts` can retry the step.
- `npm ci` and `npm run build` install and compile locked frontend dependencies.
- For Herd Pro MySQL, use `herd services:create mysql` if a service is not installed, `herd site:services database <service>`, `herd db:create laravelcv`, and `herd db:use laravelcv` as applicable. Preserve or migrate an existing database before switching; credentials and service selection are local `.env` settings. Run `php artisan migrate` against the intended application database. Automated tests use a separate database on the same server; create it once with `herd db:create laravelcv_testing`. Parallel runs add `laravelcv_testing_test_*` databases by themselves. PHPUnit sets a 512 MB memory limit per worker so PDF font loading behaves consistently across platforms. Configure an adequate PHP memory limit for the application runtime as well.

## Testing

| Command | Behavior |
| --- | --- |
| `composer test` / `composer test:full` | Real parallel full-suite regression, TIA disabled. |
| `composer test:fast` | Experimental TIA with enabled PCOV first, otherwise Xdebug coverage; full run if neither is present. |
| `composer test:baseline` | Rebuild the selected coverage driver's dependency graph from scratch. |

For repeatable benchmarks, append `-- --processes=6`. Optional `--profile` is supported. The driver is selected at runtime, not through a required Composer extension or an absolute path. Local graphs are separated under the ignored `.pest/tia/pcov` and `.pest/tia/xdebug` directories. PCOV and Xdebug coverage must not collect concurrently. `composer test:full` is mandatory for integration and release gates and high-risk changes; do not count replayed tests as executed cases. Rebuild the graph when local fixtures or environment/runtime change. See `.ai/rules/testing.md` for the shared policy.

Run `composer audit` and `npm audit` after dependency updates, `npm run build` for frontend changes, and check editor behavior in a browser. To update all registered AI guidelines and skills, use `php artisan boost:update --no-discover --no-interaction` and `php artisan boost:index-rules`. Herd MCP is configured locally using `herd mcp:install` as needed.
