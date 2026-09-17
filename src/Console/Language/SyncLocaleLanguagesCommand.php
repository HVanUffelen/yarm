<?php

namespace Yarm\Yarm\Console\Language;

use Illuminate\Console\Command;
use Yarm\Yarm\Models\Language;
use Yarm\Yarm\Support\Locale;

class SyncLocaleLanguagesCommand extends Command
{
    protected $signature = 'yarm:languages:sync-locale
                            {--apply : Create missing languages; without this the command only reports}
                            {--enabled=false : Enabled value for newly created languages, default false}';

    protected $description = 'Report or create DB languages from the controlled YARM locale registry';

    public function handle(): int
    {
        $apply = (bool) $this->option('apply');
        $enabled = $this->normalizeEnabledOption((string) $this->option('enabled'));
        $stats = [
            'controlled' => 0,
            'present' => 0,
            'missing' => 0,
            'created' => 0,
            'skipped' => 0,
        ];

        $rows = [];
        foreach (Locale::controlledLanguages() as $language) {
            $stats['controlled']++;

            if (!($language['safe_to_auto_create'] ?? false)) {
                $stats['skipped']++;
                $rows[] = [$language['name'] ?? '', $language['iso_639_2'] ?? '', 'skipped', 'No controlled ISO-639-2 code'];
                continue;
            }

            $existing = $this->findExistingLanguage($language);
            if ($existing !== null) {
                $stats['present']++;
                $rows[] = [$language['name'], $language['iso_639_2'], 'present', 'DB id ' . $existing->id . ', code ' . $existing->code];
                continue;
            }

            $stats['missing']++;
            if ($apply) {
                $created = Language::query()->create([
                    'name' => $language['name'],
                    'code' => $language['iso_639_2'],
                    'enabled' => $enabled,
                ]);
                $stats['created']++;
                $rows[] = [$language['name'], $language['iso_639_2'], 'created', 'DB id ' . $created->id . ', enabled ' . $enabled];
            } else {
                $rows[] = [$language['name'], $language['iso_639_2'], 'missing', 'Use --apply to create, enabled ' . $enabled];
            }
        }

        $this->table(['Language', 'ISO-639-2', 'Status', 'Details'], $rows);
        $this->line('Controlled: ' . $stats['controlled']);
        $this->line('Present: ' . $stats['present']);
        $this->line('Missing: ' . $stats['missing']);
        $this->line(($apply ? 'Created: ' : 'Would create: ') . ($apply ? $stats['created'] : $stats['missing']));
        $this->line('Skipped: ' . $stats['skipped']);

        return self::SUCCESS;
    }

    private function findExistingLanguage(array $language): ?Language
    {
        $name = trim((string) ($language['name'] ?? ''));
        $iso6391 = trim((string) ($language['iso_639_1'] ?? ''));
        $iso6392 = trim((string) ($language['iso_639_2'] ?? ''));

        return Language::query()
            ->where(function ($query) use ($name, $iso6391, $iso6392): void {
                if ($name !== '') {
                    $query->orWhere('name', $name);
                }
                if ($iso6391 !== '') {
                    $query->orWhere('code', $iso6391);
                }
                if ($iso6392 !== '') {
                    $query->orWhere('code', $iso6392);
                }
            })
            ->first();
    }

    private function normalizeEnabledOption(string $enabled): string
    {
        $enabled = strtolower(trim($enabled));

        return in_array($enabled, ['1', 'true', 'yes', 'on'], true) ? 'true' : 'false';
    }
}
