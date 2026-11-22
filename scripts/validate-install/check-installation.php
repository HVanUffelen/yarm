<?php

/*
 * Checks an installed YARM application from inside Laravel.
 *
 *   php check-installation.php APP_DIR fresh-database   stop unless the database is new: for
 *                                                       MySQL no tables at all, for SQLite a
 *                                                       file inside APP_DIR without YARM tables
 *                                                       (run before migrate, ID shifting, seeding)
 *   php check-installation.php APP_DIR shift-ids        let the reference-data tables start at
 *                                                       unusual IDs (after migrate, before seeding)
 *   php check-installation.php APP_DIR decoys-before    add a language row that shares the code
 *                                                       "dut" with Dutch, before seeding
 *   php check-installation.php APP_DIR decoys-after     add a language row that shares the code
 *                                                       "pap" with Papiamento, after seeding
 *   php check-installation.php APP_DIR counts           row counts of the reference-data tables
 *   php check-installation.php APP_DIR reference-data [expect-shifted]
 *                                                       semantic lookups and required rows
 *   php check-installation.php APP_DIR cache-write [KEY]
 *                                                       runtime directories and a file-cache write
 *   php check-installation.php APP_DIR queue-job        put a test job on the queue and wait
 *                                                       up to 60 seconds until a worker ran it
 *
 * Exits with 1 when a check fails.
 */

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

[$script, $app, $mode, $option] = array_pad($argv, 4, null);
if ($app === null || $mode === null) {
    fwrite(STDERR, "Usage: php check-installation.php APP_DIR fresh-database|shift-ids|decoys-before|decoys-after|counts|reference-data|cache-write|queue-job [OPTION]\n");
    exit(2);
}

require $app.'/vendor/autoload.php';
$laravel = require $app.'/bootstrap/app.php';
$laravel->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

const LOOKUPS = [
    'status' => ['statuses', 'name'],
    'role' => ['roles', 'name'],
    'language' => ['languages', 'code'],
    'identifier_type' => ['identifier_types', 'name'],
    'type' => ['types', 'name'],
    'genre' => ['genres', 'name'],
    'license' => ['licenses', 'name'],
    'format' => ['formats', 'name'],
    'style' => ['styles', 'name'],
    'user_role' => ['roles4users', 'slug'],
];

$failures = 0;
$fail = function (string $message) use (&$failures) {
    $failures++;
    echo "FAIL  $message\n";
};

// First IDs used for the noncanonical-ID test, as in the Ubuntu guide's tested setup.
const SHIFTED_IDS = [
    'statuses' => 101, 'types' => 205, 'roles' => 311, 'genres' => 420, 'formats' => 530,
    'styles' => 640, 'licenses' => 750, 'identifier_types' => 860, 'groups' => 970,
    'roles4users' => 1080, 'places' => 5001, 'languages' => 9901,
];

// Rows that seeding creates, with the table they must be in when the IDs are shifted.
const SHIFTED_ROWS = [
    ['status', 'Checked', 'statuses'], ['type', 'Book Whole', 'types'], ['role', 'author', 'roles'],
    ['language', 'eng', 'languages'], ['user_role', 'admin', 'roles4users'],
];

// Language codes that several rows may share, and the row each code must resolve to
// (the canonical names in Yarm\Yarm\Services\ReferenceDataResolver).
const CANONICAL_LANGUAGE_NAMES = ['dut' => ['dutch'], 'pap' => ['papiamento', 'papiamento (aruba)']];

// Decoy rows that share a code with a canonical language. One is inserted before seeding,
// so it gets a lower ID than the canonical row; the other after, so it gets a higher ID.
const DECOYS = [
    'decoys-before' => ['name' => 'Dutch (Suriname)', 'code' => 'dut'],
    'decoys-after' => ['name' => 'Papiamentu (Curaçao/Bonaire)', 'code' => 'pap'],
];

