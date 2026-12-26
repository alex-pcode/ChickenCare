{{-- The v1 rules for layout and shimmer, then the v2 look on top. Both are in the head, so v1 never flashes. --}}
{!! view()->file(resource_path('views/partials/first-paint-styles.blade.php'))->render() !!}
<style>
body:has(> .app-layout.ui-v2) { background-color: #f7f6ff; }
.fp-skeleton.ui-v2 { background: #f7f6ff; }

.ui-v2 .fp-skeleton__sidebar {
  background: #fff;
  border-right: 1px solid #e6e3f5;
  box-shadow: none;
}

/* The same column as $page-gutter in _shell.scss */
.ui-v2 .fp-skeleton__content { padding-inline: max(1.5rem, calc((100% - 100rem) / 2)); }

.ui-v2 .fp-skeleton__navbar {
  background: transparent;
  border-bottom: 0;
  -webkit-backdrop-filter: none;
  backdrop-filter: none;
}

.ui-v2 .fp-skeleton__card,
.ui-v2 .fp-skeleton__panel,
.ui-v2 .fp-skeleton__chip {
  border: 0;
  border-radius: 1.75rem;
  background: #fff;
}

.ui-v2 .fp-skeleton__chip { border-radius: 9999px; }
.ui-v2 .fp-skeleton__block { background: #e8e5ff; }

.ui-v2 .fp-skeleton__card::after,
.ui-v2 .fp-skeleton__panel::after,
.ui-v2 .fp-skeleton__chip::after,
.ui-v2 .fp-skeleton__block::after {
  background: linear-gradient(90deg, transparent, rgba(79, 70, 229, 0.07), transparent);
}

/* The violet panel at the top of a page */
.ui-v2 .fp-skeleton__hero-row,
.ui-v2 .fp-skeleton__violet {
  border-radius: 1.75rem;
  background: #4f46e5;
}

.ui-v2 .fp-skeleton__hero-row { grid-template-columns: minmax(0, 1fr); padding: 1.5rem; }
.ui-v2 .fp-skeleton__violet { flex: none; height: 19rem; }
.ui-v2 .fp-skeleton__hero-row .fp-skeleton__panel { border-radius: 1.125rem; }
.ui-v2 .fp-skeleton__hero-row .fp-skeleton__panel--hero-media { min-height: 9rem; background: rgba(255, 255, 255, 0.08); }
.ui-v2 .fp-skeleton__hero-row .fp-skeleton__panel--hero-status { min-height: 5rem; background: #3a31bd; }

.dark body:has(> .app-layout.ui-v2) { background-color: #120e2b; }
.dark .fp-skeleton.ui-v2 { background: #120e2b; }

.dark .ui-v2 .fp-skeleton__sidebar {
  background: #1e1844;
  border-color: #352d66;
  box-shadow: none;
}

.dark .ui-v2 .fp-skeleton__navbar {
  background: transparent;
  box-shadow: none;
}

.dark .ui-v2 .fp-skeleton__card,
.dark .ui-v2 .fp-skeleton__panel,
.dark .ui-v2 .fp-skeleton__chip {
  background: #1e1844;
}

.dark .ui-v2 .fp-skeleton__block { background: #2b2360; }

.dark .ui-v2 .fp-skeleton__card::after,
.dark .ui-v2 .fp-skeleton__panel::after,
.dark .ui-v2 .fp-skeleton__chip::after,
.dark .ui-v2 .fp-skeleton__block::after {
  background: linear-gradient(90deg, transparent, rgba(165, 160, 255, 0.12), transparent);
}

.dark .ui-v2 .fp-skeleton__hero-row .fp-skeleton__panel--hero-media { background: rgba(255, 255, 255, 0.08); }
.dark .ui-v2 .fp-skeleton__hero-row .fp-skeleton__panel--hero-status { background: #3a31bd; }

@media (min-width: 768px) {
  .ui-v2 .fp-skeleton__violet { height: 22rem; }
  .ui-v2 .fp-skeleton__split { grid-template-columns: minmax(0, 2fr) minmax(0, 1fr); }
  .ui-v2 .fp-skeleton__split--day { grid-template-columns: minmax(0, 1fr) minmax(0, 2fr); }
  .ui-v2 .fp-skeleton__split--even { grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); }
  .ui-v2 .fp-skeleton__split--even .fp-skeleton__violet { height: 25rem; }
}
</style>
