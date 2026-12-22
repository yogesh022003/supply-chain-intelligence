# SCGence rules

## Project

- Use PHP as the application language and Laravel as the framework. Blade and CSS support the interface.
- Discuss every proposed project edit and identify the affected files. Obtain explicit approval before editing. Update approved documentation with the implementation.
- Give each feature a clearly named controller and model. Reuse shared domain data through existing models and services.
- Controllers handle requests and responses. Models prepare feature data. Blade templates render the supplied data.
- Group routes by feature, using shared URL and name prefixes where appropriate. Use four-space indentation and aligned route columns within each group.
- Use descriptive methods and variables, and keep workflow steps easy to follow.

## Simulation

- Deleting a saved simulation requires UI confirmation and a CSRF-protected DELETE request. Permanently remove only the selected run and its stored snapshot; other runs, source orders, stock, purchases, and invoices are unaffected. Only a signed-in Manager can use simulation controls, including deletion.

- The demo uses seeded fictional data. A simulation must never change orders or inventory, place a purchase, or request a real transfer.
- Require a seeded supplier, a valid calendar date from the sample snapshot through the final sample order date, and a whole-number outage duration of 1–30 days.
- Use whole units, integer rupees, and relative calendar days. Treat calculated delivery outcomes and exposure as estimates.
- Compare plans on the same data. Recommend the plan with the fewest late orders, using lower incremental cost to break ties. Keep the baseline first when both values tie.

## Login and workspace roles

- One shared /login form authenticates email/password; roles are stored on users and never chosen through the normal login form. The accepted roles are manager, invoice_team, and production_team. Legacy admin/staff values migrate to manager/invoice_team while preserving IDs, names, and password hashes. New accounts default to invoice_team; role assignment is not mass-assignable from public input.
- Manager has all three workspaces, invoice review/corrections, and payment authority. Invoice team has Invoice Review only and can review/correct/upload/request payment, but cannot confirm, simulate, record, or return payment. Production team has Production only, including dispatch creation. Supplier management is Manager-only.
- Enforce roles on server-side reads, PDFs, mutations, and payment endpoints. Hide unauthorized switcher links. Guests go to /login; authenticated disallowed requests return 403. Unknown roles cannot log in. Organization tenancy and a user-management UI remain future work.
- Successful login regenerates the session and opens the role's home: Manager overview, Invoice team invoice dashboard, Production team factory. Discard stale intended URLs rather than redirecting into an unauthorized workspace. Logout invalidates the session and rotates the CSRF token. Credentials remain hashed and sign-in is throttled.
- Demo buttons are limited to local, direct-loopback requests with the existing opt-in flag and no forwarding headers. Signed supplier intake links remain separate scoped exceptions and do not grant workspace access.
- Application data uses XAMPP MariaDB via Laravel's mysql driver, database SCGence. Keep credentials in .env. Data transfer must preserve IDs, relationships, password hashes, and private file paths; back up first and verify counts/hashes before switching. Never overwrite a nonempty destination using the transfer utility.
- Tests must use SQLite :memory:, enforced in phpunit.xml and Tests\TestCase before database refresh. The MariaDB application database is never a regression-test reset target. Maintenance-mode bypass applies only inside tests.
## Production workspace

- Production requires a Manager or Production team session. Factory is read-only; Delivery allows CSRF-protected dispatch creation. Invoice team cannot read or mutate Production.
- Factory reads explicitly labeled sample production batches for the dated demo snapshot. Keep in_production and ready records separate. A batch quantity counts finished product units; aggregate units by status without including the other status.
- Ready-to-deliver sample batches describe factory output, not goods receipt or warehouse availability. Available quantity is original completed quantity minus dispatched quantity. Dispatching never changes material stock, warehouse products, sales, purchases, invoices, payment status, or simulation results.
- ProductionSeeder inserts the six known sample references only when missing; it must not overwrite existing batches or duplicate them when rerun. The default seed also includes this seeder.
- Delivery has exactly three sample partners with one truck each, enforced by a unique partner-to-truck relationship. Choose one partner/truck pair per dispatch and one destination: Mumbai Warehouse or Bengaluru Warehouse. Sample partner phones are masked fictional placeholders and must not be represented as verified contact numbers.
- Only ready Pune Factory batches from the demo snapshot can be loaded, using positive whole quantities within remaining availability. In-production, exhausted, unknown, or unsupported-product batches cannot be dispatched. Blank/zero rows are ignored; at least one positive line is required. Reject duplicate/noncanonical batch IDs.
- Truck capacity is shared across products. Use integer space units, not floating-point comparisons, on the server. Cabinets use 10 space units each, desks 5, chairs 2; truck capacities are 120, 160, and 200. Thus a 120-unit truck can carry at most 12 cabinets OR 24 desks OR 60 chairs, or a mixture whose total space is no more than 120.
- Each dispatch is one recorded load/trip, not a live fleet reservation or availability claim. It stays Dispatched in this version; warehouse receipt, vehicle return/availability scheduling, batch completion, manufacturing/material consumption, carrier tracking, and dispatch cancellation are future workflows.
- Save dispatch, item snapshots, and factory quantity reductions in one transaction. Conditional quantity updates must prevent overselling. A submitted UUID and canonical request hash make identical retries idempotent; a reused key with changed details is rejected. Preserve original production quantity and saved shipment terms. A failed save must leave all quantities unchanged.
- ProductionDeliverySeeder is idempotent and preserves existing partner/truck records. Reseeding batches must not restore quantities already dispatched.

