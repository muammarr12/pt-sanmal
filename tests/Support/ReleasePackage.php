<?php

namespace Tests\Support;

use RuntimeException;
use ZipArchive;

/**
 * Memoizes the built release archive inside one PHP process so the four
 * package assertions inspect the same artifact instead of rebuilding it.
 */
final class ReleasePackage
{
    private static ?string $archive = null;

    public static function archivePath(): string
    {
        if (self::$archive !== null) {
            return self::$archive;
        }

        $repository = base_path();
        $output = sys_get_temp_dir().'/sanmal-release-package-test-'.getmypid().'.zip';

        $process = proc_open(
            ['bash', 'scripts/build-release.sh', $output],
            [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes,
            $repository
        );

        if (! is_resource($process)) {
            throw new RuntimeException('Gagal menjalankan scripts/build-release.sh.');
        }

        $stdout = stream_get_contents($pipes[1]);
        $stderr = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $status = proc_close($process);

        if ($status !== 0) {
            throw new RuntimeException("Build release gagal (exit {$status}).\n{$stdout}\n{$stderr}");
        }

        if (! is_file($output)) {
            throw new RuntimeException('Build release selesai tanpa menghasilkan arsip ZIP.');
        }

        return self::$archive = $output;
    }

    /**
     * @return array<int, string>
     */
    public static function entries(): array
    {
        $zip = new ZipArchive;
        $result = $zip->open(self::archivePath());

        if ($result !== true) {
            throw new RuntimeException('Arsip release tidak dapat dibuka.');
        }

        $entries = [];

        for ($index = 0; $index < $zip->numFiles; $index++) {
            $name = $zip->getNameIndex($index);

            if ($name !== false) {
                $entries[] = rtrim($name, '/');
            }
        }

        $zip->close();

        return $entries;
    }

    public static function readEntry(string $entry): string
    {
        $zip = new ZipArchive;
        $result = $zip->open(self::archivePath());

        if ($result !== true) {
            throw new RuntimeException('Arsip release tidak dapat dibuka.');
        }

        $contents = $zip->getFromName($entry);
        $zip->close();

        if (! is_string($contents)) {
            throw new RuntimeException("Berkas {$entry} tidak ditemukan di dalam arsip release.");
        }

        return $contents;
    }

    public static function extractTo(string $destination): string
    {
        $zip = new ZipArchive;

        if ($zip->open(self::archivePath()) !== true) {
            throw new RuntimeException('Arsip release tidak dapat dibuka untuk ekstraksi.');
        }

        $zip->extractTo($destination);
        $zip->close();

        // Ekstraksi memakai ruang disk sementara; dibersihkan otomatis saat proses selesai.
        register_shutdown_function(function () use ($destination) {
            self::removeDirectory($destination);
        });

        return $destination;
    }

    public static function removeDirectory(string $directory): void
    {
        if (! is_dir($directory)) {
            return;
        }

        $items = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );

        foreach ($items as $item) {
            $item->isDir() ? @rmdir($item->getPathname()) : @unlink($item->getPathname());
        }

        @rmdir($directory);
    }
}
