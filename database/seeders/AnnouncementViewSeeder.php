<?php

namespace Database\Seeders;

use App\Models\Announcement;
use App\Models\AnnouncementView;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Seed announcement view records and synchronize total view counts.
 */
class AnnouncementViewSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $users = User::all();  // avoid one query per announcement

        Announcement::each(function (Announcement $announcement) use ($users): void {
            $count = random_int(0, 1000);

            if ($count === 0) {
                return;
            }

            $factory = AnnouncementView::factory()
                ->count($count)
                ->for($announcement);

            // Only attach a user if there is at least one — null on empty
            if ($users->isNotEmpty()) {
                $factory = $factory->for($users->random());
            }

            $views = $factory->create();

            // Use forceFill because Announcement has no $fillable
            $announcement->forceFill(['views_count' => $views->count()])->save();
        });
    }
}
