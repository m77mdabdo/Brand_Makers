<?php

namespace Tests\Feature;

use App\Models\Faq;
use App\Models\Page;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContentRefreshMigrationTest extends TestCase
{
    use RefreshDatabase;

    private const OLD_TERMS = '<h2>الملكية الفكرية</h2><p>محتوى هذا الموقع وتصاميمه مملوكة لنا. أما مخرجات أي مشروع فتنتقل ملكيتها الكاملة إلى العميل.</p>';

    private const OLD_ANSWER = 'باقاتنا معلنة: الباقة الأساسية ١٣٬٠٠٠ ريال، والمتكاملة ٢٢٬٠٠٠ ريال، والشاملة ٣٠٬٠٠٠ ريال.';

    private function migrate(): void
    {
        (require database_path('migrations/2026_12_10_000100_refresh_terms_and_cost_faq_content.php'))->up();
    }

    public function test_untouched_seeded_copy_is_refreshed(): void
    {
        $terms = Page::create(['slug' => 'terms-and-conditions', 'title' => ['ar' => 'الشروط'], 'body' => ['ar' => self::OLD_TERMS, 'en' => 'deliverables'], 'meta_title' => ['ar' => 'الشروط'], 'meta_description' => ['ar' => 'الشروط'], 'is_published' => true]);
        $faq = Faq::create(['question' => ['ar' => 'كم تكلفة التأسيس؟'], 'answer' => ['ar' => self::OLD_ANSWER], 'is_active' => true]);

        $this->migrate();

        $this->assertStringNotContainsString('مخرجات أي مشروع', $terms->fresh()->getTranslation('body', 'ar'));
        $this->assertStringContainsString('الرسوم الحكومية', $terms->fresh()->getTranslation('body', 'ar'));
        $this->assertStringNotContainsString('deliverables', $terms->fresh()->getTranslation('body', 'en'));
        $this->assertStringNotContainsString('١٣٬٠٠٠', $faq->fresh()->getTranslation('answer', 'ar'));
    }

    public function test_copy_an_admin_has_edited_is_left_alone(): void
    {
        $terms = Page::create(['slug' => 'terms-and-conditions', 'title' => ['ar' => 'الشروط'], 'body' => ['ar' => '<p>نص كتبه المدير</p>'], 'meta_title' => ['ar' => 'الشروط'], 'meta_description' => ['ar' => 'الشروط'], 'is_published' => true]);
        $faq = Faq::create(['question' => ['ar' => 'كم تكلفة التأسيس؟'], 'answer' => ['ar' => 'إجابة كتبها المدير'], 'is_active' => true]);

        $this->migrate();

        $this->assertSame('<p>نص كتبه المدير</p>', $terms->fresh()->getTranslation('body', 'ar'));
        $this->assertSame('إجابة كتبها المدير', $faq->fresh()->getTranslation('answer', 'ar'));
    }
}
