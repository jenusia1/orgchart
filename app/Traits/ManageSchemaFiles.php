<?php

namespace App\Traits;

use Illuminate\Support\Facades\Storage;
use function dd;

trait ManageSchemaFiles
{
    protected function copySchemaFiles($fromHashId, $toHashId)
    {
        $fromPath = "schemas/{$fromHashId}";

        if (!Storage::disk('public')->exists($fromPath)) return;

        $files = Storage::disk('public')->allFiles($fromPath);
        foreach ($files as $file) {
            $newFile = str_replace($fromHashId, $toHashId, $file);
            Storage::disk('public')->copy($file, $newFile);
        }
    }

    protected function deleteSchemaFiles($hashId)
    {
        $path = "schemas/{$hashId}";

        if (Storage::disk('public')->exists($path)) {
            Storage::disk('public')->deleteDirectory($path);
        }
    }

    protected function clearSchemaFiles($hashId)
    {
        $path = "schemas/{$hashId}";

        if (!Storage::disk('public')->exists($path)) {
            return;
        }

        $files = Storage::disk('public')->allFiles($path);
        foreach ($files as $file) {
            Storage::disk('public')->delete($file);
        }
    }

    protected function getSchemaFilesPath($hashId)
    {
        return storage_path("app/public/schemas/{$hashId}");
    }
}
