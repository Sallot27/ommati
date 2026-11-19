<?php

namespace Tests\Feature;

use App\Models\AudioItem;
use App\Models\User;
use App\Services\Midad;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AudioTest extends TestCase
{
    use RefreshDatabase;

    private function card(int $id, string $title, string $category, int $scholar = 490): string
    {
        return "<div class=\"card\"><h3><a href=\"https://midad.com/lesson/{$id}\">{$title}</a></h3>"
            ."<a href=\"https://midad.com/scholar/{$scholar}/x\">الشيخ</a> <a href=\"https://midad.com/lessons/category/1\">{$category}</a> <span>25-08-2026</span></div>";
    }

    public function test_sync_reads_scholar_pages_and_classifies(): void
    {
        config(['audio.delay_ms' => 0]);
        Http::fake([
            'midad.com/lessons/scholar/490?page=1' => Http::response('<div>'.$this->card(1, 'صفة صلاة النبي', 'الصلاة').$this->card(2, 'خطبة الجمعة: التقوى', 'خطب', 490).$this->card(3, 'درس لغيره', 'الفقه', 999).'</div>'),
            'midad.com/collection/56205?page=1' => Http::response('<div>'.$this->card(10, 'فضل رمضان', 'خطب الحرمين', 777).'</div>'),
            '*' => Http::response('<div></div>'),
        ]);

        $stats = app(Midad::class)->sync(maxPages: 3, full: true);

        $this->assertSame(3, $stats['added']);
        $this->assertSame(['lecture', 'salah', 'ibnbaz'], [AudioItem::firstWhere('midad_id', 1)->type, AudioItem::firstWhere('midad_id', 1)->topic, AudioItem::firstWhere('midad_id', 1)->scholar]);
        $this->assertSame('khutba', AudioItem::firstWhere('midad_id', 2)->type);
        $this->assertNull(AudioItem::firstWhere('midad_id', 3)); // another scholar's lesson
        $this->assertSame(['khutba', 'siyam'], [AudioItem::firstWhere('midad_id', 10)->type, AudioItem::firstWhere('midad_id', 10)->topic]);
    }

    public function test_page_filters_and_source_resolves_the_signed_link(): void
    {
        $user = User::factory()->create();
        $item = AudioItem::create(['midad_id' => 5, 'title' => 'أحكام الصيام', 'scholar' => 'uthaymeen', 'type' => 'lecture', 'topic' => 'siyam']);
        AudioItem::create(['midad_id' => 6, 'title' => 'خطبة', 'type' => 'khutba', 'topic' => 'other']);

        $this->actingAs($user)->get('/audio?topic=siyam')->assertOk()->assertSee('أحكام الصيام')->assertDontSee('خطبة</span>', false);
        $this->actingAs($user)->get('/audio?type=khutba')->assertOk()->assertSee('خطب الجمعة');

        Http::fake(['midad.com/lesson/5' => Http::response('<audio src="https://fra1.digitaloceanspaces.com/media.midad.com/resources/ar/lessons/544/a.mp3?X-Amz-Signature=x"></audio>')]);
        $this->actingAs($user)->getJson("/audio/{$item->id}/source")->assertOk()->assertJsonPath('url', 'https://fra1.digitaloceanspaces.com/media.midad.com/resources/ar/lessons/544/a.mp3?X-Amz-Signature=x');

        $this->actingAs($user)->postJson("/audio/{$item->id}/progress", ['t' => 125])->assertNoContent();
        $this->assertSame(['id' => $item->id, 't' => 125], $user->fresh()->pref('audio_last'));
    }
}
