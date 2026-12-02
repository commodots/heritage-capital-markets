# Heritage Capital Markets

The Heritage Capital Markets website and content-management system (CMS) are built with Laravel, Inertia.js, and Vue 3. The application serves the public website, account-opening forms, market information, news and research, and a permission-controlled admin area.

## Documentation

- [Project and Admin Guide](docs/PROJECT_GUIDE.md) — project structure, public features, admin navigation, editing workflows, and operational notes.

## Development

Requirements: PHP 8.2+, Composer, Node.js, and npm. Configure the local environment in `.env` before running the application.

```sh
composer run setup
composer run dev
```

The development script starts Laravel, the queue listener, Laravel log output, and Vite. To run the checks separately:

```sh
composer test
npm run build
```

## Operational notes

- Account-submission email and newsletter campaigns are queued. Production must configure a real mail transport and a persistent queue, such as `QUEUE_CONNECTION=database`, and keep a queue worker running.
- The public market ticker displays active stock quotes and market indices entered through the admin tools. It does not invent fallback prices.
- CSV market-data imports are previewed and validated before commit. Market-index API imports remain disabled unless HCML approves the integration and configures the required HTTPS endpoint.
- Account-opening applications and their supporting KYC documents are stored privately and accessed through authorized admin routes. Public downloadable forms and documents use the public media library.

See the [Project and Admin Guide](docs/PROJECT_GUIDE.md) for screen-by-screen instructions and additional workflow details.
