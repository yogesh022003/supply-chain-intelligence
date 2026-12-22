# SCGence feature logic

## Feature structure

| Route group | Controller | Model |
| --- | --- | --- |
| Overview | `OverviewController` | `Overview` |
| Simulations | `SimulationController` | `SimulationRun` |
| Recovery Plans | `RecoveryPlanController` | `RecoveryPlan` and shared `SimulationRun` |
| Affected Orders | `AffectedOrderController` | `AffectedOrder` and shared `SimulationRun` |
| Supply Network | `SupplyNetworkController` | `SupplyNetwork` |
| Marketplace | `MarketplaceController` | `Marketplace`, `PurchaseOrder`, and `PurchaseSchedule` |
| Production Factory | `FactoryController` | `ProductionBatch` |
| Production Delivery | `ProductionDeliveryController` | `ProductionDispatch`, `ProductionDispatchItem`, `DeliveryPartner`, `DeliveryTruck`, shared `ProductionBatch` |

`SimulationRun` is the Eloquent model that persists saved runs. The other feature models read existing tables or prepare saved snapshot data for display.

Overview loads the scenario preview through `SimulationScenario` and reporting history through `Overview`. Simulations validates its submission through `SimulationScenario`, calculates the result through `DisruptionSimulator`, and saves it with `SimulationRun::record()`.

Recovery Plans and Affected Orders select a shared saved run through `SimulationRun::selected()`. Their feature models prepare the recovery explanation and order presentation from that snapshot. Supply Network loads supplier and location data through `SupplyNetwork` and uses the shared scenario service for its outage preview.

`routes/web.php` groups each feature with aligned method, URI, and controller-action columns. Controller `index()` methods serve feature pages, and `SimulationController::store()` handles simulation submissions.

## Demo and scenario input

The Oakline sample has two primary material lanes. Each supplier has a material, opening inventory, regular replenishment cadence and quantity, alternate supply lead time, daily capacity, and unit premium. Each dated order belongs to one lane and has a destination warehouse, quantity, and value. The scenario applies to the selected lane. The snapshot and sample orders use fixed dates so a run can be reproduced.

## Daily simulation

Start at the snapshot date with opening inventory. Use inclusive outage start and exclusive end dates. Suppress primary receipts scheduled during the outage. Resume the normal receipt schedule when it ends. Apply receipts before filling orders each day. Process orders by earliest due date and then by order reference. Fill whole orders from pooled usable stock and carry the unfilled queue forward. The run continues after the final deadline to measure recovery.

The wait plan uses only scheduled receipts. The alternate plan buys against the forecast demand gap once alternate stock can arrive, with a daily capacity and per-unit premium. The transfer plan adds a fixed quantity from isolated reserve stock when its transfer can arrive, then buys against the remaining forecast gap. A transfer has a separate per-unit cost. Purchases and transfers are projected only during the outage. The forecast looks through the last outage day and accounts for stock already available or scheduled to arrive.

## Results

The material calculation uses stock and unfilled demand at the start of the outage. Demand includes any backlog and orders due before the outage ends. For the transfer + purchase plan, add reserve units actually transferred to starting stock, then subtract that sum from demand, with a minimum shortfall of zero. The snapshot stores the reserve available, actual transfer, units purchased within capacity and lead time, and any uncovered shortfall.

Recovery Plans compares each baseline late order’s due date with its saved transfer + purchase fulfillment date. Orders with a later date or no recorded fulfillment remain late under this plan. When purchases cover the outage demand and the remaining late orders are due after the outage, the explanation distinguishes that demand window from the later stock arrivals.

A late order fills after its deadline or remains open at the simulation horizon. Count each order once. Revenue exposed is the total value of baseline late orders. Inventory runway counts days from outage start up to the first missed due date within the outage in the wait plan. Display a coverage message when every outage day is covered. Incremental cost includes only the simulated alternative actions. Compare the three plans by late orders, then incremental cost and table order. Show a warehouse breakdown and order dates for the baseline versus the recommended plan.

This model assumes same-day fulfillment once stock is available, a single pooled inventory per selected material, and known daily supply and demand. The network view represents dependency paths. It does not allocate stock between the two shipping destinations. Recovery actions remain simulated.

## Shared scenario and network

Overview and Supply Network calculate a preview with the existing supplier, outage start, and duration query parameters. Omitted parameters use the sample defaults. These previews do not create history entries.

Supply Network draws both primary suppliers and their alternates from the seeded supplier records. It connects them to Pune Factory and connects the factory to the distinct warehouse destinations from sample orders. These links represent the sample network’s supply relationships. A valid scenario marks the selected primary supplier as unavailable. The warehouse risk counts on Overview use the wait plan for that scenario.

