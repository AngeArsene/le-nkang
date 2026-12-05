<?php

namespace Tests\Feature\View\Components\Announcements;

use App\View\Components\Announcements\ViewsChart;
use Illuminate\Support\Collection;
use Tests\TestCase;

/**
 * Verify the announcement views chart calculations and rendered markers.
 */
class ViewsChartTest extends TestCase
{
    /**
     * Builds a collection of daily counts keyed by consecutive dates starting on a Monday.
     *
     * @param  list<int>  $values
     * @return Collection<string, int>
     */
    private function counts(array $values): Collection
    {
        return collect($values)->mapWithKeys(
            fn (int $count, int $i) => [now()->setDate(2026, 12, 7)->addDays($i)->toDateString() => $count]
        );
    }

    /**
     * Confirms counts are scaled to the chart, with the highest count at the top.
     */
    public function testPointsAreScaledToTheChartArea(): void
    {
        $chart = new ViewsChart($this->counts([0, 10]));

        $this->assertSame([[2.0, 82.0], [298.0, 14.0]], $chart->points());
    }

    /**
     * Confirms counts of zero all sit on the bottom line without dividing by zero.
     */
    public function testPointsStayOnTheBottomLineWhenAllCountsAreZero(): void
    {
        $chart = new ViewsChart($this->counts([0, 0, 0]));

        $this->assertSame([[2.0, 82.0], [150.0, 82.0], [298.0, 82.0]], $chart->points());
    }

    /**
     * Confirms the path starts at the first point and has one curve per following point.
     */
    public function testPathStartsAtTheFirstPointAndHasOneCurvePerSegment(): void
    {
        $chart = new ViewsChart($this->counts([0, 10]));

        $this->assertSame('M2 82 C150 82 150 14 298 14', $chart->path());

        $sevenDays = new ViewsChart($this->counts([1, 2, 3, 4, 5, 6, 7]));

        $this->assertSame(6, substr_count($sevenDays->path(), 'C'));
    }

    /**
     * Confirms the peak is the point of the day with the most views.
     */
    public function testPeakIsThePointOfTheMostViewedDay(): void
    {
        $chart = new ViewsChart($this->counts([3, 10, 5]));

        $this->assertSame([150.0, 14.0], $chart->peak());
    }

    /**
     * Confirms the first day wins when several days share the highest count.
     */
    public function testPeakIsTheFirstDayWhenSeveralDaysTie(): void
    {
        $chart = new ViewsChart($this->counts([4, 9, 9]));

        $this->assertSame($chart->points()[1], $chart->peak());
    }

    /**
     * Confirms there is no peak when the announcement has no views.
     */
    public function testPeakIsNullWhenThereAreNoViews(): void
    {
        $chart = new ViewsChart($this->counts([0, 0, 0, 0, 0, 0, 0]));

        $this->assertNull($chart->peak());
    }

    /**
     * Confirms the dashed line and the dot are rendered on the peak.
     */
    public function testRenderedChartMarksThePeak(): void
    {
        $this->blade(
            '<x-announcements.views-chart :counts="$counts" />',
            ['counts' => $this->counts([3, 10, 5])]
        )
            ->assertSee('<line x1="150" y1="14" x2="150" y2="96"', false)
            ->assertSee('<circle cx="150" cy="14" r="5"', false);
    }

    /**
     * Confirms no peak marker is rendered when there are no views.
     */
    public function testRenderedChartHasNoPeakMarkerWithoutViews(): void
    {
        $this->blade(
            '<x-announcements.views-chart :counts="$counts" />',
            ['counts' => $this->counts([0, 0, 0, 0, 0, 0, 0])]
        )
            ->assertSee('<path', false)
            ->assertDontSee('<line', false)
            ->assertDontSee('<circle', false);
    }
}
