<?php

namespace App\Concerns;

use App\Models\ActivityLog;
use App\Services\Versioning\Versioner;

/**
 * Adds the model's changes made in the admin to Admin > History, with a before and after snapshot. Models can list noisy fields in
 * $activityIgnore. save() and delete() run in a transaction, so a change and its history entry are written together or not at all.
 * Saves that span several tables (package gallery, quiz options ...) are captured as one entry by Versioner::change().
 */
trait LogsActivity
{
    public static function bootLogsActivity(): void
    {
        static::created(fn ($m) => $m->logActivity('created'));
        static::updated(fn ($m) => $m->logActivity('updated'));
        static::deleted(fn ($m) => $m->logActivity(method_exists($m, 'isForceDeleting') && ! $m->isForceDeleting() ? 'trashed' : 'deleted'));
        static::registerModelEvent('restored', fn ($m) => $m->logActivity('restored'));
    }

    public function save(array $options = [])
    {
        return $this->getConnection()->transaction(fn () => parent::save($options));
    }

    public function delete()
    {
        return $this->getConnection()->transaction(fn () => parent::delete());
    }

    public function logActivity(string $action): void
    {
        if (Versioner::captured($this)) {
            return; // part of a bigger change that writes its own entry
        }
        if ($this instanceof \App\Models\Enquiry) {
            // enquiries are never versioned: a line saying what changed, no snapshot
            $changes = ActivityLog::diff($this, $action);
            foreach ($this->activityIgnore ?? [] as $field) {
                unset($changes[$field]);
            }
            ActivityLog::record($action, $this, $action === 'updated' ? $changes : null);

            return;
        }
        app(Versioner::class)->row($this, $action);
    }
}
