# Architecture: modules and seams

The vocabulary below is the one used when reviewing the code: a **module** has an **interface** (everything a caller must know) and a hidden
**implementation**; it is **deep** when a lot of behaviour sits behind a small interface. A **seam** is where behaviour can be changed without editing
in place. The test of a module: delete it and see whether the complexity vanishes (it was a pass-through) or reappears in every caller (it earned its place).

## The deep modules (`app/Actions`, `app/Support`)

| Module | Interface | What it hides | Callers |
|---|---|---|---|
| `SearchIslands` | `__invoke(filters, perPage)`, `query(filters)`, `rules()` | Every filter (price by listing type, availability overlap, amenities, near-a-point box), sorting, eager loading, validation rules | Website list, API list, saved-search alerts |
| `SubmitEnquiry` | `(island, data, ?user) -> Enquiry` | Saving, bot-field removal, emailing host and admin once each, visitor receipt | Website form, API |
| `SubmitReview` | `eligibility(island, user)`, `(island, user, data) -> Review` | "Completed enquiry, once, starts pending" | Website, API, island page |
| `ChangeIslandStatus` | `host(island, action)`, `approve`, `reject`, `canModerate` | The whole status state machine; throws `IllegalStatusChange` | Host dashboard, host API, admin table (row and bulk), admin API |
| `SubmitForReview` | `(island) -> Island` | Readiness, real slug, pending, notifying admins; throws `IslandNotReady` | Host wizard, host API |
| `IslandReadiness` | `(island) -> list of problems` | What "ready" means in plain words | `SubmitForReview`, wizard review step |
| `ReviewHostApplication` | `approve(host)`, `reject(host)` | Role, verification, one email | Admin table, admin API |
| `IslandImporter` / `LeadImporter` | `run(path, ...) -> report` | CSV/Excel parsing, validation, duplicate rules, allowed source sites | Admin screens |
| `GuestPageCache` + `PageCache` | profile + `flush()` | Who may be served from cache, what varies the key, when to clear | Response cache middleware, model observers |
| `Currency` | `current()`, `convert()`, `format()` | Rates, rounding, session currency | Views, enquiries, API |
| `IslandVocab` | constants, `in(set)` | The allowed values of fixed-choice fields | Validation, admin form, filters |
| `ApiError` | `from(throwable)` | The one error shape of the API | Exception handler |

Controllers are thin adapters: they translate HTTP (or a Filament action) into a call on one of these modules and translate its result or
exception back (a 409, a redirect with a message, a notification). Rules live in the module, not in the adapter.

## Seams that are real (two adapters exist)

* **Website vs API vs admin panel** over the same actions (`SearchIslands`, `SubmitEnquiry`, `ChangeIslandStatus` ...). This is the main seam.
* **Mail drivers** (log locally, SMTP in production) and the **queue** (database), both swapped by `.env`.
* **Response cache store** (`pages`, a dedicated store) so cached pages can be flushed without touching other caches.

## Places that are still shallow (see `docs/improvements.md`)

* Host wizard validation and host API validation are written twice (items 10, 11).
* Account deletion and export exist only on the website (item 12).
* `Currency` and `SiteSettings` are used through static helpers, which makes some tests heavier than they need to be (item 13).

## Rules for new code

1. Before adding the same rule to a second controller, move it into a module and call it from both.
2. A module reports problems with an exception or a result type that says what is wrong; it never calls `abort()` or returns a response. The adapter decides the HTTP status.
3. Add a test at the module's interface first. Controllers get a short test that the wiring works, not a copy of the rules.
4. Do not add a seam (an interface or a configurable class) until something really varies across it.
