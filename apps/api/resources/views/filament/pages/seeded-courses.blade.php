<x-filament-panels::page>
    <div wire:poll.30s="refreshData" style="display: grid; gap: 1.5rem;">
        {{-- Hand-written view of SeededCourses: $data holds what SeededCoursesData returns. camis seeds this once. --}}
        @unless ($data['launcher']['available'])
            <x-filament::section heading="Seeding from here is off">
                <p>This server cannot start a background process (PHP's exec is off), so run the course's command over SSH instead, as the table lists it.</p>
            </x-filament::section>
        @endunless

        @foreach (['live' => 'Running now', 'latest' => 'Latest seed'] as $key => $heading)
            @if ($data[$key] !== null)
                @php($run = $data[$key])
                <x-filament::section :heading="$heading">
                    <p><strong>{{ $run['title'] }}</strong> for {{ $run['teacher'] }}: {{ $run['status'] }}@if ($run['message']) ({{ $run['message'] }})@endif</p>
                    @if ($run['log'])
                        <pre style="white-space: pre-wrap; max-height: 16rem; overflow: auto;" tabindex="0">{{ $run['log'] }}</pre>
                    @endif
                    @if ($run['shell'])
                        <p>The same seed over SSH: <code>{{ $run['shell'] }}</code></p>
                    @endif
                </x-filament::section>
            @endif
        @endforeach

        @if ($data['quota'] !== null)
            <p>{{ $data['teacher'] }} holds {{ $data['quota']['used'] }} of {{ $data['quota']['cap'] }} files (raise the cap under Site settings).</p>
        @endif

        <x-filament::section heading="Courses">
            <table style="width: 100%;">
                <thead>
                    <tr><th scope="col" style="text-align: start;">Course</th><th scope="col" style="text-align: start;">Key</th><th scope="col" style="text-align: start;">Seeded for</th><th scope="col" style="text-align: start;">Items</th><th scope="col" style="text-align: start;">Last seed</th></tr>
                </thead>
                <tbody>
                    @foreach ($data['courses'] as $course)
                        <tr>
                            <td>{{ $course['title'] }}</td>
                            <td><code>{{ $course['key'] }}</code></td>
                            <td>{{ $course['course']['owner'] ?? 'not seeded' }}@if ($course['course'] !== null && $course['course']['public']) (public)@endif</td>
                            <td>{{ $course['course']['items'] ?? '' }}</td>
                            <td>{{ $course['last_run']['status'] ?? '' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </x-filament::section>
    </div>
</x-filament-panels::page>
