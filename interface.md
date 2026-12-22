# SCGence interface

## Design tokens

| Token | Value | Use |
| --- | --- | --- |
| Header | `#f4f6f8` | Workspace navigation, matching the body background with no bottom divider |
| Page | `#f4f6f8` | Cool neutral workspace background, including Production and Invoice Review |
| Surface | `#ffffff` | Panels and form fields |
| Primary teal | `#05635e` | Run button and selected navigation |
| Ink | `#132133` | Main text |
| Muted ink | `#506173` | Supporting labels |
| Warning tint | `#fff2d7` | Outage banner and disrupted node |
| Warning ink | `#82460b` | Outage labels |
| Impact red | `#a92e39` | Delayed order counts |

Use system sans-serif typography, tabular numerals for metrics, light borders and rounded panels. Teal identifies actions and the recommended plan. Statuses also use text labels.

The workspace uses compact typography and spacing. At the default browser font size, body text is 13 px, page titles are 24–35 px, and metric values are 16–23 px. Standard panels have 12 px of internal padding. The header and dashboard use a full-width layout with content aligned to a shared maximum width. Buttons and form fields have a minimum height of 36 px on wider screens and 40 px in the narrow layout. The network graph and order table can scroll horizontally when necessary.

## Manager workspace

In Supply Network, the scheduled delivery total appears alongside the price per unit when a delivery quantity is available. Delivery history is collapsed by default and expands to a table with a total for each receipt.

Selecting a node opens its details below the route list and closes the previous selection. Clicking the selected supplier, factory, or warehouse again closes its panel. Pune Factory shows opening stock by material and seven days of daily usage. Daily material usage is collapsed by default; its heading expands or collapses the date range and usage table. Each warehouse shows its raw material reserves, finished furniture stock, and a sales chart for the previous 30 days. The sales bars grow from the baseline when the selected warehouse opens.

The sticky top header holds the SCGence wordmark, six workspace links, and the Oakline workspace label. The active page has a teal highlight and underline. Switching between Recovery Plans and Affected Orders carries the selected run ID. The scenario banner identifies the selected saved outage. Overview and Supply Network use the sample defaults when no scenario parameters are given.

