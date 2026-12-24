@props(['status'])

@php
    use App\Enums\StatusPembayaran;

    $label = '';
    $classes = '';
    $iconType = 'info';

    if ($status instanceof StatusPembayaran) {
        $label = $status->label();
        $classes = $status->badgeClasses();
        $iconType = $status->value;
    } else {
        $key = (string) $status;
        $enum = StatusPembayaran::tryFrom($key);

        if ($enum) {
            $label = $enum->label();
            $classes = $enum->badgeClasses();
            $iconType = $enum->value;
        } else {
            [$label, $classes, $iconType] = match ($key) {
                'aktif' => [
                    'Aktif',
                    'bg-success-subtle text-success-emphasis border border-success-subtle',
                    'aktif',
                ],
                'nonaktif' => [
                    'Nonaktif',
                    'bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle',
                    'nonaktif',
                ],
                'dipublikasikan' => [
                    'Hasil Rilis',
                    'bg-primary-subtle text-primary-emphasis border border-primary-subtle',
                    'aktif',
                ],
                'belum_dipublikasikan' => [
                    'Belum Rilis',
                    'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
                    'menunggu',
                ],
                default => [
                    ucfirst($key),
                    'bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle',
                    'info',
                ],
            };
        }
    }
@endphp

<span {{ $attributes->merge(['class' => 'badge d-inline-flex align-items-center gap-1 ' . $classes]) }}>
    @switch($iconType)
        @case('lunas')
        @case('aktif')
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="12" cy="12" r="9"/>
                <path d="m9 12 2 2 4-4"/>
            </svg>
            @break
        @case('menunggu')
            <i class="bi bi-clock-history" aria-hidden="true"></i>
            @break
        @case('kedaluwarsa')
            <i class="bi bi-hourglass-bottom" aria-hidden="true"></i>
            @break
        @case('nonaktif')
            <i class="bi bi-slash-circle" aria-hidden="true"></i>
            @break
        @case('gagal')
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="12" cy="12" r="9"/>
                <path d="m15 9-6 6M9 9l6 6"/>
            </svg>
            @break
        @default
            <i class="bi bi-question-circle" aria-hidden="true"></i>
    @endswitch
    <span>{{ $label }}</span>
</span>