@php
    $prefix = $prefix ?? 'picker';
    $inputName = $inputName ?? 'officer_ids[]';
    $inputIdPrefix = $inputIdPrefix ?? 'officer_';
    $checkboxClass = $checkboxClass ?? 'officer-checkbox';
    $title = $title ?? 'PILIH PETUGAS (OPSIONAL)';
    $required = $required ?? false;
    $simpleMode = $simpleMode ?? false;
    $maxHeight = $maxHeight ?? '230px';
    $emptyText = $emptyText ?? 'Belum ada petugas aktif terdaftar.';
    $hintText = $hintText ?? ($simpleMode
        ? '* Centang nama petugas yang ingin ditugaskan pada kegiatan ini.'
        : '* Gunakan filter <strong>PML</strong>, <strong>PCL / PPL</strong>, atau pencarian nama untuk memilih semua, per peran, maupun mencentang sebagian petugas saja.');
    $onSelectionChange = $onSelectionChange ?? '';
    $onGroupSelect = $onGroupSelect ?? '';

    $totalAllOfficers = $officers->count();
    $pmlOfficersCount = $officers->filter(fn($o) => strtoupper($o->field_role ?? '') === 'PML')->count();
    $pclOfficersCount = $officers->filter(fn($o) => in_array(strtoupper($o->field_role ?? ''), ['PCL', 'PPL'], true))->count();
    $organikOfficersCount = $officers->filter(fn($o) => \App\Models\AssignmentOfficer::resolveMemberType(null, null, [], $o->role, $o->position, $o->nik) === \App\Models\AssignmentOfficer::TYPE_ORGANIK)->count();
    $mitraOfficersCount = $totalAllOfficers - $organikOfficersCount;
@endphp

