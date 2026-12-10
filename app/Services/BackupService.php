<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use ZipArchive;

class BackupService
{
    public function backupDirectory(): string
    {
        $dir = storage_path('app/backups');
        File::ensureDirectoryExists($dir);

        return $dir;
    }

    public function listBackups(): array
    {
        $dir = $this->backupDirectory();
        $files = File::files($dir);
        $list = [];
        foreach ($files as $f) {
            $ext = strtolower($f->getExtension());
            if (! in_array($ext, ['sql', 'zip'], true)) {
                continue;
            }
            $list[] = (object) [
                'name' => $f->getFilename(),
                'type' => strtoupper($ext),
                'size' => $f->getSize(),
                'modified_at' => date('M d, Y H:i', $f->getMTime()),
                'mtime' => $f->getMTime(),
            ];
        }
        usort($list, fn ($a, $b) => $b->mtime <=> $a->mtime);

        return $list;
    }

    public function createDatabaseBackup(): string
    {
        $dir = $this->backupDirectory();
        $stamp = date('Ymd_His');
        $path = $dir.DIRECTORY_SEPARATOR."bizpilot_db_{$stamp}.sql";
        $driver = DB::connection()->getDriverName();

        $out = "-- BizPilot Database Backup ({$driver}) @ ".date('c')."\n";
        $out .= "SET FOREIGN_KEY_CHECKS=0;\n\n";

        $tables = match ($driver) {
            'sqlite' => collect(DB::select("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%' ORDER BY name"))->pluck('name')->all(),
            default => array_map(fn ($row) => array_values((array) $row)[0], DB::select('SHOW TABLES')),
        };

        foreach ($tables as $table) {
            $rows = DB::table($table)->get();
            $out .= "-- Table: {$table} (".$rows->count()." rows)\n";
            foreach ($rows as $row) {
                $arr = (array) $row;
                $cols = implode(', ', array_map(fn ($c) => '`'.str_replace('`', '', (string) $c).'`', array_keys($arr)));
                $vals = implode(', ', array_map(function ($v) {
                    if ($v === null) {
                        return 'NULL';
                    }
                    if (is_bool($v)) {
                        return $v ? '1' : '0';
                    }
                    if (is_int($v) || is_float($v)) {
                        return (string) $v;
                    }

                    return "'".str_replace(["\\", "'", "\r", "\n"], ["\\\\", "\\'", "\\r", "\\n"], (string) $v)."'";
                }, array_values($arr)));
                $out .= "INSERT INTO `{$table}` ({$cols}) VALUES ({$vals});\n";
            }
            $out .= "\n";
        }

        $out .= "SET FOREIGN_KEY_CHECKS=1;\n";
        file_put_contents($path, $out);

        return basename($path);
    }

    public function createCodeBackup(): ?string
    {
        if (! class_exists(ZipArchive::class)) {
            return null;
        }

        $dir = $this->backupDirectory();
        $stamp = date('Ymd_His');
        $zipPath = $dir.DIRECTORY_SEPARATOR."bizpilot_code_{$stamp}.zip";

        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            return null;
        }

        $root = base_path();
        $includeDirs = ['app', 'bootstrap', 'config', 'database', 'public', 'resources', 'routes', 'tests'];
        foreach ($includeDirs as $sub) {
            $full = $root.DIRECTORY_SEPARATOR.$sub;
            if (! is_dir($full)) {
                continue;
            }
            $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($full, \FilesystemIterator::SKIP_DOTS));
            foreach ($iterator as $file) {
                if ($file->isFile()) {
                    $rel = str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));
                    $zip->addFromString($rel, file_get_contents($file->getPathname()));
                }
            }
        }

        foreach (['composer.json', 'artisan', '.env.example'] as $single) {
            $fp = $root.DIRECTORY_SEPARATOR.$single;
            if (is_file($fp)) {
                $zip->addFromString($single, file_get_contents($fp));
            }
        }

        $zip->close();

        return basename($zipPath);
    }
}
