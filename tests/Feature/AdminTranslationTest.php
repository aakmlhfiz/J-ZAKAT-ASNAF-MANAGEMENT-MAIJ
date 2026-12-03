<?php

namespace Tests\Feature;

use Tests\TestCase;

class AdminTranslationTest extends TestCase
{
    public function test_admin_ocr_and_portal_application_translations_are_loaded(): void
    {
        foreach (['ms', 'en'] as $locale) {
            app()->setLocale($locale);

            foreach ([
                'admin.ocr.title',
                'admin.ocr.subtitle',
                'admin.ocr.stats.total',
                'admin.ocr.upload.title',
                'admin.ocr.show.title',
                'admin.ocr.show.sections.pemohon',
                'admin.portal_applications.title',
                'admin.portal_applications.stats.total',
                'admin.portal_applications.fields.name',
            ] as $key) {
                $this->assertNotSame($key, __($key), "Translation [{$key}] is missing for [{$locale}].");
            }
        }
    }
}
