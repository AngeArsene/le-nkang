<?php

namespace App\Actions\Announcements;

use App\Actions\Action;
use App\Models\Announcement;
use App\Models\User;
use App\ValueObjects\VisitorId;

/**
 * Record one announcement view per visitor.
 */
class RecordViewsCount extends Action
{
    /**
     * Initialize the action with the current visitor identifier.
     */
    public function __construct(
        private readonly VisitorId $visitorId,
    ) {
        //
    }

    /**
     * Persist the visitor view and increment the listing count.
     */
    public function handle(Announcement $announcement, ?User $user = null): void
    {
        $view = $announcement->uniqueViews()->createOrFirst(
            ['visitor_id' => $this->visitorId],
            ['user_id' => $user?->getKey(), 'viewed_on' => today()],
        );

        if ($view->wasRecentlyCreated) {
            $announcement->incrementViewsCount();
        }
    }
}