Header navigation shows the destination page immediately. The layout takes inspiration from [Laravel.com](https://laravel.com/) and uses a warm canvas, subtle grid lines in the Overview summary, and SCGence's teal accents.

| Page | Content |
| --- | --- |
| Overview (`/`) | A single bordered summary contains the Overview title, orders at risk, inventory runway, revenue exposed, and recovery option count. The scenario appears as a plain text line above it. The charts, supplier totals, expandable deal table, warehouse impact, and compact 3D supply flow sit directly on the page. |
| Simulations (`/simulations`) | A blank supplier, start date, and duration form above **Simulation History**. **Run simulation** saves a run, clears the form, and adds the new run at the top of the history. Invalid fields retain their entered values and show errors. |
| Recovery Plans (`/recovery-plans`) | A saved-run selector. The selected run shows its material calculation and explains any orders still late under transfer + purchase, with their due dates, expected fulfillment dates, and delays. **Review plan** expands expected actions and timing. Older runs show a rerun link when the calculation is unavailable. |
| Affected Orders (`/affected-orders`) | A saved-run selector. The selected run shows order deadlines and projected fulfillment dates under the wait and recommended plans. A run with zero affected orders shows an on-time message. |
| Supply Network (`/supply-network`) | A 3D graph and text route list from primary and alternate suppliers through Pune Factory to Mumbai and Bengaluru. Selecting a supplier opens its material, sample price per unit, scheduled dates, and delivery history below the routes. An affected supplier keeps its price visible and shows dates blocked by the outage. Backup suppliers display on-demand lead time and capacity. |

On narrow screens, the navigation sits below the brand and wraps as needed. The cards stack, and the network and tables can scroll horizontally. If no runs have been saved, both results pages point users to Simulations.

History charts appear directly below the Overview summary, without an Operations history title or its date/sample-data subtitle. They use vertical gradient bars on the page background, with a numbered scale starting at zero and labels below the bars. Clicking Overview in the header grows the bars in both charts from their baselines over 1.2 seconds. Axes, labels, and tables stay in place. A direct visit or reload shows the bars at full height. Monthly usage pairs teal steel fittings bars with lavender timber bars. Hover or focus a usage bar to see its exact units. The final month is marked as partial when the snapshot falls before month end. Supplier stats use one lavender bar per supplier, with exact quantities under the chart and in the totals table. The deal table shows the reference, order date, supplier, material, and units ordered.

A shared SCGence login and role-based workspace navigation are implemented. Organization account management and imports remain planned.

## Simulation history deletion

Simulation History includes a small bin icon beside each row's result links, with no separate Delete column. Each icon has a run-specific accessible label. Clicking opens a centered native dialog identifying the selected simulation and warning that deletion cannot be undone. It reuses the order-placed popup styling and blurred backdrop; background controls are inert. Cancel receives initial focus. Cancel or Escape closes the dialog without submitting; confirming sends the selected run's deletion form and returns to history with a Simulation deleted message. Deleting the last run shows the existing empty-history state.

## Marketplace

Clicking the selected supplier again deselects it. Selecting a different supplier switches the selection. With no supplier selected, the purchase review clears the price equation and costs; quantity and delivery settings remain available.

`/marketplace` shows four supplier cards with material, primary or alternate role, and price per unit. Selecting a supplier and entering quantity updates the cost equation in the purchase review. The form accepts a first requested delivery deadline and either a one-time purchase or a recurring interval in days and end date. Recurring controls appear when that option is selected.

For recurring purchases, the user chooses the first deadline, interval, and schedule end date independently. The end date stays empty until entered manually. Editing any of these fields does not overwrite the others; the delivery count, requested dates, and costs update from the chosen values.

The review shows the cost per delivery, delivery count, combined cost, and up to four sample requested dates. Marketplace has Buy materials (`/marketplace`) and Order history (`/marketplace/orders`) links in its page header. A successful purchase clears the form and opens a centered native modal titled Order placed, stating Demo invoice sent to Invoice Review. Its backdrop blurs the rest of the page; background controls are inert until dismissed. View order history navigates to history; Continue buying or Escape closes the dialog. Validation errors preserve input above the supplier list.

Order history lists each delivery's supplier, material, quantity, saved unit price, total, deadline, payment status, and a See details link. Details (`/marketplace/orders/{purchase}`) show those terms, recurrence, separate supplier-confirmation state, and a link to the same invoice in Invoice Review. Payment starts as Payment pending and becomes green ✓ Payment done only when that invoice is paid. Visible history/details refresh payment badges every five seconds and on window focus/visibility return. Recurring schedules have their own history summary table. History uses 15 rows per page.

The Marketplace uses the compact type sizes and teal palette. Cards wrap and purchase fields stack on mobile. Local demo requests are explicitly labeled pending supplier confirmation.

## Workspace switcher and Invoice Review

A small solid black downward triangle immediately left of the workspace logo opens a native disclosure menu with SCGence, Invoice Review, and Production links, in that order. The trigger has no background, box, or border; it is vertically centered with the logo and text with an 8 px gap. Its transparent click area remains 24 × 24 px, with a visible outline on keyboard focus. The menu appears in authenticated workspace headers. Manager sees all three links; Invoice team sees Invoice Review only; Production team sees Production only. The login page has no workspace switcher. Exactly one workspace is marked active. Switching preserves the authenticated session and does not sign the user out. Visiting a protected workspace without a session opens the shared /login page. Signing in opens the account role's home page.

## Production workspace

Choosing Production opens Factory at `/production`. Production reuses the SCGence layout and styles. Its header wordmark reads SCGence, with production underneath in muted 11 px text, left-aligned with the main name. The teal icon and plain dropdown arrow remain beside the stacked text. Browser titles keep the Production suffix, and the header has only Factory and Delivery tabs. The active tab uses the existing teal indicator. The SCGence workspace keeps its existing six tabs. Production uses the same arrow menu, identity, responsive header, page width, and background.

Factory identifies Pune Factory and labels the data as a sample snapshot dated 15 December 2026. Available quantities reflect subsequent dispatches. Two open summary blocks show total units/batch counts in production and still ready to deliver. Products in production has batch reference, product, factory, quantity, start date, and expected completion. Products ready to deliver has batch reference, product, factory, original completed quantity, available-to-dispatch quantity, and ready date. Fully dispatched batches disappear from the ready list. In-production badges are lavender; ready badges use teal. Quantities are finished product units, not material stock. Tables scroll horizontally on small screens. Each list has an explicit empty state; summary totals become zero when no batches remain.

Delivery (`/production/delivery`) uses the same header with Delivery active. Three radio cards show delivery partner name, ID, masked sample phone, its single truck ID, and full-truck capacities per product. Selecting one card assigns that partner/truck pair for the load. Cabinet capacity is lower than desk capacity; chair capacity is highest. A note explains that mixed products share space and individual maxima cannot be combined.

The ready-products table shows batch, product, available quantity, and a whole-number Quantity to load input. The adjacent Truck load review shows assigned truck, a live capacity meter/percentage, selected product totals, and a destination selector for Mumbai Warehouse or Bengaluru Warehouse. The button remains disabled until a truck, warehouse, and positive valid load are selected. Stock/capacity errors explain what to change; server validation retains inputs. The form stacks on small screens. No ready batches or partners shows an empty state instead of a dispatch form.

Dispatch load records the shipment, clears the form, and shows its reference with a success message. Dispatch history below shows reference, saved partner ID/name/phone and truck, destination, products/quantities by batch, truck capacity used, recorded date/time, and Dispatched status. History uses 15 rows per page. Dispatch decreases available factory output; the UI states that warehouse stock changes only through a future receiving workflow. The Production footer distinguishes this data from warehouse stock and simulations.

## Invoice Review screens

Invoice Review uses the imported compact blue/sidebar layout with dashboard, invoices, and review history. Manager also sees the Manager dashboard and supplier contacts. There is no Purchase orders navigation, order intake section, or order-creation form. Purchase links point to SCGence Marketplace. Invoice screens retain the saved order reference and comparison rows. Its styles and JavaScript are separate from SCGence's header navigation and charts. Navigation wraps/scrolls and forms stack at mobile widths.

Each Marketplace delivery has a linked comparison order labeled SCG-PO-{Marketplace ID} and an automatically queued simulated supplier invoice. It appears immediately in Invoice Review as Processing, then Needs review when its PDF is ready and extracted. Source labels and PDFs identify demo invoices. Existing manual invoice upload/revision and supplier-correction functions remain available. Order references within invoice lists/reviews link to SCGence order details when linked; legacy references remain plain text.

The invoice page shows the private PDF beside editable extracted fields and line comparison, including missing/unmatched items and price/quantity differences. Invoice team and Manager can save corrections with notes, mark matched/flagged, prepare a correction email and proposed PDF, record sending, log supplier replies and use attachments as revisions. Revision PDFs and audit events remain accessible. Matching invoices can be sent to the manager payment queue; Manager can record external payment, simulate payment, or return them with feedback. Demo replies and payments are explicitly labeled. Validation and stale-version errors preserve review safety. Invoice processing/failure states allow manual entry when text extraction is unavailable.

## Shared login and account menu

/login uses a full-height two-column layout with equal halves on desktop. The left panel uses the teal tint background and displays a large SCGence logo/name with Supply Chain Intelligence directly below in small muted text, followed by Optimize your supply chain workflow. and the secondary slogan Plan smarter. Produce better. Deliver on time. The right half is white and vertically centers a sign-in form up to 420 px wide, with labeled email/password fields, validation messages, and a teal submit button. At widths of 760 px or less, the branding stacks above the form with compact spacing. Email is preserved after errors; password is never rendered back. Role selection is absent from normal login. With the local demo flag enabled, a collapsed Local demo accounts panel offers Demo Manager, Demo Invoice team, and Demo Production team.

Manager lands on SCGence Overview, Invoice team on Invoice Review dashboard, and Production team on Factory. Visiting login while authenticated redirects to the same role home. The old invoice sign-in URL redirects to /login. Shared SCGence/Production headers show account name, role, company, and Sign out; Invoice Review uses its account dropdown with the same logout endpoint. An authenticated disallowed workspace returns 403. Invoice team sees saved order references as text rather than links into restricted Marketplace pages.