switch ($mode) {
    case 'fresh-database':
        // The checks change the database (migrations, ID shifting, seeding), so they
        // must only ever run on a database that was created for them.
        $connection = DB::connection();
        $driver = $connection->getDriverName();
        if ($driver === 'mysql' || $driver === 'mariadb') {
            $name = $connection->getDatabaseName();
            $tables = array_map(fn ($row) => $row->name, $connection->select(
                'SELECT table_name AS name FROM information_schema.tables WHERE table_schema = DATABASE()'));
            if ($tables !== []) {
                $fail("the MySQL database '$name' already has ".count($tables).' table(s), for example '
                    .implode(', ', array_slice($tables, 0, 5)).'. Use a new, empty database.');
            } else {
                echo "OK    the MySQL database '$name' is empty\n";
            }
        } elseif ($driver === 'sqlite') {
            $tables = array_map(fn ($row) => $row->name, $connection->select(
                "SELECT name FROM sqlite_master WHERE type = 'table'"));
            $file = (string) $connection->getConfig('database');
            $real = realpath($file) ?: $file;
            $base = realpath(base_path()) ?: base_path();
            if (!str_starts_with($real, rtrim($base, '/').'/')) {
                $fail("the SQLite database $real is outside the new application $base. Use the application's own database file.");
            } elseif (in_array('refs', $tables, true)) {
                $fail("the SQLite database $real already contains YARM tables.");
            } else {
                echo "OK    the SQLite database $real belongs to the new application and has no YARM tables\n";
            }
        } else {
            $fail("fresh-database is not implemented for the $driver driver");
        }
        break;

    case 'decoys-before':
    case 'decoys-after':
        $row = DECOYS[$mode] + ['enabled' => 'false'];
        if (!DB::table('languages')->where('name', $row['name'])->exists()) {
            DB::table('languages')->insert($row);
        }
        $id = DB::table('languages')->where('name', $row['name'])->value('id');
        echo "OK    decoy language '{$row['name']}' ({$row['code']}) has ID $id\n";
        break;

    case 'shift-ids':
        $driver = DB::connection()->getDriverName();
        foreach (SHIFTED_IDS as $table => $first) {
            $max = (int) DB::table($table)->max('id');
            $next = max($first, $max + 1);
            if ($driver === 'mysql' || $driver === 'mariadb') {
                DB::statement("ALTER TABLE `$table` AUTO_INCREMENT = $next");
            } elseif ($driver === 'sqlite') {
                DB::table('sqlite_sequence')->where('name', $table)->delete();
                DB::table('sqlite_sequence')->insert(['name' => $table, 'seq' => $next - 1]);
            } else {
                $fail("shift-ids is not implemented for the $driver driver");
                break;
            }
            echo sprintf("OK    %-17s next ID %d%s\n", $table, $next, $max > 0 ? " (already has rows up to $max)" : '');
        }
        break;

    case 'counts':
        foreach (LOOKUPS as [$table]) {
            echo $table.' '.DB::table($table)->count()."\n";
        }
        foreach (['groups', 'places'] as $table) {
            echo $table.' '.DB::table($table)->count()."\n";
        }
        break;

    case 'reference-data':
        $resolver = app(Yarm\Yarm\Services\ReferenceDataResolver::class);
        Yarm\Yarm\Services\ReferenceDataResolver::clear();
        foreach (LOOKUPS as $kind => [$table, $key]) {
            $failuresBefore = $failures;
            $rows = DB::table($table)->whereNotNull($key)->where($key, '!=', '')->get(['id', $key]);
            $byKey = $rows->groupBy(fn ($row) => mb_strtolower(trim((string) $row->{$key})));
            $checked = 0;
            foreach ($byKey as $value => $matches) {
                if ($matches->count() > 1) {
                    // Only the language codes in CANONICAL_LANGUAGE_NAMES may be shared, and they
                    // must resolve to their canonical row, whatever order the rows were inserted in.
                    $canonical = $kind === 'language' ? (CANONICAL_LANGUAGE_NAMES[$value] ?? null) : null;
                    if ($canonical === null) {
                        $fail("$kind '$value' is used by ".$matches->count().' rows (IDs '.$matches->pluck('id')->implode(', ').')');
                        continue;
                    }
                    $id = $resolver->resolve($kind, $value);
                    $name = DB::table($table)->where('id', $id)->value('name');
                    if (!in_array(mb_strtolower(trim((string) $name)), $canonical, true)) {
                        $fail("$kind '$value' resolved to ID ".var_export($id, true)." ('$name') instead of its canonical row");
                    } else {
                        echo "OK    shared $kind code '$value': ".$matches->count()." rows (IDs ".$matches->pluck('id')->implode(', ')."), resolves to ID $id ($name)\n";
                    }
                    $checked++;
                    continue;
                }
                $expected = (int) $matches->first()->id;
                $id = $resolver->resolve($kind, $matches->first()->{$key});
                if ($id !== $expected) {
                    $fail("$kind '$value' resolved to ".var_export($id, true)." instead of $expected");
                }
                $checked++;
            }
            $min = $rows->min('id');
            echo sprintf("%-5s %-15s %4d keys, lowest ID %s\n",
                $failures > $failuresBefore ? 'FAIL' : 'OK', $kind, $checked, $min ?? '-');
        }
        foreach (SHIFTED_ROWS as [$kind, $value, $table]) {
            $id = $resolver->resolve($kind, $value);
            if ($id === null) {
                $fail("required $kind '$value' is missing");
            } elseif ($option === 'expect-shifted' && $id < SHIFTED_IDS[$table]) {
                $fail("$kind '$value' has ID $id, below ".SHIFTED_IDS[$table].': the IDs were not shifted');
            } elseif ($option === 'expect-shifted') {
                echo "OK    $kind '$value' has the shifted ID $id\n";
            }
        }
        break;

    case 'cache-write':
        $user = function_exists('posix_getpwuid') ? posix_getpwuid(posix_geteuid())['name'] : get_current_user();
        echo "running as: $user\n";
        foreach ([storage_path('framework/cache/data'), storage_path('framework/sessions'),
                  storage_path('framework/views'), storage_path('logs'), base_path('bootstrap/cache')] as $dir) {
            if (!is_dir($dir)) {
                $fail("missing directory $dir");
            } elseif (!is_writable($dir)) {
                $fail("$dir is not writable by $user");
            } else {
                echo "OK    writable: $dir\n";
            }
        }
        // With a KEY, another user can write the same entry first, so that its cache
        // subdirectories already exist and belong to that user.
        $key = $option ?? 'yarm-validate-'.bin2hex(random_bytes(4));
        $value = "ok-$user";
        try {
            Cache::store('file')->put($key, $value, 600);
            if (Cache::store('file')->get($key) !== $value) {
                $fail('file cache returned a different value');
            } else {
                echo "OK    file-cache write and read of '$key' as $user\n";
            }
            if ($option === null) {
                Cache::store('file')->forget($key);
            }
        } catch (Throwable $e) {
            $fail('file-cache write failed: '.$e->getMessage());
        }
        break;

    case 'queue-job':
        // A queued closure that only stores a value in the cache, so the check can
        // see that a running worker picked it up.
        $key = 'yarm-validate-queue-'.bin2hex(random_bytes(4));
        dispatch(function () use ($key) {
            Cache::put($key, 'done', 600);
        });
        echo 'job queued on connection '.config('queue.default')."\n";
        for ($i = 0; $i < 60 && Cache::get($key) !== 'done'; $i++) {
            sleep(1);
        }
        if (Cache::get($key) === 'done') {
            echo "OK    the queue worker ran the test job within {$i} seconds\n";
            Cache::forget($key);
        } else {
            $fail('no queue worker ran the test job within 60 seconds');
        }
        break;

    default:
        fwrite(STDERR, "Unknown mode: $mode\n");
        exit(2);
}

exit($failures > 0 ? 1 : 0);
