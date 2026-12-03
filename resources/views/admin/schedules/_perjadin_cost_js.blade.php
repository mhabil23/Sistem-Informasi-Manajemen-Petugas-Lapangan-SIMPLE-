@once
<script>
    function parseRupiahDigits(val) {
        if (val === null || val === undefined || val === '') return null;
        if (typeof val === 'number' && !isNaN(val)) return Math.max(0, Math.round(val));
        const cleaned = String(val).trim().replace(/,[0-9]{1,2}$/, '').replace(/\D/g, '');
        return cleaned === '' ? null : Math.max(0, parseInt(cleaned, 10));
    }

    function formatIdNumber(num) {
        const parsed = parseRupiahDigits(num);
        if (parsed === null) return '';
        return parsed.toLocaleString('id-ID');
    }

    function syncPerjadinCostFields(prefix, unitValue, customTranslok = undefined, customDaily = undefined) {
        const box = document.getElementById(prefix + '_perjadin_costs_box');
        const translokCol = document.getElementById(prefix + '_translok_col');
        const dailyCol = document.getElementById(prefix + '_daily_col');
        const translokInp = document.getElementById(prefix + '_transport_cost');
        const dailyInp = document.getElementById(prefix + '_daily_allowance');
        if (!box || !translokCol || !dailyCol || !translokInp || !dailyInp) return;

        const unit = String(unitValue || '').trim().toUpperCase();
        const isOk = unit === 'OK';
        const isOp = unit === 'OP';

        if (!isOk && !isOp) {
            box.classList.add('d-none');
            translokInp.disabled = true;
            dailyInp.disabled = true;
            return;
        }

        box.classList.remove('d-none');
        translokInp.disabled = false;

        if (customTranslok !== undefined) {
            const valT = customTranslok !== null ? customTranslok : parseInt(translokInp.dataset.defaultAmount || '170000', 10);
            translokInp.value = formatIdNumber(valT);
        } else if (parseRupiahDigits(translokInp.value) === null) {
            translokInp.value = formatIdNumber(translokInp.dataset.defaultAmount || 170000);
        }

        if (isOp) {
            translokCol.className = 'col-6';
            dailyCol.classList.remove('d-none');
            dailyInp.disabled = false;
            if (customDaily !== undefined) {
                const valD = customDaily !== null ? customDaily : parseInt(dailyInp.dataset.defaultAmount || '150000', 10);
                dailyInp.value = formatIdNumber(valD);
            } else if (parseRupiahDigits(dailyInp.value) === null) {
                dailyInp.value = formatIdNumber(dailyInp.dataset.defaultAmount || 150000);
            }
        } else {
            translokCol.className = 'col-12';
            dailyCol.classList.add('d-none');
            dailyInp.disabled = true;
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.addEventListener('blur', function (e) {
            if (e.target && e.target.classList && e.target.classList.contains('perjadin-rupiah-input')) {
                const digits = parseRupiahDigits(e.target.value);
                if (digits !== null) {
                    e.target.value = formatIdNumber(digits);
                }
            }
        }, true);
    });
</script>
@endonce
