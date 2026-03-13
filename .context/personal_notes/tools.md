# dedoc/scramble

Generate API documentation for your Laravel project automatically.

- Run: `ddev php artisan scramble:analyze`
- Docs will be generated in `public/docs` (default).
- Open `/docs/api` in your browser to view the documentation.
- Customize output via config in `config/scramble.php` if needed.

# boost mcp

Run the Model Context Protocol (MCP) server for advanced Laravel tooling.

- Run: `ddev artisan boost:mcp`
- The MCP server will start and provide enhanced code intelligence and automation features.
- Use MCP features in your editor or via API as needed.

# ddev

Common DDEV commands and examples for local development.

- Start the project environment: `ddev start`
- Restart services (useful after config changes): `ddev restart`
- Stop the environment: `ddev stop`
- Show project info (URLs, service status): `ddev describe`
- SSH into the web container: `ddev ssh`
- Run a command inside the container: `ddev exec <command>` (or `ddev ssh -c "<command>"`)
- Run composer inside the container: `ddev composer install`
- Run frontend dev build inside the container: `ddev npm run dev`

Tip: If you change configuration files (e.g. `.ddev/config.yaml`), run `ddev restart` to apply them.

# Schedule

- ddev php artisan schedule:list
- ddev artisan queue:work
    - is currently used for email sending

# Tests

- ddev artisan test --compact

# Cache

### redis cache

- ddev redis-cli FLUSHDB

### laravel cache

- ddev artisan cache:clear

# pint

- in project root run :vendor/bin/pint --dirty (no ddev required)
