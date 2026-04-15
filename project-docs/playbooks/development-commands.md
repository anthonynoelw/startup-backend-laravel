# Development Commands

## dedoc/scramble

Generate API documentation for the Laravel project.

- Run: `ddev php artisan scramble:analyze`
- Docs are generated in `public/docs` (default).
- Open `/docs/api` in the browser to review docs.
- Customize output in `config/scramble.php` if needed.

## boost mcp

Run the Model Context Protocol (MCP) server for Laravel tooling.

- Run: `ddev artisan boost:mcp`
- The MCP server provides enhanced code intelligence and automation.

## ddev

Common DDEV commands for local development.

- Start environment: `ddev start`
- Restart services: `ddev restart`
- Stop environment: `ddev stop`
- Show project info: `ddev describe`
- SSH into web container: `ddev ssh`
- Run a container command: `ddev exec <command>` or `ddev ssh -c "<command>"`
- Run composer in container: `ddev composer install`
- Run frontend dev build in container: `ddev npm run dev`

If configuration files change (for example `.ddev/config.yaml`), run `ddev restart`.

## schedule

- `ddev php artisan schedule:list`
- `ddev artisan queue:work` (currently used for email sending)

## tests

- `ddev artisan test --compact`

## cache

### redis cache

- `ddev redis-cli FLUSHDB`

### laravel cache

- `ddev artisan cache:clear`

## pint

- In project root run: `vendor/bin/pint --dirty` (no ddev required)
