<?php

namespace App\Http\Controllers\Admin;

use App\Models\ActivityLog;
use App\Services\Versioning\Registry;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Laragear\WebAuthn\Http\Requests\AssertedRequest;
use Laragear\WebAuthn\Http\Requests\AssertionRequest;

/** Admin > Trash (Administrators only): restore deleted content, or delete it for good after confirming it is really you. */
class TrashController extends AdminController
{
    private const CONFIRM_SECONDS = 300;

    private const KEEP_DAYS = 60;

    public function index(Request $request)
    {
        $items = collect(Registry::trashable())->flatMap(fn ($class) => $class::onlyTrashed()->get()->map(fn (Model $m) => [
            'type' => Registry::slugFor($class), 'area' => Registry::label($class), 'id' => $m->getKey(), 'name' => ActivityLog::labelFor($m),
            'deleted' => $m->deleted_at, 'days' => max(0, (int) ceil(now()->diffInDays($m->deleted_at->copy()->addDays(self::KEEP_DAYS), false))),
        ]))->sortByDesc('deleted')->values();

        return view('admin.trash', [
            'items' => $items,
            'confirmed' => $this->confirmed($request),
            'hasPasskey' => $request->user('admin')->webAuthnCredentials()->whereEnabled()->exists(),
        ]);
    }

    public function restore(string $type, int $id)
    {
        $item = $this->find($type, $id);
        $this->versioned($item, fn () => $item->restore(), 'restored');

        return back()->with('status', Registry::label($item::class).' "'.ActivityLog::labelFor($item).'" restored.');
    }

    public function destroy(Request $request, string $type, int $id)
    {
        if (! $this->confirmed($request)) {
            $request->validate(['current_password' => ['required', 'current_password:admin']], ['current_password.required' => 'Enter your password (or confirm with a passkey) to delete permanently.']);
        }
        $item = $this->find($type, $id);
        $name = ActivityLog::labelFor($item);
        try {
            $this->versioned($item, fn () => $item->forceDelete());
        } catch (QueryException $e) {
            report($e);

            return back()->withErrors(['delete' => "\"{$name}\" cannot be deleted: other records (possibly in the Trash) still use it. Delete those first."]);
        }

        return back()->with('status', "\"{$name}\" permanently deleted. Its History entry keeps the last version.");
    }

    /** Passkey instead of the password: the challenge for the signed-in person's own passkeys. */
    public function passkeyOptions(AssertionRequest $request)
    {
        return $request->toVerify($request->user('admin'));
    }

    public function passkeyConfirm(AssertedRequest $request)
    {
        $me = $request->user('admin');
        $user = $request->login(guard: 'admin', callbacks: fn ($u) => $u->is($me));
        abort_unless($user && $user->is($me), 422, 'That passkey was not accepted.');
        $request->session()->put('trash_confirmed', [$me->id, now()->timestamp]);

        return response()->noContent();
    }

    private function confirmed(Request $request): bool
    {
        [$user, $at] = $request->session()->get('trash_confirmed', [null, 0]);

        return $user === $request->user('admin')->id && now()->timestamp - $at < self::CONFIRM_SECONDS;
    }

    private function find(string $type, int $id): Model
    {
        $class = Registry::trashableBySlug($type);
        abort_unless($class, 404);

        return $class::onlyTrashed()->findOrFail($id);
    }
}
