<?php

use App\Console\Commands\TranslateContentToEnglish;
use App\Models\Faq;
use App\Models\Page;
use Database\Seeders\FaqSeeder;
use Database\Seeders\PageContentSeeder;
use Illuminate\Database\Migrations\Migration;

/**
 * Brings two pieces of seeded copy in line on sites that already ran the
 * seeders (seeders are create-only, so they never touch an existing row).
 *
 * - Terms & Conditions still carried an intellectual-property clause from
 *   a design-agency template ("project deliverables transfer to the
 *   client"), which has nothing to do with company formation.
 * - The "how much does formation cost?" FAQ hard-coded the three package
 *   prices, which go stale the moment a price changes in the dashboard.
 *
 * Each row is only rewritten while it still holds the ORIGINAL seeded
 * wording. Anything an admin has edited is left exactly as it is.
 */
return new class extends Migration
{
    public function up(): void
    {
        $terms = Page::query()->where('slug', 'terms-and-conditions')->first();

        if ($terms && str_contains((string) $terms->getTranslation('body', 'ar', false), 'مخرجات أي مشروع')) {
            $fresh = $this->seededTerms();

            foreach (['ar', 'en'] as $locale) {
                $terms->setTranslation('body', $locale, $fresh['body'][$locale]);
                $terms->setTranslation('meta_description', $locale, $fresh['meta_description'][$locale]);
            }

            $terms->save();
        }

        $faq = Faq::query()->get()->first(
            fn (Faq $faq) => str_contains((string) $faq->getTranslation('answer', 'ar', false), '١٣٬٠٠٠ ريال')
        );

        if ($faq) {
            $faq->setTranslation('answer', 'ar', $this->seededCostAnswer());

            if (str_contains((string) $faq->getTranslation('answer', 'en', false), 'SAR 13,000')) {
                $faq->setTranslation('answer', 'en', TranslateContentToEnglish::COST_ANSWER_EN);
            }

            $faq->save();
        }
    }

    public function down(): void
    {
        // Content corrections are not reverted: the old wording was wrong.
    }

    /**
     * @return array<string, mixed>
     */
    private function seededTerms(): array
    {
        return PageContentSeeder::termsContent();
    }

    private function seededCostAnswer(): string
    {
        foreach ((new FaqSeeder)->faqs() as $faq) {
            if (($faq['question']['ar'] ?? null) === 'كم تكلفة التأسيس؟') {
                return $faq['answer']['ar'];
            }
        }

        throw new RuntimeException('The cost FAQ is missing from FaqSeeder.');
    }
};
