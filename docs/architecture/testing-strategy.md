# Testing Strategy

## Test Distribution

- **Unit (~50 files):** Models, Services, Policies, Enums, Support classes
- **Feature (~90 files):** HTTP requests, CRUD, validation, HTMX responses, middleware, auth flows, v2 pages
- **Scripts (`resources/js/*.test.js`):** htmx adapter, CSRF header, Back copies, offline queue, service worker

### Test Organization

```
tests/
├── Feature/                        # ~90 files
│   ├── Auth/                      # Login, Logout, Registration, PasswordReset, AuthRedirect
│   ├── FlockBatches/              # BatchDetail, BatchDetailModals
│   ├── Http/Controllers/          # ExpenseStatsEndpoint
│   ├── *ControllerTest.php        # Per-controller CRUD tests
│   ├── *DataLayerTest.php         # Database query tests
│   └── *EdgeCaseTest.php          # Boundary condition tests
├── Unit/                           # ~50 files
│   ├── Enums/                     # BatchAgeAtAcquisition, BatchEventType, DeathCause
│   ├── Models/                    # FlockBatchComposition
│   ├── Services/                  # ExpenseStatsService, FlockBatchStatsService
│   ├── Views/                     # ExpenseIndexHero
│   ├── *PolicyTest.php            # Per-model policy tests
│   ├── *ServiceTest.php           # Per-service unit tests
│   └── *ModelTest.php             # Model logic tests
└── TestCase.php
```

## Running Tests

```bash
php artisan test --compact                          # All tests
php artisan test --compact --filter=EggEntry        # Specific test
php artisan test --compact tests/Feature/ExampleTest.php  # Specific file
node --test resources/js/*.test.js                  # Scripts
```

The PHP tests run on an in-memory database, and `tests/TestCase.php` refuses anything else. An exported `.env` overrides `phpunit.xml`, so if it refuses, check the `DB_*` variables of your shell instead of bypassing it.

## Guard Tests

These fail when new code breaks a rule that htmx itself would let pass silently:

| Test | Rule |
|---|---|
| `HtmxInheritanceGuardTest` | No element relies on an htmx attribute of a parent, except `hx-boost` on `<body>` |
| `HtmxAdapterGuardTest`, `htmx-adapter.test.js` | Views and scripts read htmx events only through the adapter |
| `HtmxErrorPolicyTest` | Every v1 form that saves shows its messages, and `hx-on` sets no Alpine state |
| `HtmxRequestContractTest` | Back gets a full page, other htmx requests the fragment |
| `HtmxCsrfHeaderTest` | A delete works with the token in the header only |
| `BoostedNavigationCacheTest` | Cache headers of boosted pages, partials and Back |

## Key Testing Patterns

- Every resource controller test includes HTMX and standard request paths
- Every resource controller test includes cross-user access denial
- `RefreshDatabase` trait for clean state per test
- Factory states for user tiers: `User::factory()->premium()->create()`
- Edge case tests cover empty states, boundary values, and error scenarios
- Service tests validate business logic independently from HTTP layer
- PHPUnit classes only — no Pest syntax

---
