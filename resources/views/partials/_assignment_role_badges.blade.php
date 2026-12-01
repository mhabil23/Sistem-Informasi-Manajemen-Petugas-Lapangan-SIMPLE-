@php
    $roles = is_array($roles ?? null) ? $roles : [];
    $fontSize = ($size ?? 'sm') === 'xs' ? '0.64rem' : '0.69rem';
    $paddingClass = ($size ?? 'sm') === 'xs' ? 'px-1.5 py-0.5' : 'px-2 py-0.5';
@endphp

<div class="d-flex flex-wrap gap-1 align-items-center">
    @forelse($roles as $roleKey)
        @php
            $meta = \App\Models\AssignmentOfficer::roleBadgeMeta((string) $roleKey);
        @endphp
        <span class="badge {{ $meta['badge_class'] }} rounded-pill {{ $paddingClass }} d-inline-flex align-items-center gap-1 text-nowrap fw-semibold"
              style="font-size: {{ $fontSize }}; {{ $meta['badge_style'] }}"
              title="{{ $meta['full_label'] }}">
            <i class="bi {{ $meta['icon'] }}"></i>
            {{ $meta['short_label'] }}
        </span>
    @empty
        <span class="badge bg-light text-secondary border rounded-pill {{ $paddingClass }}" style="font-size: {{ $fontSize }};">
            -
        </span>
    @endforelse
</div>
