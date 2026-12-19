<span class="dw-brand" dir="ltr">
    <svg viewBox="0 0 44 44" fill="currentColor" aria-hidden="true">
        @foreach ([1, 2, 3, 4] as $petal)
            <path transform="rotate({{ 90 * $petal }} 22 22)" d="M21 17Q21 21 17 21H12A10 10 0 1 1 21 11Z" fill="{{ $petal % 2 ? 'var(--dw-petal)' : 'currentColor' }}"/>
        @endforeach
    </svg>
    <span>Medora</span>
</span>
