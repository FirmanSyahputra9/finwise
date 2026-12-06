<?php

namespace App\Support;

use Illuminate\Support\Facades\File;

class ReleaseLogRepository
{
    /**
     * @return list<array{version: string, date: string, title: string, new: list<string>, changed: list<string>, removed: list<string>}>
     */
    public function all(): array
    {
        $locale = in_array(app()->getLocale(), ['id', 'en', 'ja'], true) ? app()->getLocale() : 'id';
        $localizedPath = storage_path('app/public/release-logs/'.($locale === 'id' ? 'release.log' : 'release.'.$locale.'.log'));
        $path = File::exists($localizedPath)
            ? $localizedPath
            : storage_path('app/public/release-logs/release.log');

        if (! File::exists($path)) {
            return [];
        }

        $releases = [];
        $release = null;
        $section = null;
        foreach (preg_split('/\R/u', File::get($path)) ?: [] as $line) {
            if (preg_match('/^##\s+\[([^\]]+)]\s+-\s+(\d{4}-\d{2}-\d{2})\s*$/u', trim($line), $matches)) {
                if ($release !== null) {
                    $releases[] = $release;
                }

                $release = [
                    'version' => $matches[1],
                    'date' => $matches[2],
                    'title' => '',
                    'new' => [],
                    'changed' => [],
                    'removed' => [],
                ];
                $section = null;

                continue;
            }

            if ($release === null) {
                continue;
            }

            if (preg_match('/^###\s+(.+)$/u', trim($line), $matches)) {
                $release['title'] = trim($matches[1]);
                $section = null;

                continue;
            }

            if (preg_match('/^####\s+(.+)$/u', trim($line), $matches)) {
                $heading = mb_strtolower(trim($matches[1]));
                $section = match (true) {
                    str_contains($heading, 'dihapus'), str_contains($heading, 'removed') => 'removed',
                    str_contains($heading, 'diperbarui'), str_contains($heading, 'diubah'), str_contains($heading, 'changed') => 'changed',
                    str_contains($heading, 'fitur'), str_contains($heading, 'feature') => 'new',
                    default => null,
                };

                continue;
            }

            if ($section !== null && preg_match('/^\s*-\s+(.+?)\s*$/u', $line, $matches)) {
                $release[$section][] = trim($matches[1]);
            }
        }

        if ($release !== null) {
            $releases[] = $release;
        }

        usort($releases, fn (array $left, array $right): int => version_compare($right['version'], $left['version']));

        return $releases;
    }

    /** @return array{version: string, date: string, title: string, new: list<string>, changed: list<string>, removed: list<string>}|null */
    public function find(string $version): ?array
    {
        foreach ($this->all() as $release) {
            if ($release['version'] === $version) {
                return $release;
            }
        }

        return null;
    }
}
