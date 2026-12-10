<?php

namespace App\Console\Commands;

use App\Models\ActivityLog;
use App\Services\Versioning\Registry;
use App\Services\Versioning\Versioner;
use Illuminate\Console\Command;
use Illuminate\Database\QueryException;
use Illuminate\Support\Str;

class PurgeTrash extends Command
{
    protected $signature = 'trash:purge {--days=60 : Delete items that have been in the Trash this long}';

    protected $description = 'Permanently delete admin content that has been in the Trash for 60 days (enquiries are never touched)';

    public function handle(Versioner $versioner): int
    {
        $days = max(1, (int) $this->option('days'));
        $count = 0;
        foreach (Registry::trashable() as $class) {
            foreach ($class::onlyTrashed()->where('deleted_at', '<=', now()->subDays($days))->get() as $item) {
                $label = ActivityLog::labelFor($item);
                try {
                    $versioner->change($item, fn () => $item->forceDelete(), 'deleted', [
                        'actor_name' => 'System (scheduled purge)',
                        'summary' => 'Permanently deleted '.strtolower(Registry::label($class)).' "'.Str::limit($label, 80).'" after '.$days.' days in the Trash',
                    ]);
                    $count++;
                } catch (QueryException $e) {
                    report($e);
                    $this->warn('Skipped "'.$label.'": other records still use it.');
                }
            }
        }
        $this->info("Purged {$count} item(s).");

        return self::SUCCESS;
    }
}
