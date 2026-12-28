<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('w3app_files') || ! Schema::hasColumn('w3app_files', 'type')) {
            return;
        }

        DB::statement("ALTER TABLE `w3app_files` MODIFY `type` VARCHAR(50) NOT NULL COMMENT 'File purpose: screenshot, documentation, video, archive, other'");

        DB::table('w3app_files')
            ->where('detail', 'screenshot')
            ->update([
                'type' => 'screenshot',
                'detail' => null,
            ]);

        $leftovers = DB::table('w3app_files')
            ->whereIn('type', ['A', 'T', 'M', 'S'])
            ->get(['id', 'file']);

        foreach ($leftovers as $row) {
            DB::table('w3app_files')->where('id', $row->id)->update([
                'type' => $this->purposeFromPath((string) $row->file),
            ]);
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('w3app_files') || ! Schema::hasColumn('w3app_files', 'type')) {
            return;
        }

        DB::table('w3app_files')
            ->where('type', 'screenshot')
            ->whereNull('detail')
            ->update(['detail' => 'screenshot']);

        DB::statement("ALTER TABLE `w3app_files` MODIFY `type` ENUM('A','T','M','S') NOT NULL COMMENT 'W3App asset type: A=Admin Theme, T=Theme, M=Module, S=Solution'");
    }

    private function purposeFromPath(string $path): string
    {
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        if (in_array($ext, ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx'], true)) {
            return 'documentation';
        }
        if (in_array($ext, ['mp4', 'webm', 'mov'], true)) {
            return 'video';
        }
        if (in_array($ext, ['zip', 'rar', '7z'], true)) {
            return 'archive';
        }

        return 'other';
    }
};
