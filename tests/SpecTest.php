<?php

use function Asciito\Facturama\Tests\spec;

require_once __DIR__.'/Helpers.php';

/*
| bin/spec runs as a process over spec/openapi.json and writes its reference
| into a temporary directory. Without the spec, every test is skipped.
*/

function specTool(string ...$arguments): array
{
    $command = escapeshellarg(PHP_BINARY).' '.escapeshellarg(dirname(__DIR__).'/bin/spec').' '
        .implode(' ', array_map('escapeshellarg', $arguments)).' 2>&1';
    exec($command, $output, $code);

    return [$code, implode("\n", $output)];
}

function referenceDir(): string
{
    return sys_get_temp_dir().'/facturama-reference-'.getmypid();
}

/**
 * @return list<string>
 */
function referenceFiles(): array
{
    $files = [];

    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(referenceDir(), FilesystemIterator::SKIP_DOTS)) as $file) {
        if ($file->getExtension() === 'md') {
            $files[] = $file->getPathname();
        }
    }

    sort($files);

    return $files;
}

/**
 * @return array<string, array<string, mixed>>
 */
function specOperations(): array
{
    $spec = spec();
    $operations = [];

    foreach ($spec['paths'] as $path => $item) {
        foreach ($item as $verb => $operation) {
            $operations[$operation['operationId']] = ['verb' => strtoupper($verb), 'path' => $path];
        }
    }

    return $operations;
}

beforeAll(function () {
    if (! is_file(dirname(__DIR__).'/spec/openapi.json')) {
        return;
    }

    [$code, $output] = specTool('docs', referenceDir());

    expect($code)->toBe(0, $output);
});

beforeEach(function () {
    spec();
});

afterAll(function () {
    if (! is_dir(referenceDir())) {
        return;
    }

    $files = new RecursiveDirectoryIterator(referenceDir(), FilesystemIterator::SKIP_DOTS);

    foreach (new RecursiveIteratorIterator($files, RecursiveIteratorIterator::CHILD_FIRST) as $file) {
        $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
    }

    rmdir(referenceDir());
});

it('lists every unique operation of the spec once', function () {
    $operations = specOperations();
    $aliases = array_filter(
        array_keys($operations),
        fn (string $id) => isset($operations[preg_replace('/\d+$/', '', $id)]) && preg_replace('/\d+$/', '', $id) !== $id,
    );

    $index = (string) file_get_contents(referenceDir().'/index.md');
    preg_match_all('/^\|.*\[(\w+)\]\(endpoints\/[\w-]+\.md#\w+\).*$/m', $index, $rows);

    expect($rows[1])->toHaveCount(68)
        ->and($rows[1])->toEqualCanonicalizing(array_values(array_diff(array_keys($operations), $aliases)));

    foreach ($aliases as $alias) {
        $base = preg_replace('/\d+$/', '', $alias);
        $row = $rows[0][array_search($base, $rows[1], true)];

        expect($row)->toContain("`{$operations[$alias]['verb']} {$operations[$alias]['path']}`");
    }
});

it('writes one file per schema and per group', function () {
    $spec = spec();

    expect(glob(referenceDir().'/schemas/*.md'))->toHaveCount(213)
        ->and(array_map(fn (string $file) => basename($file, '.md'), glob(referenceDir().'/schemas/*.md')))
        ->toEqualCanonicalizing(array_keys($spec['components']['schemas']))
        ->and(glob(referenceDir().'/endpoints/*.md'))->toHaveCount(8);

    $broken = [];

    foreach (referenceFiles() as $file) {
        preg_match_all('/\]\(([^)\s]+)\)/', (string) file_get_contents($file), $links);

        foreach ($links[1] as $link) {
            [$target, $anchor] = array_pad(explode('#', $link, 2), 2, null);
            $path = $target === '' ? $file : dirname($file).'/'.$target;

            $path = realpath($path) ?: $path;

            if (! is_file($path)) {
                $broken[] = "{$file} -> {$link}";
            } elseif ($anchor !== null && str_starts_with($path, referenceDir()) && ! str_contains(strtolower((string) file_get_contents($path)), "\n## {$anchor}\n")) {
                $broken[] = "{$file} -> {$link}";
            }
        }
    }

    expect($broken)->toBe([]);
});

it('writes the same reference twice', function () {
    $hashes = fn () => array_map(fn (string $file) => md5_file($file), referenceFiles());

    $first = $hashes();
    [$code] = specTool('docs', referenceDir());

    expect($code)->toBe(0)
        ->and($hashes())->toBe($first);
});