<div class="p-3 bg-light rounded-4 border h-100 d-flex flex-column justify-content-between" data-officer-picker-root="{{ $prefix }}">
    <div>
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
            <div class="d-flex flex-wrap align-items-center gap-1.5">
                <label class="form-label small fw-bold text-dark mb-0">
                    <i class="bi bi-people-fill text-primary me-1"></i> {{ $title }}
                    @if($required)
                        <span class="text-danger">*</span>
                    @endif
                </label>
                <span id="{{ $prefix }}_selected_count" class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill" style="font-size: 0.7rem;">
                    0 Dipilih
                </span>
                <button type="button" id="{{ $prefix }}_reset_btn" class="btn btn-link btn-sm text-danger text-decoration-none p-0 d-none" style="font-size: 0.72rem;" onclick="officerPickerClearAll('{{ $prefix }}')">
                    Reset Pilihan
                </button>
            </div>
            @unless($simpleMode)
                <div class="d-flex flex-wrap align-items-center gap-1.5">
                    <input type="text"
                           id="{{ $prefix }}_search_input"
                           class="form-control form-control-sm py-1 px-2.5 rounded-pill"
                           placeholder="Cari nama, HP, wilayah..."
                           style="width: 175px; font-size: 0.75rem;"
                           onkeyup="officerPickerApplyFilters('{{ $prefix }}')">
                    <button type="button" class="btn btn-outline-primary btn-sm py-0.5 px-2.5 rounded-pill fw-semibold" style="font-size: 0.72rem;" onclick="officerPickerToggleVisible('{{ $prefix }}', true)" title="Pilih semua petugas yang sedang tampil">Semua</button>
                    <button type="button" class="btn btn-outline-info text-info-emphasis btn-sm py-0.5 px-2.5 rounded-pill fw-semibold" style="font-size: 0.72rem;" onclick="officerPickerSelectGroup('{{ $prefix }}', 'pml')" title="Pilih cepat seluruh petugas PML">+ PML</button>
                    <button type="button" class="btn btn-outline-success btn-sm py-0.5 px-2.5 rounded-pill fw-semibold" style="font-size: 0.72rem;" onclick="officerPickerSelectGroup('{{ $prefix }}', 'pcl')" title="Pilih cepat seluruh petugas PCL / PPL">+ PCL</button>
                    <button type="button" class="btn btn-outline-secondary btn-sm py-0.5 px-2.5 rounded-pill" style="font-size: 0.72rem;" onclick="officerPickerToggleVisible('{{ $prefix }}', false)" title="Batalkan pilihan pada daftar yang sedang tampil">Batal</button>
                </div>
            @endunless
        </div>

        @if($simpleMode)
            <div class="d-flex align-items-center gap-1.5 mb-2">
                <div class="input-group input-group-sm flex-grow-1">
                    <span class="input-group-text bg-white border-end-0 text-muted px-2.5 rounded-start-pill">
                        <i class="bi bi-search" style="font-size: 0.72rem;"></i>
                    </span>
                    <input type="text"
                           id="{{ $prefix }}_search_input"
                           class="form-control form-control-sm border-start-0 ps-1 rounded-end-pill"
                           placeholder="Cari nama petugas..."
                           style="font-size: 0.75rem;"
                           onkeyup="officerPickerApplyFilters('{{ $prefix }}')">
                </div>
                <button type="button" class="btn btn-outline-primary btn-sm py-1 px-2.5 rounded-pill fw-semibold flex-shrink-0" style="font-size: 0.72rem;" onclick="officerPickerToggleVisible('{{ $prefix }}', true)" title="Pilih semua petugas yang sedang tampil">Semua</button>
                <button type="button" class="btn btn-outline-secondary btn-sm py-1 px-2.5 rounded-pill flex-shrink-0" style="font-size: 0.72rem;" onclick="officerPickerToggleVisible('{{ $prefix }}', false)" title="Batalkan pilihan pada daftar yang sedang tampil">Batal</button>
            </div>
        @endif

        @unless($simpleMode)
            <!-- Tab / Filter Kategori Role Petugas -->
            <div class="d-flex flex-wrap align-items-center gap-1.5 mb-2.5 pb-2 border-bottom">
                <span class="text-muted fw-semibold me-1" style="font-size: 0.71rem;">Filter:</span>
                <button type="button" class="btn btn-xs btn-primary rounded-pill px-2.5 py-0.5 {{ $prefix }}-filter-btn active" data-officer-filter="all" style="font-size: 0.71rem;" onclick="officerPickerSetFilter('{{ $prefix }}', 'all', this)">
                    Semua ({{ $totalAllOfficers }})
                </button>
                <button type="button" class="btn btn-xs btn-outline-secondary bg-white text-dark rounded-pill px-2.5 py-0.5 {{ $prefix }}-filter-btn" data-officer-filter="pml" style="font-size: 0.71rem;" onclick="officerPickerSetFilter('{{ $prefix }}', 'pml', this)">
                    PML ({{ $pmlOfficersCount }})
                </button>
                <button type="button" class="btn btn-xs btn-outline-secondary bg-white text-dark rounded-pill px-2.5 py-0.5 {{ $prefix }}-filter-btn" data-officer-filter="pcl" style="font-size: 0.71rem;" onclick="officerPickerSetFilter('{{ $prefix }}', 'pcl', this)">
                    PCL / PPL ({{ $pclOfficersCount }})
                </button>
                <button type="button" class="btn btn-xs btn-outline-secondary bg-white text-dark rounded-pill px-2.5 py-0.5 {{ $prefix }}-filter-btn" data-officer-filter="organik" style="font-size: 0.71rem;" onclick="officerPickerSetFilter('{{ $prefix }}', 'organik', this)">
                    Organik ({{ $organikOfficersCount }})
                </button>
                <button type="button" class="btn btn-xs btn-outline-secondary bg-white text-dark rounded-pill px-2.5 py-0.5 {{ $prefix }}-filter-btn" data-officer-filter="mitra" style="font-size: 0.71rem;" onclick="officerPickerSetFilter('{{ $prefix }}', 'mitra', this)">
                    Mitra ({{ $mitraOfficersCount }})
                </button>
            </div>
        @endunless

        <div class="row {{ $simpleMode ? 'g-1.5 pe-1' : 'g-2' }}" id="{{ $prefix }}_container" style="max-height: {{ $maxHeight }}; overflow-y: auto;">
            @forelse($officers as $officer)
                @php
                    $offFieldRole = strtoupper($officer->field_role ?? ($officer->role === 'pegawai' ? 'PML' : 'PCL'));
                    $offMemberType = \App\Models\AssignmentOfficer::resolveMemberType(null, null, [], $officer->role, $officer->position, $officer->nik);
                    $offIsPml = $offFieldRole === 'PML';
                    $offRoleGroup = $offIsPml ? 'pml' : 'pcl';
                    $offRoleBadgeClass = $offIsPml
                        ? 'bg-info-subtle text-info-emphasis border-info-subtle'
                        : 'bg-success-subtle text-success border-success-subtle';
                    $offTypeBadgeClass = $offMemberType === \App\Models\AssignmentOfficer::TYPE_ORGANIK
                        ? 'bg-primary-subtle text-primary border-primary-subtle'
                        : 'bg-warning-subtle text-warning-emphasis border-warning-subtle';
                @endphp
                <div class="{{ $simpleMode ? 'col-12' : 'col-md-6' }} {{ $prefix }}-check-item"
                     data-name="{{ strtolower($officer->name) }} {{ strtolower($officer->phone ?? '') }} {{ strtolower($officer->username ?? '') }} {{ strtolower($officer->district ?? '') }} {{ strtolower($offFieldRole) }} {{ strtolower($offMemberType) }}"
                     data-role-group="{{ $offRoleGroup }}"
                     data-field-role="{{ strtolower($offFieldRole) }}"
                     data-member-type="{{ strtolower($offMemberType) }}">
                    <label class="d-flex {{ $simpleMode ? 'align-items-center py-1.5 px-2.5' : 'align-items-start p-2' }} gap-2 rounded-3 border bg-white h-100 cursor-pointer {{ $prefix }}-card-label" for="{{ $inputIdPrefix }}{{ $officer->id }}" style="transition: all 0.15s ease;">
                        <input class="form-check-input {{ $checkboxClass }} {{ $prefix }}-checkbox {{ $simpleMode ? 'mt-0' : 'mt-0.5' }} flex-shrink-0"
                               type="checkbox"
                               name="{{ $inputName }}"
                               value="{{ $officer->id }}"
                               id="{{ $inputIdPrefix }}{{ $officer->id }}"
                               data-member-type="{{ $offMemberType }}"
                               data-field-role="{{ $offFieldRole }}"
                               onchange="officerPickerSyncCount('{{ $prefix }}')">
                        <div class="overflow-hidden flex-grow-1">
                            <div class="small fw-semibold text-dark text-truncate" title="{{ $officer->name }}">
                                {{ $officer->name }}
                            </div>
                            @unless($simpleMode)
                                <div class="d-flex flex-wrap align-items-center gap-1 mt-0.5">
                                    <span class="badge border rounded-pill px-1.5 py-0 {{ $offRoleBadgeClass }}" style="font-size: 0.62rem;">{{ $offFieldRole }}</span>
                                    <span class="badge border rounded-pill px-1.5 py-0 {{ $offTypeBadgeClass }}" style="font-size: 0.62rem;">{{ $offMemberType }}</span>
                                    <span class="text-muted text-truncate" style="font-size: 0.68rem;">{{ $officer->phone ?? $officer->username }}</span>
                                </div>
                            @endunless
                        </div>
                    </label>
                </div>
            @empty
                <div class="col-12 text-muted small">{{ $emptyText }}</div>
            @endforelse
            <div id="{{ $prefix }}_empty_filter_notice" class="col-12 text-center py-3 text-muted small d-none">
                Tidak ada petugas yang cocok dengan filter / pencarian saat ini.
            </div>
        </div>
    </div>

    <small class="text-muted d-block mt-2 pt-2 border-top" style="font-size: 0.71rem;">
        {!! $hintText !!}
    </small>
