<x-filament-panels::page>
    {{-- Hand-written view of Analytics: $data holds what AnalyticsData returns. camis seeds this once. --}}
    <nav aria-label="Range" style="display: flex; gap: 1rem;">
        @foreach ($data['ranges'] as $range)
            <a href="?days={{ $range }}" @if ($range === $data['days']) aria-current="page" style="font-weight: 700;" @endif>Last {{ $range }} days</a>
        @endforeach
    </nav>

    <x-filament::section heading="Totals">
        <dl style="display: grid; grid-template-columns: repeat(auto-fit, minmax(9rem, 1fr)); gap: 1rem;">
            @foreach (['views' => 'Page views', 'visits' => 'Visits', 'signups' => 'Sign-ups', 'practice_checks' => 'Practice runs', 'branches' => 'Branches'] as $key => $label)
                <div><dt>{{ $label }}</dt><dd style="font-size: 1.5rem; font-weight: 600;">{{ number_format($data['totals'][$key]) }}</dd></div>
            @endforeach
        </dl>
    </x-filament::section>

    @php
        $tables = [
            'Day by day' => ['rows' => $data['daily'], 'columns' => ['day' => 'Day', 'views' => 'Views', 'visits' => 'Visits', 'signups' => 'Sign-ups']],
            'Courses' => ['rows' => $data['courses'], 'columns' => ['title' => 'Course', 'author' => 'Teacher', 'views' => 'Views', 'practice_checks' => 'Practice runs', 'branches' => 'Branches']],
            'Pages' => ['rows' => $data['pages'], 'columns' => ['key' => 'Page', 'count' => 'Views']],
            'Referrers' => ['rows' => $data['referrers'], 'columns' => ['key' => 'Site', 'count' => 'Visits']],
            'Campaigns' => ['rows' => $data['sources'], 'columns' => ['key' => 'utm_source', 'count' => 'Visits']],
            "Who's visiting" => ['rows' => $data['visitors'], 'columns' => ['key' => 'Answer', 'count' => 'Count']],
            'Sign-ups by role' => ['rows' => $data['signups_by_role'], 'columns' => ['key' => 'Role', 'count' => 'Sign-ups']],
        ];
    @endphp
    @foreach ($tables as $heading => $table)
        <x-filament::section :heading="$heading" collapsible>
            @if ($table['rows'] === [])
                <p>Nothing counted in this range.</p>
            @else
                <table style="width: 100%; text-align: start;">
                    <thead><tr>@foreach ($table['columns'] as $label)<th scope="col" style="text-align: start;">{{ $label }}</th>@endforeach</tr></thead>
                    <tbody>
                        @foreach ($table['rows'] as $row)
                            <tr>@foreach (array_keys($table['columns']) as $key)<td>{{ $row[$key] ?? '' }}</td>@endforeach</tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </x-filament::section>
    @endforeach
</x-filament-panels::page>
