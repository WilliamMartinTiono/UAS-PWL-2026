<?php

namespace App\Http\Controllers;

use App\Models\EventLog;
use App\Support\DateRange;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EventLogController extends Controller
{
    public function index(Request $request): View
    {
        return view('logs.index', ['logs' => $this->filtered($request)->latest('id')->paginate(30)->withQueryString()]);
    }

    public function destroy(EventLog $log): RedirectResponse
    {
        $log->delete();

        return back()->with('success', __('Log dihapus.'));
    }

    /**
     * Delete every log that matches the current filter, and leave one entry saying who did it.
     */
    public function clear(Request $request): RedirectResponse
    {
        $count = $this->filtered($request)->delete();
        EventLog::record('warning', 'delete', "{$count} log dihapus");

        return redirect()->route('logs.index')->with('success', __(':count log dihapus.', ['count' => $count]));
    }

    /**
     * @return Builder<EventLog>
     */
    private function filtered(Request $request): Builder
    {
        $search = $request->string('q')->toString();
        $level = $request->string('level')->toString();

        return DateRange::fromRequest($request)->apply(EventLog::query())
            ->when(in_array($level, EventLog::LEVELS, true), fn ($q) => $q->where('level', $level))
            ->when($search, fn ($q) => $q->where(fn ($q) => $q
                ->where('user_name', 'like', "%{$search}%")
                ->orWhere('description', 'like', "%{$search}%")
                ->orWhere('device', 'like', "%{$search}%")));
    }
}
