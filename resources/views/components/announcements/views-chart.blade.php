<svg class="chart" viewBox="0 0 300 96" role="img"
     aria-label="Aperçu de l’évolution des vues sur 7 jours">
    <path d="{{ $path() }}" fill="none" stroke="#141414" stroke-width="2" stroke-linecap="round" />
    @if ($top = $peak())
        <line x1="{{ $top[0] }}" y1="{{ $top[1] }}" x2="{{ $top[0] }}" y2="96"
              stroke="#141414" stroke-dasharray="4 4" />
        <circle cx="{{ $top[0] }}" cy="{{ $top[1] }}" r="5" fill="#141414" />
    @endif
</svg>
<div class="days">
    @foreach ($labels() as $label)
        <span>{{ $label }}</span>
    @endforeach
</div>
