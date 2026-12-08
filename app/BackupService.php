<?php
declare(strict_types=1);

namespace App;

use PharData;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use ZipArchive;

class BackupService
{
    public const MAX_RETENTION = 14;

    public static function backupDir(): string
    {
        return dirname(__DIR__) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'backups';
    }

    /**
     * Create a timestamped ZIP backup of master DB, tenant DBs, and uploads.
     *
     * @return array{filename: string, path: string, size_bytes: int, files_count: int, pruned: int}
     */
    public static function createBackup(bool $includeUploads = true): array
    {
        $dir = self::backupDir();
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new RuntimeException('Gagal membuat direktori backup.');
        }

        $rootDir = dirname(__DIR__);
        $stamp = date('Ymd_His');
        $filesCount = 0;

        if (class_exists(ZipArchive::class)) {
            $filename = 'branchly_backup_' . $stamp . '.zip';
            $archivePath = $dir . DIRECTORY_SEPARATOR . $filename;

            $zip = new ZipArchive();
            if ($zip->open($archivePath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('Gagal membuka file arsip backup.');
            }

            $masterDb = $rootDir . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'master.sqlite';
            if (is_file($masterDb)) {
                $zip->addFile($masterDb, 'storage/master.sqlite');
                $filesCount++;
            }

            $tenantsDir = $rootDir . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'tenants';
            if (is_dir($tenantsDir)) {
                $filesCount += self::addDirectoryToArchive($zip, $tenantsDir, 'storage/tenants');
            }

            if ($includeUploads) {
                $uploadsDir = $rootDir . DIRECTORY_SEPARATOR . 'uploads';
                if (is_dir($uploadsDir)) {
                    $filesCount += self::addDirectoryToArchive($zip, $uploadsDir, 'uploads');
                }
            }

            $zip->close();
        } elseif (class_exists(PharData::class)) {
            $tarName = 'branchly_backup_' . $stamp . '.tar';
            $tarPath = $dir . DIRECTORY_SEPARATOR . $tarName;
            $phar = new PharData($tarPath);

            $masterDb = $rootDir . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'master.sqlite';
            if (is_file($masterDb)) {
                $phar->addFile($masterDb, 'storage/master.sqlite');
                $filesCount++;
            }

            $tenantsDir = $rootDir . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'tenants';
            if (is_dir($tenantsDir)) {
                $filesCount += self::addDirectoryToArchive($phar, $tenantsDir, 'storage/tenants');
            }

            if ($includeUploads) {
                $uploadsDir = $rootDir . DIRECTORY_SEPARATOR . 'uploads';
                if (is_dir($uploadsDir)) {
                    $filesCount += self::addDirectoryToArchive($phar, $uploadsDir, 'uploads');
                }
            }

            if (function_exists('gzopen')) {
                $phar->compress(\Phar::GZ);
                unset($phar);
                @unlink($tarPath);
                $filename = $tarName . '.gz';
                $archivePath = $tarPath . '.gz';
            } else {
                unset($phar);
                $filename = $tarName;
                $archivePath = $tarPath;
            }
        } else {
            throw new RuntimeException('Ekstensi PHP ZipArchive maupun PharData tidak tersedia di server.');
        }

        if (!is_file($archivePath)) {
            throw new RuntimeException('File backup gagal disimpan.');
        }

        $pruned = self::pruneOldBackups(self::MAX_RETENTION);

        return [
            'filename' => $filename,
            'path' => $archivePath,
            'size_bytes' => (int) filesize($archivePath),
            'files_count' => $filesCount,
            'pruned' => $pruned,
        ];
    }

    /**
     * List available backups sorted newest first.
     *
     * @return array<int, array{filename: string, size_bytes: int, created_at: string}>
     */
    public static function listBackups(): array
    {
        $dir = self::backupDir();
        if (!is_dir($dir)) {
            return [];
        }

        $items = [];
        $files = array_merge(
            glob($dir . DIRECTORY_SEPARATOR . 'branchly_backup_*.zip') ?: [],
            glob($dir . DIRECTORY_SEPARATOR . 'branchly_backup_*.tar.gz') ?: [],
            glob($dir . DIRECTORY_SEPARATOR . 'branchly_backup_*.tar') ?: []
        );
        foreach ($files as $file) {
            if (!is_file($file)) {
                continue;
            }
            $items[] = [
                'filename' => basename($file),
                'size_bytes' => (int) filesize($file),
                'created_at' => date('Y-m-d H:i:s', (int) filemtime($file)),
            ];
        }

        usort($items, static fn(array $a, array $b): int => strcmp($b['filename'], $a['filename']));
        return $items;
    }

    /**
     * Resolve a validated backup file path (prevents path traversal).
     */
    public static function resolveBackupPath(string $filename): string
    {
        $clean = basename(trim($filename));
        if (!preg_match('/^branchly_backup_\d{8}_\d{6}\.(zip|tar|tar\.gz)$/', $clean)) {
            throw new RuntimeException('Nama file backup tidak valid.');
        }
        $path = self::backupDir() . DIRECTORY_SEPARATOR . $clean;
        if (!is_file($path)) {
            throw new RuntimeException('File backup tidak ditemukan.');
        }
        return $path;
    }

    public static function deleteBackup(string $filename): void
    {
        $path = self::resolveBackupPath($filename);
        if (!@unlink($path)) {
            throw new RuntimeException('Gagal menghapus file backup.');
        }
    }

    private static function pruneOldBackups(int $keep): int
    {
        $all = self::listBackups();
        if (count($all) <= $keep) {
            return 0;
        }

        $removed = 0;
        foreach (array_slice($all, $keep) as $old) {
            $path = self::backupDir() . DIRECTORY_SEPARATOR . $old['filename'];
            if (is_file($path) && @unlink($path)) {
                $removed++;
            }
        }
        return $removed;
    }

    /**
     * @param ZipArchive|PharData $archive
     */
    private static function addDirectoryToArchive(object $archive, string $sourceDir, string $prefix): int
    {
        $count = 0;
        $sourceReal = realpath($sourceDir);
        if ($sourceReal === false) {
            return 0;
        }

        $it = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($sourceReal, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::LEAVES_ONLY
        );

        foreach ($it as $fileInfo) {
            if (!$fileInfo->isFile()) {
                continue;
            }
            $filePath = $fileInfo->getRealPath();
            if ($filePath === false) {
                continue;
            }
            $rel = ltrim(str_replace('\\', '/', substr($filePath, strlen($sourceReal))), '/');
            $archive->addFile($filePath, rtrim($prefix, '/') . '/' . $rel);
            $count++;
        }

        return $count;
    }
}