## Saved simulations

`SimulationController::destroy()` resolves the selected `SimulationRun` through the numeric DELETE `/simulations/{run}` route, deletes that record (including its result snapshot), then redirects to Simulation History with a deletion message. Canceling the form confirmation submits no request. Invalid or missing run IDs return 404. Deleted runs disappear from result selectors; old Recovery Plans and Affected Orders links to those IDs return 404.

Only a valid Simulations form submission creates a record. Laravel validates the supplier, start date, and duration, calculates the scenario, then stores the inputs, supplier names, and calculated result as a MariaDB snapshot. Invalid submissions preserve the input and return field errors. A successful submission redirects to a blank form and shows the new run first.

Recovery Plans and Affected Orders open a saved snapshot by its `run` query parameter. The two tabs preserve that ID when linking to each other. The stored snapshot includes costs, recommendations, and affected order details so later changes to the sample stock, suppliers, or orders cannot change saved results. With no run selected, both tabs show a selector. An unknown ID returns a not-found response.

## Supplier details and receipts

The location stock snapshot is seeded for 15 December 2026. Pune holds the simulation's opening units by material. Mumbai and Bengaluru hold a sample split of each material's combined warehouse reserve. The display reads that dated snapshot independently of the selected outage.

Supply Network accepts one detail selection at a time. Clicking the active node clears the selection while preserving outage parameters. Factory detail reads the seven completed days of sample material usage before the snapshot. Warehouse detail reads its material reserves and finished product stock on the snapshot date and sums units sold by product for that warehouse across the preceding 30 days. Finished goods and sales are separate from raw material reserves and the outage simulation.

The scheduled delivery total multiplies expected units by the current supplier price per unit. Each receipt total uses its delivered units and its recorded unit price.

Supply Network looks up a supplier by lane ID and primary or alternate role, independently of the outage selection. Primary dates follow the schedule anchored at the demo snapshot. The displayed schedule skips receipts between the start and end of the outage and lists the next three dates on the original cadence. Backup suppliers have no recurring delivery schedule. Seeded receipt records are sample deliveries associated with the relevant supplier role. Their unit prices and current supplier prices are separate from the incremental costs used in recovery plans.

## Overview history

The demo stores monthly material consumption separately from supplier purchase deals. Consumption is the seeded units used for each material. A deal is a single purchase order with a reference, order date, supplier lane, primary or alternate supplier, and quantity ordered.

Overview shows six calendar months ending at the demo snapshot on 15 December 2026. December consumption covers the first 15 days. The monthly chart reads consumption totals per material and month. The supplier chart and table both sum units and count purchase rows per primary or alternate supplier in that same period. The deal table shows the rows used for those totals. Historical fixtures stay independent of the active what-if scenario.

## Production workspace workflow

The shared workspace switcher links to `/production` below Invoice Review. Active-workspace detection excludes `/production` and its subpaths from SCGence's active state. `production.layout` extends the existing SCGence layout, supplying the Production wordmark/home link, Factory and Delivery navigation, and a sample-data footer. SCGence's default navigation remains unchanged.

`FactoryController::index()` obtains view data from `ProductionBatch::factoryData()`. The production_batches table stores unique reference, product, factory, whole original quantity, dispatched_quantity, status, dates, and snapshot date. The model selects the demo snapshot and separates in_production/ready batches. In-production totals sum original quantity; ready totals sum quantity minus dispatched_quantity, excluding exhausted batches. Templates render the supplied data. Production batches have no standalone editing/completion route; only dispatch saves increment dispatched_quantity.

`ProductionSeeder` inserts three in-production batches (36 desks, 72 chairs, 18 cabinets = 126 units) and three ready batches (24 desks, 48 chairs, 12 cabinets = 84 units). All are Pune Factory sample records for 15 December 2026, separate from dated warehouse stock. Reference-based first-or-create makes seeding idempotent and preserves existing values. `DatabaseSeeder` includes ProductionSeeder on a fresh seed.

`ProductionDeliveryController::index()` reads ready-for-dispatch Pune batches, trucks with their partner, the two supported warehouses, a fresh form UUID, and paginated dispatch history with items. `DeliveryPartner::truck()` is a one-to-one relation enforced by the truck table's unique delivery_partner_id. Sample DP-001/TRK-001, DP-002/TRK-002, DP-003/TRK-003 use space capacities 120/160/200. Phone fields are masked sample contacts. Seeders first-or-create their codes without overwriting existing values.

`DeliveryTruck::PRODUCT_POINTS` defines Cabinets=10, Desks=5, Chairs=2. `capacities()` divides truck space by the per-product cost to show individual maximum quantities. A mixed load uses sum(quantity × product cost), not sum of independent product maxima. For TRK-001, 6 cabinets + 30 chairs use 6×10 + 30×2 = 120, exactly 100%. The client previews a percentage; the server compares integer totals to capacity without rounding. The load review disables submission for invalid/empty/over-capacity loads or missing assignment/destination.

