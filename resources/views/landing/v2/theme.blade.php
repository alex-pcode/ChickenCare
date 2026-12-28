{{-- Shows the theme it switches to. Same cookie as x-ui.theme-toggle and the script in the guest layout. --}}
<button type="button" class="{{ $class }}"
        x-data="{
            dark: document.documentElement.classList.contains('dark'),
            names: @js(['dark' => __('ui.theme.dark_aria_label'), 'light' => __('ui.theme.light_aria_label')]),
            switchTheme() {
                this.dark = document.documentElement.classList.toggle('dark');
                document.cookie = `theme=${this.dark ? 'dark' : 'light'};path=/;max-age=${60 * 60 * 24 * 365};SameSite=Lax`;
            },
        }"
        @click="switchTheme()" :aria-label="dark ? names.light : names.dark" :title="dark ? names.light : names.dark">
    <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path class="{{ $class }}-moon" d="M20.5 14.2A8.5 8.5 0 0 1 9.8 3.5a8.5 8.5 0 1 0 10.700 10.700z"/>
        <path class="{{ $class }}-sun" d="M12 8a4 4 0 1 0 0 8 4 4 0 0 0 0-8zM12 2.500v2M12 19.500v2M2.500 12h2M19.500 12h2M5.300 5.300l1.400 1.400M17.300 17.300l1.400 1.400M5.300 18.700l1.400-1.400M17.300 6.700l1.400-1.400"/>
    </svg>
</button>
