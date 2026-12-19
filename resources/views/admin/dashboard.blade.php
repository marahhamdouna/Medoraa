<x-filament-panels::page>
    <div class="dw-overview">
        <section class="dw-intro" aria-labelledby="dw-admin-welcome">
            <div class="dw-intro-copy">
                <div class="dw-date"><x-heroicon-o-calendar-days/> {{ $today }}</div>
                <h2 id="dw-admin-welcome">{{ __('admin.welcome', ['name' => auth()->user()->name]) }}</h2>
                <div class="dw-intro-actions">
                    <a class="dw-primary" href="{{ $create }}"><x-heroicon-o-plus/>{{ __('admin.new_visit') }}</a>
                    <a class="dw-quiet" href="{{ $newUser }}"><x-heroicon-o-user-plus/>{{ __('admin.new_user') }}</a>
                </div>
            </div>
        </section>

        <dl class="dw-metrics">
            @foreach ($metrics as [$label, $value, $icon])
                <div>
                    <x-dynamic-component :component="'heroicon-o-'.$icon"/>
                    <dt>{{ __('admin.'.$label) }}</dt>
                    <dd>{{ $value }}</dd>
                </div>
            @endforeach
        </dl>

        <div class="dw-columns">
            <section class="dw-approval" aria-labelledby="dw-approval">
                <div class="dw-between">
                    <h2 id="dw-approval">{{ __('admin.applications') }}</h2>
                    <x-heroicon-o-clipboard-document-check/>
                </div>
                <div class="dw-total"><strong>{{ $pending }}</strong> {{ __('admin.awaiting_review') }}</div>
                <a href="{{ $pending ? $pendingUrl : $applications }}">{{ __('admin.'.($pending ? 'view_pending' : 'all_applications')) }} <x-heroicon-o-arrow-right class="dw-arrow"/></a>
            </section>

            <section class="dw-box dw-upcoming" aria-labelledby="dw-upcoming">
                <div class="dw-between">
                    <h2 id="dw-upcoming">{{ __('admin.next') }}</h2>
                    <a href="{{ $appointments }}">{{ __('admin.all') }} <x-heroicon-o-arrow-right class="dw-arrow"/></a>
                </div>
                @forelse ($upcoming as $visit)
                    @php($visitUrl = ! $visit->clinical_record_exists
                        ? \App\Filament\Resources\AppointmentResource::getUrl('edit', ['record' => $visit]) : $appointments)
                    <a class="dw-row" href="{{ $visitUrl }}">
                        <time datetime="{{ $visit->starts_at->toIso8601String() }}">
                            <b dir="ltr">{{ $visit->starts_at->format('H:i') }}</b>
                            <small>{{ $visit->starts_at->translatedFormat('j M') }}</small>
                        </time>
                        <div>
                            <bdi>{{ $visit->patient->user->name }}</bdi>
                            <small>{{ __('admin.with') }} <bdi>{{ $visit->doctor->user->name }}</bdi></small>
                        </div>
                        <x-heroicon-o-chevron-right class="dw-arrow"/>
                    </a>
                @empty
                    <p class="dw-empty">{{ __('admin.empty') }}</p>
                @endforelse
            </section>

            <section class="dw-box dw-status" aria-labelledby="dw-status">
                <h2 id="dw-status">{{ __('admin.activity') }}</h2>
                <div class="dw-total"><strong>{{ $total }}</strong> {{ __('admin.visits') }}</div>
                <div class="dw-track" aria-hidden="true">
                    @foreach (['scheduled', 'completed', 'cancelled'] as $status)
                        <span class="dw-{{ $status }}" style="width: {{ 100 * ($counts[$status] ?? 0) / max(1, $total) }}%"></span>
                    @endforeach
                </div>
                <dl>
                    @foreach (['scheduled', 'completed', 'cancelled'] as $status)
                        <div class="dw-key"><dt><i class="dw-{{ $status }}"></i>{{ __('admin.'.$status) }}</dt><dd>{{ $counts[$status] ?? 0 }}</dd></div>
                    @endforeach
                </dl>
            </section>
        </div>
    </div>
</x-filament-panels::page>