## Marketplace purchases

- A purchase request requires a listed supplier with a positive unit price, a whole-number quantity of 1–100,000 per delivery, and a valid delivery deadline on or after the current application date.
- The server determines the supplier price and saves it with the order. Quantities and total costs use integer units and rupees.
- A recurring purchase requires an interval of 1–365 days and an end date on or after the first deadline, within 365 days of that deadline. Each generated delivery uses the same quantity and saved unit price.
- All local requests start as pending supplier confirmation. Requested deadlines become supplier commitments only when confirmation is introduced.
- Save each recurring schedule and its requests atomically. Retrying the same submitted form must return the original request without adding duplicate orders.

## Invoice Review

- Invoice Review routes require sign-in except its guest sign-in and expiring signed supplier submission routes. Invoice team and Manager upload, correct, flag/match invoices, and request payment. Only Manager manages supplier contacts and records/simulates payment or returns invoices for review. Records are shared within the single local company demo, without organization tenancy. All new purchases and order history belong to SCGence Marketplace; invoice-workspace purchasing routes/forms/navigation are removed.
- Demo account buttons require local environment, direct loopback host/address, the explicit config flag, and no forwarding headers. Normal passwords remain hashed; role assignment is not publicly writable. Sign-in and supplier submissions are throttled.
- A Marketplace delivery maps to exactly one linked comparison order and one initial simulated supplier invoice; retries cannot duplicate either. Compare against its saved terms, never the latest supplier catalog. Each recurring delivery has its own invoice/payment status. Legacy multi-line comparison orders remain usable for existing invoice reviews but cannot be created through Invoice Review.
- New demo invoices must be explicitly labeled simulated, with no claim of actual supplier email delivery. Create their records within the purchase transaction; generate PDFs/extract only after commit. A failed schedule must roll back linked orders and invoice records together. Confirmation means the invoice is in the review queue; background PDF processing may still be running.
- Payment pending means the linked invoice is not paid, including processing, review, correction, and ready-to-pay states. Green ✓ Payment done requires that same invoice's paid state, whether a labeled simulated payment or recorded external payment. Derive this badge from the invoice without maintaining a second payment flag. Refresh on history/detail visits, every five seconds while visible, and when returning focus.
- Accept PDF uploads up to 10 MB and one active invoice per order, with archived revisions. Store PDFs privately and require authorization or the order-specific signed link for intake. Signed links expire after seven days and accept only one initial PDF; they do not expose stored PDFs. Invoice review does not receive stock, change simulation data, confirm suppliers, or change purchase terms.
- Use whole-unit quantities and INR, converting invoice prices to integer paise for comparisons. Missing/unmatched/duplicate lines, quantity or price differences, and inconsistent totals prevent matching/payment approval. Staff notes are required for corrections and decisions.
- Enforce allowed states and optimistic version checks for mutations and queued extraction. Record review events and preserve original invoice/revision data. Dispatch extraction only after the database transaction commits.
- Supplier email drafts must be sent manually. Logging a sent request/reply records an external action; it does not send an email. Simulated supplier replies and simulated payments must remain labeled. Recording an external payment does not transfer money.
- PDF extraction defaults to local selectable text; unsupported layouts or failures require manual review. Optional AI extraction transmits text only when the operator configures an API key. Generated correction PDFs disable remote resource fetching.