it('documents the cancellation status of the spec', function () {
    $schema = (string) file_get_contents(referenceDir().'/schemas/CancelationViewModel.md');
    $group = (string) file_get_contents(referenceDir().'/endpoints/cfdi.md');
    $section = explode("\n## ", $group);
    $getStatus = current(array_filter($section, fn (string $part) => str_starts_with(ltrim($part, "# \n"), 'Cfdi_GetStatus') || str_starts_with($part, 'Cfdi_GetStatus')));

    expect($schema)->toMatch('/`Status`.*canceled, requested ,rejected/')
        ->and($getStatus)->toContain('](../schemas/CancelationViewModel.md)');
});

it('marks as implemented what the code implements', function () {
    $section = function (string $operationId): string {
        foreach (glob(referenceDir().'/endpoints/*.md') ?: [] as $file) {
            foreach (explode("\n## ", (string) file_get_contents($file)) as $part) {
                if (str_starts_with($part, "{$operationId}\n")) {
                    return $part;
                }
            }
        }

        return '';
    };

    expect($section('CfdisLite_Get'))->toContain('**Badges:** implemented ·', '**SDK:** `Cfdis::find()`')
        ->not->toContain('(shell)')
        ->and($section('CsdsLite_Get'))->toContain('**Badges:** refused ·', '**SDK:** `Csds::find()` (refused: ');
});

it('marks as tested what the contract tests call', function () {
    $section = function (string $operationId): string {
        foreach (glob(referenceDir().'/endpoints/*.md') ?: [] as $file) {
            foreach (explode("\n## ", (string) file_get_contents($file)) as $part) {
                if (str_starts_with($part, "{$operationId}\n")) {
                    return $part;
                }
            }
        }

        return '';
    };
    $index = (string) file_get_contents(referenceDir().'/index.md');

    expect($section('Product_Get'))->toContain('**Badges:** implemented · tested · validated')
        ->and($section('CsdsLite_Get'))->toContain('**Badges:** refused · untested · not validated')
        ->and(preg_match_all('/^\| \w[\w ]* · tested · /m', $index))->toBe(66);
});

it('marks the refused operations with their reason', function () {
    $index = (string) file_get_contents(referenceDir().'/index.md');
    $parts = explode("\n## ", (string) file_get_contents(referenceDir().'/endpoints/api-lite.md'));
    $refused = [
        'CsdsLite_GetAll' => ['Csds::all()', 'it answers the private key and the password of every CSD'],
        'CsdsLite_Get' => ['Csds::find()', 'it answers the private key and the password of the CSD'],
    ];

    foreach ($refused as $operationId => [$method, $reason]) {
        $section = current(array_filter($parts, fn (string $part) => str_starts_with($part, "{$operationId}\n")));

        expect($index)->toMatch("/^\| refused · untested · not validated\s*\|.*\[{$operationId}\]/m")
            ->and($section)->toContain(
                '**Badges:** refused · untested · not validated',
                "**SDK:** `{$method}` (refused: {$reason})",
            )
            ->not->toContain('(shell)');
    }
});

it('marks as validated what the sandbox answered', function () {
    $section = function (string $operationId): string {
        foreach (glob(referenceDir().'/endpoints/*.md') ?: [] as $file) {
            foreach (explode("\n## ", (string) file_get_contents($file)) as $part) {
                if (str_starts_with($part, "{$operationId}\n")) {
                    return $part;
                }
            }
        }

        return '';
    };

    expect($section('Retenciones_Get'))->toContain('· validated')->toMatch('/\*\*Sandbox:\*\* (matches its schema|differs from the spec: )/')
        ->and($section('Cfdi_SendEmail'))->toContain('· not validated')->toContain('**Sandbox:** not validated: it would send an email');
});

it('gives a reason for every operation not validated', function () {
    $recorded = array_unique(array_filter(array_map(fn (?array $answer) => $answer[0] ?? null, require __DIR__.'/Schemas/recorded.php')));
    $implemented = [];

    foreach (glob(referenceDir().'/endpoints/*.md') ?: [] as $file) {
        foreach (explode("\n## ", (string) file_get_contents($file)) as $part) {
            if (str_contains($part, '**Badges:** implemented')) {
                $implemented[strtok($part, "\n")] = $part;
            }
        }
    }

    $notValidated = array_keys(array_filter($implemented, fn (string $part) => str_contains($part, '· not validated')));
    preg_match('/^const NOT_VALIDATED = \[\n(.*?)^\];/ms', (string) file_get_contents(dirname(__DIR__).'/bin/spec'), $table);
    preg_match_all("/^    '(\w+)' => '/m", $table[1], $reasons);

    expect($reasons[1])->toHaveCount(12)->toEqualCanonicalizing($notValidated)
        ->and(array_intersect($reasons[1], $recorded))->toBe([]);

    foreach ($implemented as $operationId => $part) {
        expect($part)->toMatch('/\*\*Sandbox:\*\* .+/', $operationId);
    }
});
