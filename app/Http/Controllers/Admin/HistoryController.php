<?php

namespace App\Http\Controllers\Admin;

use App\Models\ActivityLog;
use App\Services\Versioning\Restorer;
use Illuminate\Http\Request;

/** Admin > History: who changed what and when. Everyone signed in may read; only Administrators restore. Entries cannot be edited. */
class HistoryController extends AdminController
{
    public function index(Request $request, Restorer $restorer)
    {
        $f = $request->validate([
            'user' => ['nullable', 'string', 'max:190'], 'action' => ['nullable', 'string', 'max:30'], 'area' => ['nullable', 'string', 'max:60'],
            'from' => ['nullable', 'date'], 'to' => ['nullable', 'date'], 'q' => ['nullable', 'string', 'max:100'],
        ]);

        $logs = ActivityLog::query()
            ->when($f['user'] ?? null, fn ($q, $v) => $q->where('user_email', $v))
            ->when($f['action'] ?? null, fn ($q, $v) => $q->where('action', $v))
            ->when($f['area'] ?? null, fn ($q, $v) => $q->where('subject_type', $v))
            ->when($f['from'] ?? null, fn ($q, $v) => $q->where('created_at', '>=', $v.' 00:00:00'))
            ->when($f['to'] ?? null, fn ($q, $v) => $q->where('created_at', '<=', $v.' 23:59:59'))
            ->when($f['q'] ?? null, fn ($q, $v) => $q->where(fn ($w) => $w->where('summary', 'like', "%{$v}%")->orWhere('subject_label', 'like', "%{$v}%")))
            ->latest('created_at')->latest('id')
            ->paginate(40)->withQueryString();

        return view('admin.history', [
            'restorer' => $restorer,
            'roles' => \App\Models\AdminUser::pluck('role', 'id')->map(fn ($role) => $role === 'editor' ? 'Editor' : 'Admin'),
            'logs' => $logs,
            'users' => ActivityLog::query()->whereNotNull('user_email')->distinct()->orderBy('user_email')->pluck('user_name', 'user_email'),
            'areas' => ActivityLog::query()->whereNotNull('subject_type')->distinct()->orderBy('subject_type')->pluck('subject_type'),
        ]);
    }

    /** One entry: that version side by side with how the item is now. */
    public function show(Request $request, ActivityLog $log, Restorer $restorer)
    {
        abort_unless($log->before || $log->after, 404);
        $asked = $request->query('side');
        $side = in_array($asked, ['before', 'after'], true) && $log->{$asked} ? $asked : $restorer->defaultSide($log);
        $restorable = $restorer->supports($log);

        return view('admin.history.show', [
            'log' => $log, 'side' => $side, 'restorable' => $restorable,
            'plan' => $restorable ? $restorer->plan($log, $side) : null,
            'canRestore' => $restorable && $request->user('admin')->isAdministrator(),
        ]);
    }

    /** Confirmation step: exactly what will change, the warnings, and a new slug when the old one is taken. */
    public function preview(Request $request, ActivityLog $log, Restorer $restorer)
    {
        [$side, $fields, $newSlug] = $this->choice($request, $log, $restorer);

        return view('admin.history.confirm', ['log' => $log, 'side' => $side, 'newSlug' => $newSlug, 'plan' => $restorer->plan($log, $side, $fields, $newSlug)]);
    }

    public function restore(Request $request, ActivityLog $log, Restorer $restorer)
    {
        [$side, $fields, $newSlug] = $this->choice($request, $log, $restorer);
        $back = redirect()->route('admin.history.show', [$log, 'side' => $side]);
        if (! $request->boolean('confirm')) {
            return $back->withErrors(['confirm' => 'Tick the box to confirm the restore.']);
        }
        $warnings = $restorer->plan($log, $side, $fields, $newSlug)['warnings'];
        try {
            $restorer->restore($log, $side, $fields, $newSlug, $request);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return $back->withErrors($e->errors());
        }

        return redirect()->route('admin.history.index')->with('status', trim('Restored. A new History entry was added, so this can be undone. '.implode(' ', $warnings)));
    }

    private function choice(Request $request, ActivityLog $log, Restorer $restorer): array
    {
        abort_unless($restorer->supports($log), 404);
        $d = $request->validate([
            'side' => ['required', 'in:before,after'], 'fields' => ['nullable', 'array'], 'fields.*' => ['string', 'max:60'], 'new_slug' => ['nullable', 'string', 'max:150'],
        ]);
        abort_if(! $log->{$d['side']}, 404);

        // the screens send pick=1 with their tick boxes: then "nothing ticked" means nothing; without it every field is restored
        return [$d['side'], $d['fields'] ?? ($request->boolean('pick') ? [] : null), $d['new_slug'] ?? null];
    }
}
