<?php

namespace Yarm\Yarm\Tests\Feature;

use Tests\TestCase;
use Yarm\Yarm\Models\Language;
use Yarm\Yarm\Services\RefFormPreparationService;

class RefLanguageOptionsTest extends TestCase
{
    private function languageOptions(array $rows): array
    {
        $languages = collect($rows)->map(fn ($row) => (new Language)->forceFill($row));
        return (new \ReflectionMethod(RefFormPreparationService::class, 'translateLanguageOptions'))
            ->invoke(new RefFormPreparationService, $languages);
    }

    public function test_language_labels_sort_alphabetically_without_reindexing_ids(): void
    {
        app()->setLocale('en');
        $options = $this->languageOptions([
            ['id' => 42, 'name' => 'Zulu', 'code' => 'zul'],
            ['id' => 7, 'name' => 'Arabic', 'code' => 'ara'],
            ['id' => 91, 'name' => 'Dutch', 'code' => 'dut'],
        ]);
        $this->assertSame([7, 91, 42], array_keys($options));
        $this->assertSame('Dutch', $options[91]);
    }

    public function test_sort_uses_translated_labels_rather_than_english_database_names(): void
    {
        if (!class_exists(\Locale::class)) $this->markTestSkipped('Localized language names require intl.');
        app()->setLocale('de');
        $options = $this->languageOptions([
            ['id' => 17, 'name' => 'French', 'code' => 'fra'],
            ['id' => 93, 'name' => 'German', 'code' => 'deu'],
            ['id' => 5, 'name' => 'Spanish', 'code' => 'spa'],
        ]);
        $this->assertSame([93, 17, 5], array_keys($options));
        $this->assertSame('Deutsch', $options[93]);
    }

    public function test_shared_display_labels_identify_stored_names_and_codes(): void
    {
        if (!class_exists(\Locale::class)) $this->markTestSkipped('Localized language names require intl.');
        app()->setLocale('en');
        $options = $this->languageOptions([
            ['id' => 24, 'name' => 'Farsi', 'code' => 'fas'],
            ['id' => 54, 'name' => 'Persian', 'code' => 'per'],
            ['id' => 20, 'name' => 'Dutch', 'code' => 'dut'],
        ]);
        $this->assertSame('Persian (Farsi; fas)', $options[24]);
        $this->assertSame('Persian (Persian; per)', $options[54]);
        $this->assertSame('Dutch', $options[20]);
        $this->assertSame([20, 24, 54], array_keys($options));
    }
}