`ProductionDeliveryController::store()` validates the form UUID, actual truck, supported warehouse, and up to 100 quantity rows with nonnegative integer values. `ProductionDispatch::place()` filters positive lines, validates canonical batch IDs, sorts them, and hashes truck ID, warehouse, and quantities. An existing matching UUID/hash returns the prior dispatch; changed terms with the same UUID fail. Inside a transaction it checks the server truck/partner and ready batches, validates quantities and mixed capacity, snapshots partner/truck terms and space usage, conditionally increments each batch's dispatched quantity within its remaining balance, and saves item product/reference/quantity/space cost. Any failure rolls back all rows and quantity changes. Concurrent duplicate keys resolve to the same saved dispatch; conditional stock updates guard separate loads.

Dispatch references are DSP-{zero-padded ID}. History uses saved partner/phone/truck terms, item snapshots, and load/capacity values so later catalog edits do not rewrite old shipments. Each save is a recorded load/trip; there is no vehicle scheduling/return state. Warehouse stock changes only when a separately implemented receiving workflow is added. Production dispatches are not Marketplace purchase orders and do not touch invoices, payments, materials, or simulation snapshots.

## Marketplace workflow

Marketplace supplier selection permits zero or one selected supplier. Repeated activation of the selected supplier clears its selection and recalculates the preview without a price. A supplier is still required to submit a purchase request. Deselecting does not reset quantity or recurrence inputs.

`MarketplaceController::index()` loads the supplier catalog through `Marketplace` for Buy materials. `MarketplaceOrderController::index()` reads saved orders with linked invoices and schedules for Order history; `show()` reads an individual purchase's terms and invoice. `PurchaseOrder` is the shared feature model. Each supplier is identified by its lane ID and primary or alternate role. The purchase form calculates a browser preview using the selected supplier's current price.

`MarketplaceController::store()` validates the quantity, requested deadline, and recurrence settings. It reads the catalog price on the server and passes the validated request to `Marketplace::place()`. An order snapshots the supplier name, material, quantity, unit price, requested date, and total. Per-delivery total is quantity multiplied by unit price. These local demo records start as pending supplier confirmation.

The recurring form accepts the first deadline, interval, and end date as independent inputs. It does not derive or overwrite either recurrence field from the other. The preview uses UTC calendar-day arithmetic and waits for valid recurrence inputs before displaying the delivery count and combined cost. The end date's minimum follows the first deadline without changing its entered value.

For recurrence, the first requested date is the first delivery deadline. Add the chosen interval in calendar days until the next date would exceed the end date. Save a `PurchaseSchedule` and one `PurchaseOrder` for each requested date in a single transaction. Every delivery uses the same saved quantity and price. A submitted 7-day schedule beginning 20 December and ending 5 January generates deadlines on 20 December, 27 December, and 3 January.

Each form has a submission UUID. A unique key and request fingerprint detect retries, returning the original purchase totals for the same input. Reusing the UUID for different terms returns a validation error. A failed write rolls back the entire schedule and its orders. The confirmation redirect returns to a blank form, and order history persists in MariaDB.

## Invoice Review integration

`routes/invoice-review.php` mounts the invoice application under /invoice-review. Shared AuthController/User sessions replace the former invoice-only login. RequireWorkspace enforces invoice access for manager/invoice_team, RequireInvoiceReviewer protects review mutations, and RequireManager protects supplier management and payment. SCGence routes require manager; Production routes require manager/production_team. Signed supplier intake remains scoped and independent of workspace sessions.

`PurchaseOrder` represents Marketplace delivery requests. Its creation hook calls `MarketplaceInvoiceBridge::link()` inside the Marketplace transaction. The bridge first-or-creates a supplier by saved name and an `InvoicePurchaseOrder` in `invoice_purchase_orders` with a unique nullable `marketplace_purchase_id`. The number is SCG-PO-{purchase ID}; one line snapshots material slug/code, description, whole quantity, and saved rupee unit price formatted to two decimals. Existing Marketplace purchases are backfilled by the link migration. Retries return the same linked order; schedule rollback also rolls back its invoice-order links. These immutable snapshots retain the order terms when catalog prices change. Invoice-workspace-native orders have no Marketplace link.

