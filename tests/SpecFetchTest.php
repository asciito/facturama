<?php

/*
| bin/spec fetch, run as a process from a copy of the package in a temporary
| directory whose SPEC_URL is a local file: nothing here reaches the network
| nor the real spec/.
*/

function fetchDir(string $path = ''): string
{
    return sys_get_temp_dir().'/facturama-fetch-'.getmypid().$path;
}

/**
 * Publishes a spec at the address the copied tool downloads from.
 */
function publishSpec(string $title): string
{
    $body = json_encode(['openapi' => '3.0.0', 'info' => ['title' => $title, 'version' => 'v1'], 'paths' => []], JSON_THROW_ON_ERROR);
    file_put_contents(fetchDir('/published.json'), $body);

    return $body;
}

function pinSpec(string $body): string
{
    $version = "fetched: 2026-01-01\nsha256: ".hash('sha256', $body)."\nversion: v1\n";
    file_put_contents(fetchDir('/spec/VERSION'), $version);

    return $version;
}

/**
 * @return array{0: int, 1: string}
 */
function copiedSpecTool(string ...$arguments): array
{
    $command = implode(' ', array_map('escapeshellarg', [PHP_BINARY, fetchDir('/bin/spec'), ...$arguments])).' 2>&1';
    exec($command, $output, $code);

    return [$code, implode("\n", $output)];
}

beforeEach(function () {
    mkdir(fetchDir('/bin'), recursive: true);
    mkdir(fetchDir('/spec'));

    $source = (string) file_get_contents(dirname(__DIR__).'/bin/spec');
    $url = "/^const SPEC_URL = '.+';$/m";
    expect(preg_match($url, $source))->toBe(1);

    file_put_contents(fetchDir('/bin/spec'), preg_replace($url, 'const SPEC_URL = '.var_export(fetchDir('/published.json'), true).';', $source));
});

afterEach(function () {
    array_map('unlink', array_filter(glob(fetchDir('/{,bin/,spec/}*'), GLOB_BRACE) ?: [], 'is_file'));
    array_map('rmdir', [fetchDir('/bin'), fetchDir('/spec'), fetchDir()]);
});

it('saves the spec whose hash is the one of spec/VERSION', function () {
    $body = publishSpec('Pinned');
    $version = pinSpec($body);

    [$code, $output] = copiedSpecTool('fetch');

    expect($code)->toBe(0, $output)
        ->and(file_get_contents(fetchDir('/spec/openapi.json')))->toBe($body)
        ->and(file_get_contents(fetchDir('/spec/VERSION')))->toBe($version);
});

it('rejects a spec with another hash and writes nothing', function () {
    $version = pinSpec('the pinned spec');
    file_put_contents(fetchDir('/spec/openapi.json'), 'the pinned spec');
    publishSpec('Changed');

    [$code, $output] = copiedSpecTool('fetch');

    expect($code)->toBe(1)
        ->and($output)->toContain('does not match the sha256 of spec/VERSION', 'bin/spec fetch --update')
        ->and(file_get_contents(fetchDir('/spec/openapi.json')))->toBe('the pinned spec')
        ->and(file_get_contents(fetchDir('/spec/VERSION')))->toBe($version);
});

it('rejects any spec when spec/VERSION has no hash', function () {
    publishSpec('Unpinned');

    expect(copiedSpecTool('fetch')[0])->toBe(1)
        ->and(is_file(fetchDir('/spec/openapi.json')))->toBeFalse();
});

it('accepts a new spec and pins it with --update', function () {
    pinSpec('the pinned spec');
    $body = publishSpec('Changed');

    [$code, $output] = copiedSpecTool('fetch', '--update');

    expect($code)->toBe(0, $output)
        ->and(file_get_contents(fetchDir('/spec/openapi.json')))->toBe($body)
        ->and(file_get_contents(fetchDir('/spec/VERSION')))->toContain('sha256: '.hash('sha256', $body));
});

it('only compares with --check', function () {
    $version = pinSpec(publishSpec('Pinned'));

    expect(copiedSpecTool('fetch', '--check'))->toBe([0, 'The published spec has not changed.']);

    publishSpec('Changed');

    expect(copiedSpecTool('fetch', '--check'))->toBe([1, 'The published spec changed.'])
        ->and(is_file(fetchDir('/spec/openapi.json')))->toBeFalse()
        ->and(file_get_contents(fetchDir('/spec/VERSION')))->toBe($version);
});

it('says when the spec cannot be downloaded', function () {
    pinSpec('the pinned spec');

    [$code, $output] = copiedSpecTool('fetch');

    expect($code)->toBe(1)
        ->and($output)->toStartWith('Could not download ');
});

it('shows how to use it for an unknown command or docs without a directory', function (string $command) {
    [$code, $output] = copiedSpecTool($command);

    expect($code)->toBe(1)
        ->and($output)->toStartWith('Usage: bin/spec');
})->with(['unknown', 'docs']);
