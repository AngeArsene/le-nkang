<?php

namespace App\View\Components\Announcements;

use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\View\Component;

/**
 * Render a compact chart from a collection of daily view counts.
 */
class ViewsChart extends Component
{
    /** Chart width in pixels. */
    private const WIDTH = 300;

    /** Horizontal chart padding in pixels. */
    private const PAD = 2;

    /** Vertical chart top position in pixels. */
    private const TOP = 14;

    /** Vertical chart bottom position in pixels. */
    private const BOTTOM = 82;

    /**
     * Create a new component instance.
     *
     * @param  Collection<string, int>  $counts
     */
    public function __construct(
        /**
         * Daily view counts keyed by date.
         *
         * @var Collection<string, int>
         */
        public readonly Collection $counts,
    ) {
        //
    }

    /**
     * Calculate the chart coordinates for each daily count.
     *
     * @return list<array{float, float}>
     */
    public function points(): array
    {
        $max = max($this->counts->max(), 1);
        $steps = max($this->counts->count() - 1, 1);

        return $this->counts->values()->map(fn (int $count, int $i) => [
            round(self::PAD + $i * (self::WIDTH - 2 * self::PAD) / $steps, 1),
            round(self::BOTTOM - ($count / $max) * (self::BOTTOM - self::TOP), 1),
        ])->all();
    }

    /**
     * Build the SVG path that connects the chart points.
     */
    public function path(): string
    {
        $points = $this->points();
        $d = 'M'.implode(' ', $points[0]);

        for ($i = 1; $i < count($points); $i++) {
            [$x0, $y0] = $points[$i - 1];
            [$x1, $y1] = $points[$i];
            $mid = round(($x0 + $x1) / 2, 1);
            $d .= " C{$mid} {$y0} {$mid} {$y1} {$x1} {$y1}";
        }

        return $d;
    }

    /**
     * Get the coordinates of the highest view count.
     *
     * @return array{float, float}|null
     */
    public function peak(): ?array
    {
        $max = $this->counts->max();

        return $max > 0 ? $this->points()[$this->counts->values()->search($max)] : null;
    }

    /**
     * Build abbreviated French weekday labels for the chart.
     *
     * @return Collection<int, string>
     */
    public function labels(): Collection
    {
        return $this->counts->keys()->map(
            fn (string $date) => Str::ucfirst(rtrim(Carbon::parse($date)->locale('fr')->shortDayName, '.'))
        );
    }

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): View|Closure|string
    {
        return view('components.announcements.views-chart');
    }
}
