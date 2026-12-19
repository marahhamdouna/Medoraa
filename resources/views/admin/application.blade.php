<div class="dw-credentials">
    <dl class="dw-credential-meta">
        <div><dt>{{ __('admin.email') }}</dt><dd><bdi>{{ $application->doctor->user->email }}</bdi></dd></div>
        <div><dt>{{ __('admin.speciality') }}</dt><dd><bdi>{{ $speciality }}</bdi></dd></div>
    </dl>
    <section>
        <h3>{{ __('admin.qualification') }}</h3>
        <p dir="auto">{{ $application->qualification }}</p>
    </section>
    @if ($application->legacy)
        <p class="dw-empty">{{ __('admin.legacy_note') }}</p>
    @else
        <section>
            <h3>{{ __('admin.submitted_documents') }}</h3>
            <ul class="dw-documents">
                @foreach ($application->documents ?? [] as $index => $file)
                    <li><a href="{{ route('credentials.download', [$application, $index]) }}" download>
                        <x-heroicon-o-document-text aria-hidden="true"/>
                        <span>{{ $index === 0 ? __('admin.license') : __('admin.certificate').' '.$index }}</span>
                        <bdi>{{ strtoupper($file['extension']) }}</bdi>
                        <x-heroicon-o-arrow-down-tray aria-hidden="true"/>
                    </a></li>
                @endforeach
            </ul>
        </section>
    @endif
    @if ($application->reviewed_at)
        <p class="dw-review-meta">{{ __('admin.'.$application->status) }} · <bdi>{{ $application->reviewer?->name }}</bdi> · <bdi>{{ $application->reviewed_at->format('d/m/Y H:i') }}</bdi></p>
    @endif
    @if ($application->reason)
        <section>
            <h3>{{ __('admin.reason') }}</h3>
            <p dir="auto">{{ $application->reason }}</p>
        </section>
    @endif
</div>
