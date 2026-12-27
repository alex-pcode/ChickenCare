<?php

namespace Tests\Feature;

use App\Models\EggEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Password;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class UiV2AccountAuthTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const HTMX = ['HX-Request' => 'true'];

    public function test_account_page_has_the_tabs_and_the_profile_tab(): void
    {
        $user = User::factory()->premium()->create(['name' => 'Dana Hill']);

        $response = $this->v2($user)->get(route('app.account.index'))->assertOk()
            ->assertSee('class="av2"', false)
            ->assertSee('v2-tabs', false)
            ->assertSee('id="account-tab-content"', false)
            ->assertSee('data-loading-skeleton="account-tab"', false)
            ->assertSee('hx-patch="'.route('app.account.update-profile').'"', false)
            ->assertSee('value="Dana Hill"', false)
            ->assertSee($user->email)
            ->assertSee('name="locale"', false)
            ->assertSee('account-theme-toggle', false)
            ->assertSee('open-password-reset-dialog', false)
            ->assertSee('hx-post="'.route('app.account.password-reset-link').'"', false)
            ->assertSee('failedItemsPanel()', false)
            ->assertSeeInOrder(['id="av2-hero-title" data-refresh>Dana Hill', 'id="av2-hero-figures"', __('account.billing.tiers.premium'), 'v2-tabs', 'id="account-tab-content"'], false)
            ->assertSee('images/cute chicken fixing icon.webp', false)
            ->assertDontSee('app-layout__content--narrow', false);

        foreach (['tabs.farm', 'tabs.billing', 'profile.title', 'profile.email_readonly', 'appearance.title', 'security.reset', 'offline_queue.empty', 'offline_queue.discard'] as $key) {
            $response->assertSee(__('account.'.$key));
        }
    }

    public function test_account_tab_fragments_are_v2(): void
    {
        $user = User::factory()->premium()->create(['yearly_egg_goal' => 100, 'egg_price' => 0.4]);
        EggEntry::factory()->create(['user_id' => $user->id, 'date' => now()->toDateString(), 'count' => 25]);

        $this->v2($user)->get(route('app.account.index', ['tab' => 'farm']), self::HTMX)->assertOk()
            ->assertViewIs('account.partials.tab-farm')
            ->assertSee('hx-patch="'.route('app.account.update-preferences').'"', false)
            ->assertSee('name="chicken_goal"', false)
            ->assertSee('name="yearly_egg_goal"', false)
            ->assertSee('name="egg_price"', false)
            ->assertSee(__('account.progress.summary', ['count' => '25', 'goal' => '100', 'percentage' => 25.0]))
            ->assertSee('hx-get="'.route('app.eggs.backfill-form').'"', false)
            ->assertSee('hx-target="#modal-container"', false)
            ->assertSee('v2-card', false);

        $this->v2($user)->get(route('app.account.index', ['tab' => 'billing']), self::HTMX)->assertOk()
            ->assertViewIs('account.partials.tab-billing')
            ->assertSee(__('account.billing.descriptions.premium'))
            ->assertSee(__('account.billing.premium_access_title'))
            ->assertSee(__('account.billing.support_hint'))
            ->assertDontSee(__('account.billing.upgrade'));

        $this->v2(User::factory()->create())->get(route('app.account.index', ['tab' => 'billing']), self::HTMX)->assertOk()
            ->assertSee(__('account.billing.features')[0])
            ->assertSee(__('account.billing.upgrade'));
    }

    public function test_account_panel_shows_the_main_settings_on_every_tab(): void
    {
        $user = User::factory()->create(['name' => 'Dana <Hill>', 'locale' => 'en', 'chicken_goal' => 'business', 'yearly_egg_goal' => 1500, 'egg_price' => '0.45']);

        foreach (['profile', 'farm', 'billing'] as $tab) {
            $this->v2($user)->get(route('app.account.index', ['tab' => $tab]))->assertOk()
                ->assertSee('Dana &lt;Hill&gt;</span>', false)
                ->assertSeeInOrder(['id="av2-hero-figures"', 'Free', 'Business', '1,500', '$0.45', 'id="account-tab-content"'], false);
        }

        $this->v2(User::factory()->create(['yearly_egg_goal' => 0]))->get(route('app.account.index'))->assertOk()
            ->assertSeeInOrder([__('ui_v2.account.yearly_egg_goal'), '—'], false);
    }

    public function test_saving_account_forms_returns_v2_tabs(): void
    {
        $user = User::factory()->premium()->create(['locale' => 'en']);

        $this->v2($user)->patch(route('app.account.update-profile'), ['name' => 'New Name', 'locale' => 'en'], self::HTMX)->assertOk()
            ->assertHeader('HX-Trigger', 'account-profile-updated')
            ->assertSee('v2-card', false)
            ->assertSee('New Name');

        $this->v2($user)->patch(route('app.account.update-preferences'), ['chicken_goal' => 'business', 'yearly_egg_goal' => 500, 'egg_price' => '0.45'], self::HTMX)->assertOk()
            ->assertHeader('HX-Trigger', 'account-preferences-updated')
            ->assertSee('v2-card', false)
            ->assertSee('value="500"', false);
    }

    public function test_saving_the_goal_renames_the_savings_page_in_both_menus(): void
    {
        $user = User::factory()->premium()->hobby()->create(['locale' => 'en']);
        $save = fn (User $user, string $goal) => $this->v2($user)->patch(route('app.account.update-preferences'),
            ['chicken_goal' => $goal, 'yearly_egg_goal' => 500, 'egg_price' => '0.45'], self::HTMX)->assertOk();

        foreach (['business' => 'Profit', 'hobby' => 'Savings'] as $goal => $name) {
            $save($user, $goal)
                ->assertSee('<span id="sidebar-savings-name" hx-swap-oob="true">'.$name.'</span>', false)
                ->assertSee('<span id="dock-savings-name" hx-swap-oob="true">'.$name.'</span>', false);
        }

        // Nothing to rename: not saved yet, or no such link in the menu
        $this->v2($user)->get(route('app.account.index', ['tab' => 'farm']), self::HTMX)->assertOk()->assertDontSee('hx-swap-oob', false);
        $save(User::factory()->create(), 'business')->assertDontSee('hx-swap-oob', false);
    }

    public function test_account_skeleton_is_v2(): void
    {
        $this->v2(User::factory()->premium()->create())->get(route('app.skeleton.account'))->assertOk()
            ->assertSee('class="av2"', false)
            ->assertSee('skel', false)
            ->assertDontSee('name="locale"', false);
    }

    public function test_backfill_dialog_closes_the_box_it_was_loaded_into(): void
    {
        $user = User::factory()->premium()->create();

        $this->v2($user)->get(route('app.eggs.backfill-form'), [...self::HTMX, 'HX-Target' => 'modal-container'])->assertOk()
            ->assertSee('v2-dialog', false)
            ->assertSee("getElementById('modal-container').innerHTML", false)
            ->assertSee('hx-post="'.route('app.eggs.backfill').'"', false)
            ->assertSee('hx-target="#backfill-errors"', false)
            ->assertSee('name="start_date"', false)
            ->assertSee('name="end_date"', false)
            ->assertSee('name="average"', false);

        $this->v2($user)->get(route('app.eggs.backfill-form'), [...self::HTMX, 'HX-Target' => 'div#modal-container'])->assertOk()
            ->assertSee("getElementById('modal-container').innerHTML", false);

        foreach (['backfill-modal', 'div#backfill-modal'] as $target) {
            $this->v2($user)->get(route('app.eggs.backfill-form'), [...self::HTMX, 'HX-Target' => $target])->assertOk()
                ->assertSee("getElementById('backfill-modal').innerHTML", false);
        }
    }

    public function test_free_users_get_the_v2_premium_message(): void
    {
        $this->v2(User::factory()->create())->get(route('app.expenses.index'), self::HTMX)->assertOk()
            ->assertViewIs('partials.premium-gate')
            ->assertSee('v2-premium', false)
            ->assertSee(__('premium.title'))
            ->assertSee(__('premium.description_with_feature', ['feature' => __('navigation.premium.expenses')]));
    }

    public function test_import_page_keeps_its_form_and_is_translated(): void
    {
        $user = User::factory()->premium()->create();

        $this->v2($user)->get(route('app.import.index'))->assertOk()
            ->assertSee('class="iv2"', false)
            ->assertSee('action="'.route('app.import.store').'"', false)
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('hx-boost="false"', false)
            ->assertSee('name="import_file"', false)
            ->assertSee(__('ui_v2.import.upload.warning'));

        $this->v2($user)->withSession(['locale' => 'sr'])->get(route('app.import.index'), ['Accept-Language' => 'sr'])->assertOk()
            ->assertSee(trans('ui_v2.import.upload.title', [], 'sr'));
    }

    public function test_import_results_and_errors_are_listed(): void
    {
        $user = User::factory()->premium()->create();

        $this->v2($user)->withSession([
            'success' => 'Data imported successfully!',
            'import_counts' => ['egg_entries' => 12, 'sales' => 3],
            'import_errors' => ['Flock profile already exists — skipped import.'],
        ])->get(route('app.import.index'))->assertOk()
            ->assertSee(__('ui_v2.import.success'))
            ->assertDontSee('flash--success', false)
            ->assertSee(__('ui_v2.import.counts.egg_entries'))
            ->assertSee(__('ui_v2.import.counts.sales'))
            ->assertSee('Flock profile already exists');

        $this->v2($user)->from(route('app.import.index'))->followingRedirects()->post(route('app.import.store'), [])->assertOk()
            ->assertSee(__('ui_v2.import.failed'))
            ->assertSee('Please select a JSON file to import.');
    }

    public function test_sign_in_pages_use_the_v2_guest_layout(): void
    {
        $this->guestV2(route('login'))->assertOk()
            ->assertSee('ui-v2 v2-guest v2-auth', false)
            ->assertSee('cute chicken sign in icon.webp', false)
            ->assertSee('action="'.route('login').'"', false)
            ->assertSee('name="email"', false)
            ->assertSee('name="password"', false)
            ->assertSee('name="remember"', false)
            ->assertSee(route('social.redirect', ['provider' => 'google']), false)
            ->assertSee(route('social.redirect', ['provider' => 'facebook']), false)
            ->assertSee(route('password.request'), false);

        $this->guestV2(route('register'))->assertOk()
            ->assertSee('cute chicken register icon.webp', false)
            ->assertSee('name="name"', false)
            ->assertSee('name="password_confirmation"', false)
            ->assertSee(__('auth.pages.register.already_registered'));

        $this->guestV2(route('password.request'))->assertOk()
            ->assertSee('v2-panel--plain', false)
            ->assertSee('action="'.route('password.email').'"', false);

        $token = Password::createToken($user = User::factory()->create());

        $this->guestV2(route('password.reset', ['token' => $token, 'email' => $user->email]))->assertOk()
            ->assertSee('value="'.$token.'"', false)
            ->assertSee('value="'.$user->email.'"', false);
    }

    public function test_confirm_password_and_verify_email_are_v2(): void
    {
        $this->v2(User::factory()->create())->get(route('password.confirm'))->assertOk()
            ->assertSee('v2-auth', false)
            ->assertSee('action="'.route('password.confirm').'"', false);

        $this->v2(User::factory()->unverified()->create())->get(route('verification.notice'))->assertOk()
            ->assertSee('v2-auth', false)
            ->assertSee('action="'.route('verification.send').'"', false)
            ->assertSee('action="'.route('logout').'"', false);
    }

    public function test_offline_page_carries_its_own_styles(): void
    {
        $this->guestV2(route('offline'))->assertOk()
            ->assertSee('v2-offline__card', false)
            ->assertSee('<style>', false)
            ->assertSee(__('ui.pwa.offline_title'))
            ->assertSee(__('ui.pwa.offline_message'))
            ->assertSee('href="'.route('landing').'"', false);
    }

    public function test_costs_and_privacy_keep_the_v1_links_and_content(): void
    {
        $costs = $this->guestV2(route('costs'))->assertOk()
            ->assertSee('ui-v2 v2-guest pv2', false)
            ->assertSee(__('ui_v2.public.costs.headline'))
            ->assertSee(__('ui_v2.public.costs.sub'))
            ->assertSee('<meta name="description" content="'.e(__('ui_v2.public.costs.description')).'">', false)
            ->assertDontSee('pv2-hero', false)
            ->assertSee('id="calculator"', false)
            ->assertSeeInOrder([
                'id="calculator"',
                e(__('ui_v2.public.bridge.title')),
                e(__('ui_v2.public.bridge.next')),
                'id="pricing"',
                e(__('ui_v2.public.pricing.plans.free.badge')),
                'v2-btn--violet',
                e(__('ui_v2.public.pricing.plans.free.action')),
            ], false)
            ->assertSee(__('ui_v2.public.pricing.plans.lifetime.action'))
            ->assertSee(__('ui_v2.public.cta.message'));

        $privacy = $this->guestV2(route('privacy'))->assertOk()
            ->assertSee(__('privacy.hero.headline'))
            ->assertSee(__('privacy.pledges.items')[0]['title'])
            ->assertSee(__('privacy.formal.sections')[0]['title'])
            ->assertSee('mailto:'.__('privacy.contact.email'), false);

        foreach ([$costs, $privacy] as $response) {
            $response->assertSee('href="'.route('landing').'#features"', false)
                ->assertSee('href="'.route('landing').'#pricing"', false)
                ->assertSee('href="'.route('costs').'"', false)
                ->assertSee('href="'.route('privacy').'"', false)
                ->assertSee('href="'.route('login').'"', false)
                ->assertSee('href="'.route('register').'"', false);
        }
    }

    public function test_homepages_are_not_wrapped_by_the_v2_layout(): void
    {
        foreach ([route('landing'), route('landing.v2')] as $url) {
            $this->guestV2($url)->assertOk()->assertDontSee('v2-guest', false)->assertDontSee('ui-v2', false);
        }
    }

    public function test_v1_is_unchanged_when_v2_is_off(): void
    {
        $this->get(route('login'))->assertOk()->assertSee('auth-layout', false)->assertDontSee('ui-v2', false);
        $this->get(route('offline'))->assertOk()->assertSee('auth-card', false)->assertDontSee('v2-offline', false);
        $this->actingAs(User::factory()->premium()->create())->get(route('app.account.index'))->assertOk()
            ->assertSee('account-page', false)
            ->assertDontSee('class="av2"', false);
    }

    private function v2(User $user): static
    {
        return $this->actingAs($user)->withCookie('chickencare_ui', 'v2');
    }

    private function guestV2(string $url): TestResponse
    {
        return $this->withCookie('chickencare_ui', 'v2')->get($url);
    }
}
