<?php

namespace Modules\AppManager\App\Http\Controllers\Admin\Concerns;

use Illuminate\Http\UploadedFile;
use Modules\AppManager\App\Support\W3appStorage;

trait StoresPublicUploads
{
    protected function storePublicFile(UploadedFile $file, string $dir, string $basename): string
    {
        return W3appStorage::storeUpload($file, $dir, $basename);
    }

    protected function deletePublicPath(?string $path): void
    {
        W3appStorage::delete($path);
    }
}
