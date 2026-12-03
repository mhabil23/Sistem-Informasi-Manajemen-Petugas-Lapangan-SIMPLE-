@php
    $prefix = $prefix ?? 'officer';
    $initUnit = strtoupper((string) ($unit ?? ''));
    $showBox = in_array($initUnit, ['OK', 'OP'], true);
    $showDaily = ($initUnit === 'OP');
    $translokVal = isset($transportCost) && $transportCost !== null ? number_format((int) $transportCost, 0, ',', '.') : '170.000';
    $harianVal = isset($dailyAllowance) && $dailyAllowance !== null ? number_format((int) $dailyAllowance, 0, ',', '.') : '150.000';
    $sizeCls = !empty($compact) ? ' input-group-sm' : '';
@endphp

<div id="{{ $prefix }}_perjadin_costs_box" class="mb-3 p-2.5 rounded-3 bg-light border border-success-subtle {{ $showBox ? '' : 'd-none' }}" data-perjadin-cost-box="{{ $prefix }}">
    <div class="row g-3">
        <div id="{{ $prefix }}_translok_col" class="{{ $showDaily ? 'col-6' : 'col-12' }}">
            <label class="form-label small fw-semibold text-secondary mb-1" for="{{ $prefix }}_transport_cost">
                BIAYA TRANSLOK
            </label>
            <div class="input-group{{ $sizeCls }}">
                <span class="input-group-text bg-white fw-semibold text-success">Rp.</span>
                <input type="text"
                       inputmode="numeric"
                       name="transport_cost"
                       id="{{ $prefix }}_transport_cost"
                       class="form-control fw-semibold text-dark perjadin-rupiah-input"
                       data-default-amount="{{ \App\Models\Schedule::DEFAULT_TRANSPORT_COST }}"
                       value="{{ $translokVal }}"
                       placeholder="170.000"
                       {{ $showBox ? '' : 'disabled' }}>
            </div>
        </div>
        <div id="{{ $prefix }}_daily_col" class="col-6 {{ $showDaily ? '' : 'd-none' }}">
            <label class="form-label small fw-semibold text-secondary mb-1" for="{{ $prefix }}_daily_allowance">
                UANG HARIAN
            </label>
            <div class="input-group{{ $sizeCls }}">
                <span class="input-group-text bg-white fw-semibold text-primary">Rp.</span>
                <input type="text"
                       inputmode="numeric"
                       name="daily_allowance"
                       id="{{ $prefix }}_daily_allowance"
                       class="form-control fw-semibold text-dark perjadin-rupiah-input"
                       data-default-amount="{{ \App\Models\Schedule::DEFAULT_DAILY_ALLOWANCE }}"
                       value="{{ $harianVal }}"
                       placeholder="150.000"
                       {{ $showDaily ? '' : 'disabled' }}>
            </div>
        </div>
    </div>
    <div class="form-text small text-muted mt-1.5 mb-0" style="font-size: 0.7rem;">
        Default: OK (Biaya Translok Rp. 170.000) &bull; OP (Biaya Translok Rp. 170.000 &amp; Uang Harian Rp. 150.000). Anda tetap dapat mengedit nominal ini.
    </div>
</div>
