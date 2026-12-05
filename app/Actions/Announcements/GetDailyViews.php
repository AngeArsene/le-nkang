<?php

namespace App\Actions\Announcements;

use App\Actions\Action;
use App\Models\Announcement;
use Carbon\CarbonPeriod;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Build the seven-day view-count series for an announcement.
 */
class GetDailyViews extends Action
{
    /** Number of consecutive calendar days included in the chart. */
    private const DAYS = 7;

    /**
     * Create a new action instance.
     */
    public function __construct()
    {
        //
    }

    /**
     * Execute the action.
     *
     * @return Collection<string, int>
     */
    public function handle(Announcement $announcement): Collection
    {
        $from = today()->subDays(self::DAYS - 1);

        $counts = $this->groupedCountsByDay($announcement, $from);

        return $this->fillMissingDays($counts, $from, today());
    }

    /**
     * Rows grouped per day, only for days that actually have rows.
     *
     * @return Collection<string, int>
     */
    private function groupedCountsByDay(Announcement $announcement, Carbon $from): Collection
    {
        return $announcement->uniqueViews()
            ->where('viewed_on', '>=', $from->toDateString())
            ->selectRaw('viewed_on, count(*) as total')
            ->groupBy('viewed_on')
            ->get()
            ->mapWithKeys(fn ($row) => [
                $row->viewed_on->toDateString() => (int) $row->total,
            ]);
    }

    /**
     * Every day in the window, defaulting to 0 where no rows exist.
     *
     * @param  Collection<string, int>  $counts
     * @return Collection<string, int>
     */
    private function fillMissingDays(Collection $counts, Carbon $from, Carbon $to): Collection
    {
        return collect(CarbonPeriod::create($from, $to))
            ->mapWithKeys(fn (Carbon $date) => [
                $date->toDateString() => $counts->get($date->toDateString(), 0),
            ]);
    }
}
