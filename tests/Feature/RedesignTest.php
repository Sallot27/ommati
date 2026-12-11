<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Quran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class RedesignTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_shows_the_day_lines_and_unlimited_hifz(): void
    {
        $user = User::readerNamed('أم محمد');
        $this->actingAs($user)->get('/')->assertOk()
            ->assertSee('أعمال اليوم')->assertSee('أذكار الصباح')->assertSee('أذكار المساء')
            ->assertSee('بدون حد — احفظي ما تيسّر');
    }

    public function test_settings_no_longer_changes_the_hifz_goal(): void
    {
        $user = User::readerNamed('أم محمد');
        $this->actingAs($user)->post('/hifz/target', ['target' => '10']);
        $this->actingAs($user)->post('/settings', ['reciter' => 'ar.alafasy', 'hifz_daily_target' => 1]);
        $this->assertSame(10, $user->fresh()->pref('hifz_goal'));
    }

    public function test_quran_index_offers_the_two_ways_to_read(): void
    {
        $user = User::readerNamed('أم محمد');
        $this->actingAs($user)->get('/quran')->assertOk()->assertSee('صفحات المصحف')->assertSee('السورة كاملة')->assertSee('تذكّري اختياري');
    }

    public function test_widget_json_is_private_per_person(): void
    {
        $user = User::readerNamed('أم محمد');
        $this->get('/widget/'.str_repeat('x', 40))->assertNotFound();

        $this->actingAs($user)->post('/widget/token')->assertRedirect();
        $token = $user->fresh()->pref('widget_token');
        $this->assertSame(40, strlen($token));

        $lat = (float) $user->pref('location_lat');
        $lng = (float) $user->pref('location_lng');
        foreach ([now(), now()->addDay()] as $d) {
            Cache::put(sprintf('prayer.%s.%.3f.%.3f', $d->toDateString(), $lat, $lng), [
                'timings' => ['Fajr' => '05:02', 'Sunrise' => '06:24', 'Dhuhr' => '11:49', 'Asr' => '14:50', 'Maghrib' => '17:14', 'Isha' => '18:44'],
                'timezone' => 'Asia/Riyadh', 'hijri' => null, 'date' => $d->toDateString(),
            ], 3600);
        }

        auth()->logout();
        $json = $this->get('/widget/'.$token)->assertOk()->json();
        $this->assertCount(6, $json['prayers']);
        $this->assertSame('الشروق', $json['prayers'][1]['name']);
        $this->assertNotEmpty($json['lines']);
        $this->assertNotNull($json['next']);

        $this->actingAs($user)->get('/settings')->assertOk()->assertSee('/widget/'.$token);
    }

    public function test_admin_account_is_not_greeted_by_name(): void
    {
        $admin = User::factory()->create(['name' => 'ادمن', 'is_admin' => true]);
        $this->actingAs($admin)->get('/')->assertOk()->assertDontSee('يا ادمن')->assertSee('أنت داخل بحساب لوحة التحكم');
    }

    public function test_arabic_number_agreement(): void
    {
        $this->assertSame('آية واحدة', Quran::countAyat(1));
        $this->assertSame('آيتان', Quran::countAyat(2));
        $this->assertSame('٣ آيات', Quran::countAyat(3));
        $this->assertSame('١١ آية', Quran::countAyat(11));
        $this->assertSame('١٠٣ آيات', Quran::countAyat(103));
    }
}
