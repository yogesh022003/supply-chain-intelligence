# SCGence

SCGence is a supply chain disruption simulator for procurement and operations teams. It estimates which orders a supplier outage would delay and shows the cost and delivery impact of recovery options.

The local manager demo represents the fictional Oakline Industries. It uses PHP 8.5, Laravel 13, Blade, plain CSS, and XAMPP MariaDB (database SCGence). The workspace has Overview, Simulations, Recovery Plans, Affected Orders, Supply Network, and Marketplace pages. Running an outage against seeded orders saves it to Simulation History. Open any saved run to review its recovery plans or affected orders. Overview also shows six months of sample material usage and supplier deal history.

A shared /login page serves Manager, Invoice team, and Production team accounts. Manager can open SCGence, Invoice Review, and Production and can review invoices and perform payment actions. Invoice team can open only Invoice Review and cannot perform payments. Production team can open only Factory and Delivery. All workspace routes enforce these permissions server-side; the arrow menu shows only permitted workspaces. Organization tenancy, CSV imports, and recovery approval/execution remain future work.

Supply Network shows sample supplier pricing, upcoming deliveries, and receipt history when a supplier is selected.

Marketplace lists the four sample suppliers and saves purchase requests with quantity, price, and a requested delivery deadline. Recurring requests use an interval in days and an end date. Purchases are stored locally as pending supplier confirmation. Each delivery links to an invoice-review order using the saved supplier, material, quantity, and price. Marketplace history shows invoice status and links to Invoice Review. Supplier confirmation and receiving purchases into inventory remain future integrations.

Invoice Review adapts the separate invoice project's PDF intake, line comparison, corrections, supplier correction PDFs and reply logging, revision history, and payment queue. All purchasing and order history live in SCGence Marketplace, with Buy materials and Order history tabs and individual order details. Placing a purchase immediately sends a labeled demo invoice to Invoice Review and opens a centered confirmation dialog with a blurred backdrop. Invoice team and Manager review invoices and request payment; only Manager manages supplier contacts, records external payments, simulates payments, or returns an invoice for review. Marketplace shows Payment pending until the linked invoice is paid, then green ✓ Payment done. Email drafts require manual sending. No bank/payment provider is connected. Existing records in the original invoice project's database are not imported.

Each workspace feature has its own controller and model. Shared scenario handling lives in `SimulationScenario`, and `DisruptionSimulator` calculates outage outcomes. The feature map and request workflows are documented in [logic..md](logic..md).

Production uses SCGence's header, compact typography, teal palette, and page background. Its Factory tab separates products in production from products ready to deliver, including batch references, original completed quantities, remaining ready quantities, dates, and unit totals. `ProductionBatch` stores six labeled sample batches for Pune Factory on the 15 December 2026 snapshot; `FactoryController` prepares the page. Delivery, through `ProductionDeliveryController`, lets the manager assign one of three fictional partners and their one truck each, load mixed products within capacity, and choose Mumbai or Bengaluru Warehouse. Dispatches reduce available factory quantities atomically and appear in dispatch history. Warehouse goods receipt, stock updates, live fleet scheduling, and carrier tracking are future work. Marketplace purchases, invoices, and simulations remain separate.

Invoice Review no longer has order creation/list/intake routes or a purchase section. Historical order snapshots remain as invoice comparison data. New Marketplace deliveries each have one linked invoice, including recurring deliveries. Run `php artisan marketplace:sync-invoices` once after upgrading to populate missing invoices for existing Marketplace purchases. Run `php artisan queue:restart` after code changes so the background worker loads new generation jobs.

## Run locally

Start XAMPP MySQL/MariaDB, run php artisan serve --host=127.0.0.1, and visit http://127.0.0.1:8000/login. For a fresh checkout, install Composer dependencies, copy .env.example to .env, generate the key, create database SCGence in local MySQL/MariaDB, and run php artisan migrate --seed. PHPUnit is forced to SQLite in-memory and tests refuse the application database. Use php artisan test for checks.

Production sample batches and delivery partners are included in the default seeder. To add them to an existing migrated workspace without reseeding the rest of the demo, use `php artisan db:seed --class=ProductionSeeder` and `php artisan db:seed --class=ProductionDeliverySeeder`. Repeated runs do not duplicate or overwrite existing batches, partners, or trucks. Partner phone numbers are visibly masked sample placeholders.

For local demo accounts and supplier catalogs run php artisan db:seed --class=InvoiceWorkspaceSeeder. Existing Admin/Staff accounts are migrated to manager/invoice_team without changing IDs or password hashes. Production team uses production_team. Provision accounts with php artisan user:create someone@example.com --role=manager (or invoice_team/production_team); it prompts for name/password. DEMO_QUICK_SIGN_IN=true enables three fixed demo buttons only in local direct-loopback requests without forwarding headers. Restart web/queue processes after changing .env. Invoice extraction still requires pdftotext and php artisan queue:work --timeout=75. PDFs remain private; optional OPENAI_API_KEY enables text submission to the configured extraction model.

## Database transfer

The original SQLite database was copied into SCGence before the role migration: 472 records across 34 data tables, with matching normalized row hashes and foreign-key checks. The original SQLite file is retained. SQLite/environment backups and a table-count/hash report are under storage/app/private/migration-backups. scripts/copy-sqlite-to-mysql.php is a CLI-only transfer utility that refuses nonempty destination tables; it does not reset data. Existing invoice PDFs keep their original private paths. Never use migrate:fresh on the application database.

## Project Layout

- Use [interface.md](interface.md) for screens, colors, and interaction design.
- Use [rules.md](rules.md) for permissions, policy, and constraints.
- Use [logic..md](logic..md) for feature behavior, data, and calculations.

Open the document that owns the question. For changes, discuss the proposal and affected files, wait for explicit approval, use PHP and Laravel, and update the relevant documents alongside the code.
