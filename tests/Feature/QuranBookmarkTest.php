<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuranBookmarkTest extends TestCase
{
    use RefreshDatabase;

    public function test_bookmark_an_ayah_and_continue_from_it(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        $b = $this->actingAs($user)->postJson('/quran/bookmarks', ['surah' => 2, 'ayah' => 255, 'note' => 'آية الكرسي'])
            ->assertOk()->assertJsonPath('a', 255)->json();
        $this->actingAs($user)->postJson('/quran/bookmarks', ['surah' => 2, 'ayah' => 999])->assertStatus(422);

        $this->actingAs($user)->get('/quran')->assertOk()->assertSee('علامتك المحفوظة')->assertSee('آية الكرسي');
        $this->actingAs($user)->get('/quran/2')->assertOk()->assertViewHas('bookmarks', fn ($m) => $m->first()['a'] === 255);
        $this->actingAs($user)->get('/mushaf/42')->assertOk()->assertViewHas('cfg', fn ($c) => $c['bookmarks']->count() === 1);

        $this->actingAs($other)->deleteJson("/quran/bookmarks/{$b['id']}")->assertNotFound();
        $this->actingAs($user)->deleteJson("/quran/bookmarks/{$b['id']}")->assertNoContent();
        $this->assertSame(0, $user->quranBookmarks()->count());
    }

    public function test_whole_surah_memorization(): void
    {
        $user = User::factory()->create();
        // No limit by default: the session runs to the end of the surah until she says «اكتفيت».
        $this->actingAs($user)->get('/hifz/learn/36')->assertOk()->assertViewHas('target', 83)->assertViewHas('goal', 'open');

        $this->actingAs($user)->post('/hifz/target', ['target' => 'whole'])->assertRedirect();
        $this->assertSame('whole', $user->fresh()->pref('hifz_goal'));
        $this->actingAs($user)->get('/hifz/learn/36')->assertViewHas('target', 83)->assertViewHas('goal', 'whole');

        $this->actingAs($user)->post('/hifz/target', ['target' => '5']);
        $this->actingAs($user)->get('/hifz/learn/36')->assertViewHas('target', 5)->assertViewHas('goal', 'count');

        $this->actingAs($user)->post('/hifz/target', ['target' => 'open']);
        $this->actingAs($user)->get('/hifz/learn/36')->assertViewHas('target', 83);
    }
}
