<?php

namespace Tests\Feature;

use App\Http\Middleware\IgnoreRepeatedOfflineSave;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class IgnoreRepeatedOfflineSaveTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $changes
     */
    private function save(User $user, ?string $id, array $changes = []): TestResponse
    {
        return $this->actingAs($user)->post('/app/expenses', [
            'date' => '2026-04-10',
            'category' => 'Feed',
            'description' => 'Layer pellets',
            'amount' => 29.99,
            ...$changes,
        ], array_filter(['HX-Request' => 'true', IgnoreRepeatedOfflineSave::HEADER => $id]));
    }

    public function test_an_entry_sent_twice_is_saved_once(): void
    {
        $user = User::factory()->premium()->create();

        $this->save($user, 'entry-1')->assertOk();
        $repeated = $this->save($user, 'entry-1');

        $repeated->assertNoContent();
        // The queue reads an answer with either of these as one that needs review
        $repeated->assertHeaderMissing('HX-Retarget');
        $repeated->assertHeaderMissing('HX-Reswap');
        $this->assertSame(1, $user->expenses()->count());
    }

    public function test_equal_entries_with_their_own_ids_are_all_saved(): void
    {
        $user = User::factory()->premium()->create();

        $this->save($user, 'entry-1')->assertOk();
        $this->save($user, 'entry-2')->assertOk();

        $this->assertSame(2, $user->expenses()->count());
    }

    public function test_saves_without_an_id_are_left_alone(): void
    {
        $user = User::factory()->premium()->create();

        $this->save($user, null)->assertOk();
        $this->save($user, null)->assertOk();

        $this->assertSame(2, $user->expenses()->count());
    }

    public function test_a_rejected_entry_can_be_sent_again(): void
    {
        $user = User::factory()->premium()->create();

        $this->save($user, 'entry-1', ['amount' => -5])->assertUnprocessable();
        $this->save($user, 'entry-1')->assertOk();

        $this->assertSame(1, $user->expenses()->count());
    }

    public function test_the_same_id_from_another_user_is_another_entry(): void
    {
        [$first, $second] = User::factory()->premium()->count(2)->create();

        $this->save($first, 'entry-1')->assertOk();
        $this->save($second, 'entry-1')->assertOk();

        $this->assertSame(1, $first->expenses()->count());
        $this->assertSame(1, $second->expenses()->count());
    }

    public function test_an_entry_still_being_saved_has_to_wait(): void
    {
        $user = User::factory()->premium()->create();
        Cache::put('offline-save:'.$user->id.':'.hash('sha256', 'entry-1'), 'saving', 60);

        $this->save($user, 'entry-1')->assertServiceUnavailable();
        $this->assertSame(0, $user->expenses()->count());

        $this->travel(61)->seconds();
        $this->save($user, 'entry-1')->assertOk();
        $this->assertSame(1, $user->expenses()->count());
    }
}