</div>

@once
<script>
    window.__officerPickerState = window.__officerPickerState || {};

    function officerPickerRegisterCallbacks(prefix, callbacks) {
        window.__officerPickerState[prefix] = Object.assign(
            window.__officerPickerState[prefix] || { filter: 'all' },
            callbacks || {}
        );
    }

    function officerPickerSetFilter(prefix, filterKey, btnEl) {
        const st = window.__officerPickerState[prefix] || { filter: 'all' };
        st.filter = filterKey || 'all';
        window.__officerPickerState[prefix] = st;

        document.querySelectorAll('.' + prefix + '-filter-btn').forEach(btn => {
            btn.classList.remove('btn-primary', 'active');
            btn.classList.add('btn-outline-secondary', 'bg-white', 'text-dark');
        });
        if (btnEl) {
            btnEl.classList.remove('btn-outline-secondary', 'bg-white', 'text-dark');
            btnEl.classList.add('btn-primary', 'active');
        }
        officerPickerApplyFilters(prefix);
    }

    function officerPickerMatchesFilter(item, filterKey) {
        const roleGroup = item.getAttribute('data-role-group') || '';
        const fieldRole = item.getAttribute('data-field-role') || '';
        const memberType = item.getAttribute('data-member-type') || '';

        if (filterKey === 'pml') return roleGroup === 'pml' || fieldRole === 'pml';
        if (filterKey === 'pcl') return roleGroup === 'pcl' || fieldRole === 'pcl' || fieldRole === 'ppl';
        if (filterKey === 'organik') return memberType === 'organik';
        if (filterKey === 'mitra') return memberType === 'mitra';
        return true;
    }

    function officerPickerApplyFilters(prefix) {
        const st = window.__officerPickerState[prefix] || { filter: 'all' };
        const activeFilter = st.filter || 'all';
        const searchInput = document.getElementById(prefix + '_search_input');
        const q = (searchInput ? searchInput.value : '').toLowerCase().trim();
        let visibleCount = 0;

        document.querySelectorAll('.' + prefix + '-check-item').forEach(item => {
            const nameText = item.getAttribute('data-name') || '';
            const matchesFilter = officerPickerMatchesFilter(item, activeFilter);
            const matchesSearch = !q || nameText.includes(q);

            if (matchesFilter && matchesSearch) {
                item.style.display = '';
                visibleCount++;
            } else {
                item.style.display = 'none';
            }
        });

        const emptyNotice = document.getElementById(prefix + '_empty_filter_notice');
        if (emptyNotice) {
            emptyNotice.classList.toggle('d-none', visibleCount > 0);
        }
    }

    function officerPickerToggleVisible(prefix, selectAll) {
        document.querySelectorAll('.' + prefix + '-checkbox').forEach(cb => {
            const parent = cb.closest('.' + prefix + '-check-item');
            if (!parent || parent.style.display !== 'none') {
                cb.checked = selectAll;
            }
        });
        officerPickerSyncCount(prefix);
    }

    function officerPickerSelectGroup(prefix, groupKey) {
        document.querySelectorAll('.' + prefix + '-check-item').forEach(item => {
            const cb = item.querySelector('.' + prefix + '-checkbox');
            if (cb && officerPickerMatchesFilter(item, groupKey)) {
                cb.checked = true;
            }
        });
        officerPickerSyncCount(prefix);

        const st = window.__officerPickerState[prefix];
        if (st && typeof st.onGroupSelect === 'function') {
            st.onGroupSelect(groupKey);
        }
    }

    function officerPickerClearAll(prefix) {
        document.querySelectorAll('.' + prefix + '-checkbox').forEach(cb => {
            cb.checked = false;
        });
        officerPickerSyncCount(prefix);
    }

    function officerPickerSyncCount(prefix) {
        const selected = [];
        document.querySelectorAll('.' + prefix + '-checkbox').forEach(cb => {
            const card = cb.closest('.' + prefix + '-card-label');
            if (cb.checked) {
                selected.push({
                    id: cb.value,
                    memberType: cb.getAttribute('data-member-type') || '',
                    fieldRole: cb.getAttribute('data-field-role') || ''
                });
                if (card) {
                    card.classList.add('border-primary', 'bg-primary-subtle', 'bg-opacity-10');
                    card.classList.remove('bg-white');
                }
            } else if (card) {
                card.classList.remove('border-primary', 'bg-primary-subtle', 'bg-opacity-10');
                card.classList.add('bg-white');
            }
        });

        const badge = document.getElementById(prefix + '_selected_count');
        if (badge) {
            badge.textContent = `${selected.length} Dipilih`;
        }
        const resetBtn = document.getElementById(prefix + '_reset_btn');
        if (resetBtn) {
            resetBtn.classList.toggle('d-none', selected.length === 0);
        }

        const st = window.__officerPickerState[prefix];
        if (st && typeof st.onSelectionChange === 'function') {
            st.onSelectionChange(selected);
        }
    }
</script>
@endonce

@if(!empty($onSelectionChange) || !empty($onGroupSelect))
<script>
    document.addEventListener('DOMContentLoaded', function() {
        officerPickerRegisterCallbacks('{{ $prefix }}', {
            @if(!empty($onSelectionChange))
            onSelectionChange: {{ $onSelectionChange }},
            @endif
            @if(!empty($onGroupSelect))
            onGroupSelect: {{ $onGroupSelect }},
            @endif
        });
    });
</script>
@endif