`InvoiceWorkspaceController` handles invoice dashboard, uploads, review, corrections, decisions, and history through `InvoicePurchaseOrder`, `Invoice`, and `ReviewEvent`. Its former purchase order creation/list/intake actions are removed. `InvoiceAdminController` manages supplier contact information through `Supplier`; its catalog purchase action is removed. `InvoiceWorkflowController` handles supplier correction requests, replies, revisions, and payments using `SupplierCorrection`, `SupplierReply`, and `InvoiceRevision`. `AuthController` uses `User` for shared role-based sessions. Existing `SupplierInvoiceController` signed intake remains available for legacy orders without invoices; Marketplace now submits its initial demo invoice automatically.

`MarketplaceInvoiceBridge` ensures the linked order has an invoice via `InvoiceIntake::submitMarketplaceDemo()`. Invoice record, initial audit event, and purchase save share a transaction. It queues `GenerateMarketplaceInvoice` after commit, so failed/duplicate purchases create no extra invoice or private file. The generation job checks version/status, renders a labeled PDF from sample billed lines using `DemoInvoiceLines`, conditionally saves its path, and queues extraction after commit. Duplicate jobs discard redundant PDF files; already-versioned invoices cannot be overwritten. Permanent generation failure moves the invoice to needs_review with a manual-entry message. `marketplace:sync-invoices` idempotently supplies missing invoice records for existing purchases.

After placing an order the redirect flashes the delivery count/total, opens the confirmation modal on Buy materials, and offers Order history. `PurchaseOrder::payment_done` derives only from its linked invoice's paid status. History and details render that value. Their read-only status endpoint accepts up to 20 purchase IDs and returns current paid booleans; visible pages poll every five seconds and on focus/visibility return, updating badges without reloading the page. Invoice review/payment does not change supplier confirmation, saved order amounts, or inventory.

`InvoiceIntake` privately stores PDFs and creates a processing invoice, audit event, and queued `ExtractInvoice` job after commit. The job checks invoice version/status, then `InvoiceExtractor` invokes Poppler for selectable text. Without an API key the parser accepts item-code | description | quantity | unit-price lines; optional configured AI returns validated structured fields. Extraction failures keep manual entry available. Finishing extraction increments the version and moves the invoice to needs_review.

`Comparison::run()` matches invoice item codes case-insensitively against saved order lines, or uses staff-selected line mappings. It compares whole quantities and prices in integer paise, detects unmatched/duplicate/missing lines, and checks printed subtotal and tax/total consistency when available. A difference is billed line value minus ordered line value. A Marketplace price of ₹1,450 becomes 145000 paise, so 10 units billed at ₹1,450.50 produces a ₹5 discrepancy. Invoice data corrections retain extraction data and record before/after audit values; they do not edit order terms.

Statuses are processing, needs_review, matched, flagged, awaiting_supplier, ready_to_pay, and paid. `InvoiceTransition` conditionally updates the expected version and allowed status; stale requests fail without overwriting newer work. Staff can prepare a correction PDF/email, record it sent, log a supplier reply, and activate a replacement PDF. Activation archives the prior invoice snapshot/PDF, resets extraction, increments the version, and queues re-extraction after commit. Original supplier replies remain available. Demo generation is explicitly labeled and local-only.

Staff payment requests require a matching comparison, invoice number, and verified payable amount. Payable amount is the stated invoice total, or billed subtotal plus stated tax. Admins record external/simulated payment or return the invoice to review with feedback. Payment status and history do not change Marketplace confirmation or stock. `InvoicePdf` renders proposed/sample PDFs via Dompdf without remote assets. Emails and actual financial transactions occur outside the app.

## Authentication and database migration

AuthController serves /login, validates email/password with Laravel Auth, rejects unrecognized stored roles, regenerates the session, discards stale intended URLs, and redirects using User::homeRoute(). User::canAccessWorkspace() is the central role matrix. RequireWorkspace checks it for every workspace request; RequireManager and RequireInvoiceReviewer gate invoice capabilities. Payment actions still record/simulate external payment and do not connect to a bank. User role is excluded from public fillable attributes; user:create validates the explicit CLI role before assigning it. The default role is invoice_team. The new role migration updates the existing column rather than adding a duplicate, maps old admin/staff records, and changes its default without resetting users/passwords.

The SCGence MariaDB schema is built from Laravel migrations. The one-time SQLite transfer makes a consistent private backup, refuses nonempty destination tables, imports every data table except migration bookkeeping with original IDs, normalizes DATE values, verifies row hashes and foreign keys, and preserves auto-increment sequences. Migration bookkeeping belongs to the target schema. The subsequent role migration converts only role values, then the local demo seeder supplies a missing Production team account. Existing private PDF paths continue to resolve on disk. SQLite is retained as a backup source, not used by the running application. Database credentials are in .env and .env.example documents the local XAMPP defaults. PHPUnit forces SQLite in-memory; Tests\TestCase verifies that isolation before RefreshDatabase can run.