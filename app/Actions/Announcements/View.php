<?php

namespace App\Actions\Announcements;

use App\Actions\Action;
use App\Models\Announcement;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Load listing metadata and record when it is viewed.
 */
class View extends Action
{
    /**
     * Initialize the action with its view-count tracker.
     *
     * @param  GetDailyViews  $getDailyViews  Tracker that returns daily view counts.
     * @param  RecordViewsCount  $recordViewsCount  Tracker that records announcement views.
     */
    public function __construct(
        private readonly GetDailyViews $getDailyViews,
        private readonly RecordViewsCount $recordViewsCount,
    ) {
        //
    }

    /**
     * Load favorite and review counts, then record the announcement view.
     *
     * @return Collection<string, int>
     */
    public function handle(Announcement $announcement, ?User $user = null): Collection
    {
        $announcement->loadCount('favorites');
        $announcement->loadCount('reviews');

        $this->recordViewsCount->handle($announcement, $user);

        return $this->getDailyViews->handle($announcement);
    }
}
