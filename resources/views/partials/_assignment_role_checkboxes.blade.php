@php
    $roleOptions = $roleOptions ?? \App\Models\AssignmentOfficer::SURVEY_ROLE_OPTIONS;
    $inputName = $inputName ?? 'activity_roles[]';
    $checkboxClass = $checkboxClass ?? 'role-checkbox';
    $selectedRoles = is_array($selectedRoles ?? null) ? $selectedRoles : [];
    $idPrefix = $idPrefix ?? 'role_opt_';
    $inputType = $inputType ?? 'radio';
@endphp

<div class="d-flex flex-wrap gap-2">
    @foreach($roleOptions as $roleKey => $roleDesc)
        @php
            $meta = \App\Models\AssignmentOfficer::roleBadgeMeta($roleKey);
            $inputId = $idPrefix . \Illuminate\Support\Str::slug($roleKey, '_');
            $isChecked = in_array($roleKey, $selectedRoles, true);
        @endphp
        <label for="{{ $inputId }}"
               class="border rounded-3 px-2.5 py-1.5 d-inline-flex align-items-center gap-1.5 bg-light-subtle"
               style="font-size: 0.78rem; cursor: pointer;"
               title="{{ $roleDesc }}">
            <input type="{{ $inputType }}"
                   id="{{ $inputId }}"
                   name="{{ $inputName }}"
                   value="{{ $roleKey }}"
                   class="form-check-input mt-0 {{ $checkboxClass }}"
                   {{ $isChecked ? 'checked' : '' }}>
            <span class="badge {{ $meta['badge_class'] }} rounded-pill px-2 py-0.5 fw-semibold"
                  style="font-size: 0.68rem; {{ $meta['badge_style'] }}">
                <i class="bi {{ $meta['icon'] }} me-0.5"></i> {{ $meta['short_label'] }}
            </span>
        </label>
    @endforeach
</div>
