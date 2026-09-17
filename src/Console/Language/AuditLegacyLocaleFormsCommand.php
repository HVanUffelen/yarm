<?php

namespace Yarm\Yarm\Console\Language;

use Illuminate\Console\Command;
use Yarm\Yarm\Support\Locale;

class AuditLegacyLocaleFormsCommand extends Command
{
    protected $signature = 'yarm:languages:audit-legacy-locale
                            {--show-resolved : Include resolved legacy forms in the output}';

    protected $description = 'Report legacy language forms that are not yet covered by the controlled locale registry';

    public function handle(): int
    {
        $audit = Locale::legacyLanguageFormAudit();
        $showResolved = (bool) $this->option('show-resolved');

        if ($showResolved) {
            $this->line('Resolved legacy forms: ' . count($audit['resolved']));
            $this->table(['Source', 'Form', 'Language'], array_map(
                static fn (array $row): array => [$row['source'], $row['form'], $row['language']],
                $audit['resolved']
            ));
        }

        $this->line('Unresolved legacy forms: ' . count($audit['unresolved']));
        $this->table(['Source', 'Form', 'Expected language'], array_map(
            static fn (array $row): array => [$row['source'], $row['form'], $row['expected_language']],
            $audit['unresolved']
        ));

        $this->line('Mismatched legacy forms: ' . count($audit['mismatched']));
        $this->table(['Source', 'Form', 'Expected language', 'Resolved language'], array_map(
            static fn (array $row): array => [$row['source'], $row['form'], $row['expected_language'], $row['resolved_language']],
            $audit['mismatched']
        ));

        return self::SUCCESS;
    }
}
