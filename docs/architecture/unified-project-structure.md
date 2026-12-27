# Unified Project Structure

```
ChickenCare/
├── app/
│   ├── Console/
│   │   └── Commands/
│   │       ├── ExpensesNormalizeCategories.php
│   │       ├── RedisCheck.php
│   │       └── WarmupRoutes.php
│   ├── Enums/
│   │   ├── BatchAgeAtAcquisition.php
│   │   ├── BatchEventType.php
│   │   ├── ChickenGoal.php
│   │   ├── DeathCause.php
│   │   ├── ExpenseCategory.php
│   │   └── FeedType.php
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Auth/                         # Breeze auth controllers (9 files)
│   │   │   ├── AccountController.php
│   │   │   ├── BatchEventController.php
│   │   │   ├── CrmController.php
│   │   │   ├── CustomerController.php
│   │   │   ├── DashboardController.php
│   │   │   ├── DashboardV2Controller.php
│   │   │   ├── DeathRecordController.php
│   │   │   ├── EggEntryController.php
│   │   │   ├── EggsV2Controller.php
│   │   │   ├── ExpenseController.php
│   │   │   ├── FeedInventoryController.php
│   │   │   ├── FlockBatchController.php
│   │   │   ├── FlockEventController.php
│   │   │   ├── FlockProfileController.php
│   │   │   ├── ImportController.php
│   │   │   ├── LandingController.php
│   │   │   ├── SaleController.php
│   │   │   ├── SalesReportController.php
│   │   │   ├── SavingsController.php
│   │   │   ├── SavingsPreferencesController.php
│   │   │   └── ViabilityController.php
│   │   ├── Middleware/
│   │   │   ├── DetectHtmx.php
│   │   │   ├── EnsurePremiumTier.php
│   │   │   ├── ResolveLocale.php
│   │   │   ├── ServerTiming.php
│   │   │   ├── SetDynamicResponseCacheHeaders.php
│   │   │   └── UseUiVersion.php              # v1 or v2
│   │   └── Requests/                         # 31 Form Requests
│   ├── Models/                               # 12 Eloquent models
│   ├── Policies/                             # 10 authorization policies
│   ├── Services/                             # 15 service classes
│   │   ├── CrmReportsService.php
│   │   ├── DashboardService.php
│   │   ├── DashboardV2Service.php
│   │   ├── EggDayTotalService.php
│   │   ├── EggStatsService.php
│   │   ├── EggsV2Service.php
│   │   ├── ExpenseStatsService.php
│   │   ├── FeedStatsService.php
│   │   ├── FlockBatchStatsService.php
│   │   ├── ImportDataService.php
│   │   ├── ReportService.php
│   │   ├── SavingsAnalysisService.php
│   │   ├── SavingsService.php
│   │   ├── SetupProgressService.php
│   │   └── ViabilityService.php
│   ├── Support/
│   │   ├── HtmxHeaders.php
│   │   ├── Money.php
│   │   ├── SavingsPeriod.php
│   │   └── WeekStart.php
│   ├── Traits/
│   │   └── HandlesHtmx.php
│   ├── View/
│   │   └── Components/
│   │       ├── AppLayout.php
│   │       └── GuestLayout.php
│   └── Providers/
│       └── AppServiceProvider.php
├── bootstrap/
│   └── app.php
├── config/                                   # Standard Laravel config
├── database/
│   ├── factories/                            # 11 model factories
│   ├── migrations/                           # 22 migrations
│   └── seeders/                              # 12 seeders
├── lang/                                     # en, sr
├── public/
│   ├── index.php
│   ├── manifest.webmanifest
│   └── sw.js                                 # Service worker
├── resources/
│   ├── js/
│   │   ├── app.js                            # HTMX + Alpine + Chart.js
│   │   ├── htmx-adapter.js, htmx-csrf.js, history-cache.js
│   │   ├── offline-queue.js
│   │   ├── v2-*.js, *-v2.js, ui-version.js    # UI v2
│   │   ├── *.test.js                         # node --test
│   │   └── charts/
│   │       └── expense-pie-chart.js
│   ├── scss/
│   │   ├── app.scss
│   │   ├── _variables.scss
│   │   ├── _mixins.scss
│   │   ├── _base.scss
│   │   ├── _layout.scss
│   │   ├── _animations.scss
│   │   ├── components/                       # v1 component stylesheets
│   │   ├── features/                         # v1 feature stylesheets
│   │   ├── pages/                            # Landing, privacy
│   │   └── v2/                               # UI v2
│   └── views/                                # ~390 Blade files, almost half of them v2
│       ├── v2/                               # v2 versions, found before the ones below
│       ├── layouts/                          # app, guest
│       ├── components/                       # ui/, forms/, tables/, modals/, layout/, v2/
│       ├── dashboard/                        # index + 7 partials
│       ├── eggs/                             # index + 7 partials
│       ├── flock/                            # index + 7 partials
│       ├── batches/                          # create, edit, index, show + 11 partials
│       ├── expenses/                         # index + 9 partials
│       ├── feed/                             # index + 11 partials
│       ├── customers/                        # index + 3 partials
│       ├── sales/                            # index, reports + 4 partials
│       ├── crm/                             # index + partials
│       ├── savings/                          # index + 6 partials
│       ├── viability/                        # index + 1 partial
│       ├── import/                           # index
│       ├── account/                          # index + 4 tab partials
│       ├── app/                             # components-showcase, placeholder
│       ├── partials/                        # premium-gate
│       ├── auth/                            # 6 auth views
│       └── welcome.blade.php
├── routes/
│   ├── web.php
│   ├── auth.php
│   └── console.php
├── tests/
│   ├── Feature/                              # ~90 feature test files
│   │   ├── Auth/                            # 5 auth tests
│   │   ├── FlockBatches/                    # 2 batch detail tests
│   │   ├── Htmx*Test.php                    # htmx rules, see testing-strategy.md
│   │   ├── UiV2*Test.php                    # v2 pages
│   │   └── Http/                            # Cache headers, PWA, stats endpoint
│   ├── Unit/                                 # ~50 unit test files
│   │   ├── Enums/                           # 3 enum tests
│   │   ├── Models/                          # 1 model test
│   │   ├── Services/                        # 2 service tests
│   │   └── Views/                           # 1 view test
│   └── TestCase.php
├── docs/
│   └── architecture/                         # Architecture documentation
├── DEPLOY.md                                 # Production
├── docker-compose.yml                        # MariaDB container
├── artisan
├── composer.json
├── package.json
├── vite.config.js
└── phpunit.xml
```

---
