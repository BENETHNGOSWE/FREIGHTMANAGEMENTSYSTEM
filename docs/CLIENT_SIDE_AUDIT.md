# Client-side audit — what still needs fixing

Scope: everything a **client** (a paying business, `admin` / `chiefoperation` / `manager` /
`sales` / `godown` / `cashier` role) can reach. The owner/platform side is out of scope.

Method: static audit of `app/Http/Controllers/Admin|Cargo|Accounting|KodaSMS`, every blade
`route()` / `view()` / `@include`, the sidebar config and the route files. Findings below were
each read in the source, not guessed.

---

## P1 — another business's data is reachable (same class as the expense report bug)

These are the bugs the Office Expenses Report belonged to. They are read leaks now; the
`edit/update` ones are write leaks.

| # | Screen | Status | Where |
|---|---|---|---|
| 1 | Containers → **add cargo to container** | ✅ **FIXED** — the modal, its POST, the auto-loader and the load-list PDF all require the container to be yours and filter cargo by client | `ContainerController` (loadContainer / generateContainerloads / showloadstoload / attachPackagetoContainer) |
| 2 | Cargo → **Load tracking** | ✅ **FIXED** — only your own load numbers answer; anything else says "Load not found" | `LoadpackageController::loadtracking()` |
| 3 | Record-by-URL (**including Manage Profile**): Customers / Loads / Containers / Payments / Staff / Leads / Sender names / Unit types / Customer categories / Load types / Godown addresses / Company invoice details / Branches | ✅ **FIXED** — 39 methods now refuse a foreign id with a 404 before the policy runs; deletes use `firstOrFail()` | `Customer`, `Loadpackage`, `Container`, `Payment`, `Staff` (+ edit/update/delete), `Customerlead`, `Activesendername`, `Unittype`, `Customercategory`, `Loadpackagetype`, `Godown`, `Companyinvoicedetail`, `Branch` |

### Found while doing #3: 13 routes that passed nothing to the controller

Laravel matches route parameters to controller arguments **by name**. These routes declared a
parameter with one name and the method with another, so the argument arrived as `null` and the
screen 404'd (or threw) for everybody — tenant guard or not:

| Route parameter | Controller signature | Screen |
|---|---|---|
| `{staff}` | `edit($id)` / `update($request, $id)` / `delete($id)` | Staff edit / update / delete |
| `{customerlead}` | `edit($id)` / `update($request, $id)` | Leads edit / update |
| `{companyinvoicedetail}` | `show($Companyinvoicedetail)` (case differs) | Company invoice details |
| `{loadpackagetype}` | `delete($Loadpackagetype)` (case differs) | Load type delete |
| `{loadpackage}` | `delete($load)` | Load delete |
| `{container}` | `loadContainer($containerId)` | Auto-load container |
| `{ids}` | `printExpenseInvoice($expenseinvoice_ids)` | Merged expense PDF |
| `{invoice}` | `generateInvoicePDF($id)` / `UpdatedInvoicePDF($id)` | Invoice + final invoice PDF |
| `{clientadmin}` | `edit($request, $id)` | Manage profile / company details |

All 13 argument names now match their route, and the profile screen is client-scoped too.

Items 1 and 2 are fixed in this commit; the tests that pin them are
`tests/Feature/ContainerAndTrackingTenantTest.php` (6 tests, two tenants).

Fix pattern (what was done for office expenses today):
`abort_unless((int) $model->client_id === (int) $this->fms_id, 404);` as the first line of
every bound method, plus an explicit `where('client_id', …)` for the two list queries.
Roughly 40 methods — one pass, mechanical.

**Already safe:** every `index()` list is scoped by `client_id`; the invoice screens use
`InvoiceController::ensureOwnInvoice()`; the cargo / storage / release screens use
`CargoController::clientId()`; the whole accounting module reads through `ClientContext`.

## P2 — pages that 500 when opened by URL (no menu link to them)

| # | URL | Why it breaks |
|---|---|---|
| 4 | `/officeexpense/show/{id}` | `OfficeExpenseController::show()` renders `dashboards.admin.officeexpenses.show`, **which does not exist** (folder has index/create/edit/report/pdf only) |
| 5 | `/roles/{id}/give-permissions`, `/roles/{id}/give-permissions` (PUT), `/users`, `/users/create`, `/users/{id}/edit`, `/permissions/create`, `/permissions/{id}/edit` | the controllers render `role-permission.*` views; the whole `resources/views/role-permission/` folder is missing. Settings → Roles only links *Add / Edit / Delete*, so these are URL-only today |

Fix: either add the missing blades, or point the routes at the screens that do exist
(Roles already has `dashboards.owner.roles_permission.*`).

## P3 — wasted / misleading queries

| # | Where | What |
|---|---|---|
| 6 | `CustomerController::show()` | ✅ **FIXED** — the `Loadpackage::all()` call (every client's loads, never used by the blade) is gone |

## Checked and found healthy

- Sidebar: all 56 menu links resolve to a real route.
- `errors::layout` looks broken but is **not** — `RegisterErrorViewPaths` maps the `errors::`
  namespace to `resources/views/errors`, and `layout.blade.php` is there.
- Accounting module: chart, journal, ledger, five reports, settings — all route names exist,
  every query goes through the client context.
- Cargo hub, verification, release control, pickup notes, storage: client-scoped.
- Expense list / report / export / PDFs: fixed today (`e34eb97`).
- SMS screens: the tenant is taken from `Auth::user()->client_id` in every query that matters.

## Suggested order

1. P1 #1 and #2 (two queries, minutes) — a client can literally see another client's cargo today.
2. P1 #3 (the ~40 bound methods) — one commit, pattern already proven on office expenses.
3. P2 #4 (tiny) then #5 (bigger: 6 blades or a route change).
4. P3 #6.
