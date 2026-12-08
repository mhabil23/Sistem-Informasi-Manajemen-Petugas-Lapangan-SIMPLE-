<script>
    function storageMediaUrl(path) {
        if (!path) return '';
        return '/media/' + String(path).replace(/^\/+/, '');
    }

    const ID_MONTHS = [
        'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];

    function formatIndonesianDate(dateStr) {
        if (!dateStr) return '-';
        const clean = dateStr.substring(0, 10);
        const parts = clean.split('-');
        if (parts.length !== 3) return dateStr;
        const year = parts[0];
        const monthIdx = parseInt(parts[1], 10) - 1;
        const day = parseInt(parts[2], 10);
        if (isNaN(day) || monthIdx < 0 || monthIdx > 11) return dateStr;
        return day + ' ' + ID_MONTHS[monthIdx] + ' ' + year;
    }

    function formatRupiah(angka) {
        const num = Math.max(0, Math.round(Number(angka) || 0));
        return 'Rp. ' + num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.') + ',-';
    }

    function terbilangInt(angka) {
        const n = Math.floor(Math.abs(Number(angka) || 0));
        const words = ['', 'Satu', 'Dua', 'Tiga', 'Empat', 'Lima', 'Enam', 'Tujuh', 'Delapan', 'Sembilan', 'Sepuluh', 'Sebelas'];
        if (n < 12) return words[n];
        if (n < 20) return terbilangInt(n - 10) + ' Belas';
        if (n < 100) return (terbilangInt(Math.floor(n / 10)) + ' Puluh ' + terbilangInt(n % 10)).trim();
        if (n < 200) return ('Seratus ' + terbilangInt(n - 100)).trim();
        if (n < 1000) return (terbilangInt(Math.floor(n / 100)) + ' Ratus ' + terbilangInt(n % 100)).trim();
        if (n < 2000) return ('Seribu ' + terbilangInt(n - 1000)).trim();
        if (n < 1000000) return (terbilangInt(Math.floor(n / 1000)) + ' Ribu ' + terbilangInt(n % 1000)).trim();
        if (n < 1000000000) return (terbilangInt(Math.floor(n / 1000000)) + ' Juta ' + terbilangInt(n % 1000000)).trim();
        if (n < 1000000000000) return (terbilangInt(Math.floor(n / 1000000000)) + ' Miliar ' + terbilangInt(n % 1000000000)).trim();
        return n.toString();
    }

    function terbilangRupiah(angka) {
        const n = Math.round(Number(angka) || 0);
        if (n <= 0) return 'Nol Rupiah';
        return terbilangInt(n).replace(/\s+/g, ' ').trim() + ' Rupiah';
    }

    function buildDefaultExpenseDesc(loc) {
        const cleanLoc = (loc && loc.trim()) ? loc.trim() : 'Wilayah Tugas';
        return `Biaya transport dari ${cleanLoc} ke Kantor BPS Kabupaten Kolaka Utara (P.P.) selama 1 hari`;
    }

    function syncDefaultExpenseDesc(locInputId, tbodyId) {
        const locEl = document.getElementById(locInputId);
        const tbody = document.getElementById(tbodyId);
        if (!locEl || !tbody) return;
        const firstDesc = tbody.querySelector('tr:first-child .expense-desc-input');
        if (!firstDesc) return;
        const val = firstDesc.value.trim();
        if (!val || (val.startsWith('Biaya transport dari ') && val.includes('ke Kantor BPS Kabupaten Kolaka Utara'))) {
            firstDesc.value = buildDefaultExpenseDesc(locEl.value);
        }
    }

    function autoFillLocation(selectElem, targetInputId) {
        const selectedOpt = selectElem.options[selectElem.selectedIndex];
        if (selectedOpt) {
            const loc = selectedOpt.getAttribute('data-location');
            const targetInput = document.getElementById(targetInputId);
            if (targetInput && loc) {
                targetInput.value = loc;
            }
        }
    }

    function autoFillLocationAndExpense(selectElem, targetInputId, tbodyId) {
        autoFillLocation(selectElem, targetInputId);
        syncDefaultExpenseDesc(targetInputId, tbodyId);
    }

    function renumberExpenseRows(tbodyId) {
        const tbody = document.getElementById(tbodyId);
        if (!tbody) return;
        tbody.querySelectorAll('tr').forEach((tr, idx) => {
            const noCell = tr.querySelector('td:first-child');
            if (noCell) noCell.textContent = idx + 1;
        });
    }

    function addExpenseRow(tbodyId, totalId, terbilangId, desc = '', amount = 0) {
        const tbody = document.getElementById(tbodyId);
        if (!tbody) return;
        const rowNum = tbody.querySelectorAll('tr').length + 1;

        const tr = document.createElement('tr');
        const tdNo = document.createElement('td');
        tdNo.className = 'text-center small fw-bold';
        tdNo.textContent = rowNum;

        const tdDesc = document.createElement('td');
        const inpDesc = document.createElement('input');
        inpDesc.type = 'text';
        inpDesc.name = 'expense_descriptions[]';
        inpDesc.className = 'form-control form-control-sm expense-desc-input';
        inpDesc.value = desc;
        inpDesc.placeholder = 'Contoh: Biaya transport dari Kantor ke lokasi kegiatan (P.P.) selama 1 hari';
        inpDesc.required = true;
        tdDesc.appendChild(inpDesc);

        const tdAmt = document.createElement('td');
        const inpAmt = document.createElement('input');
        inpAmt.type = 'number';
        inpAmt.name = 'expense_amounts[]';
        inpAmt.className = 'form-control form-control-sm text-end fw-semibold expense-amt-input';
        inpAmt.min = '0';
        inpAmt.value = Number(amount) || 0;
        inpAmt.required = true;
        inpAmt.addEventListener('input', function() {
            recalcExpenses(tbodyId, totalId, terbilangId);
        });
        tdAmt.appendChild(inpAmt);

        const tdAct = document.createElement('td');
        tdAct.className = 'text-center';
        const btnDel = document.createElement('button');
        btnDel.type = 'button';
        btnDel.className = 'btn btn-sm btn-outline-danger py-0 px-1.5';
        btnDel.title = 'Hapus baris';
        btnDel.innerHTML = '<i class="bi bi-x-lg"></i>';
        btnDel.addEventListener('click', function() {
            removeExpenseRow(btnDel, tbodyId, totalId, terbilangId);
        });
        tdAct.appendChild(btnDel);

        tr.appendChild(tdNo);
        tr.appendChild(tdDesc);
        tr.appendChild(tdAmt);
        tr.appendChild(tdAct);
        tbody.appendChild(tr);

        recalcExpenses(tbodyId, totalId, terbilangId);
    }

    function removeExpenseRow(btn, tbodyId, totalId, terbilangId) {
        const tbody = document.getElementById(tbodyId);
        if (!tbody) return;
        const rows = tbody.querySelectorAll('tr');
        if (rows.length <= 1) {
            const amt = rows[0].querySelector('.expense-amt-input');
            if (amt) amt.value = 0;
        } else {
            const tr = btn.closest('tr');
            if (tr) tr.remove();
            renumberExpenseRows(tbodyId);
        }
        recalcExpenses(tbodyId, totalId, terbilangId);
    }

    function syncReceiptThresholdUI(prefix, totalAmount) {
        const box = document.getElementById(prefix + '_receipt_box');
        const header = document.getElementById(prefix + '_receipt_header');
        const badge = document.getElementById(prefix + '_receipt_badge');
        const alertBox = document.getElementById(prefix + '_receipt_alert');
        if (!box) return;

        const hasReceipt = box.getAttribute('data-has-receipt') === '1';
        const needsReceipt = (Number(totalAmount) || 0) > 170000;

        if (hasReceipt) {
            box.className = 'rounded border border-success overflow-hidden mt-2';
            if (header) header.className = 'py-1.5 px-3 fw-bold small d-flex flex-wrap justify-content-between align-items-center gap-1 bg-success-subtle text-success-emphasis';
            if (badge) {
                badge.className = 'badge bg-success rounded-pill';
                badge.textContent = 'Nota Terlampir';
            }
            if (alertBox) alertBox.classList.add('d-none');
        } else if (needsReceipt) {
            box.className = 'rounded border border-danger overflow-hidden mt-2';
            if (header) header.className = 'py-1.5 px-3 fw-bold small d-flex flex-wrap justify-content-between align-items-center gap-1 bg-danger-subtle text-danger-emphasis';
            if (badge) {
                badge.className = 'badge bg-danger rounded-pill';
                badge.textContent = 'Wajib Nota (> 170rb)!';
            }
            if (alertBox) alertBox.classList.remove('d-none');
        } else {
            box.className = 'rounded border border-secondary-subtle overflow-hidden mt-2';
            if (header) header.className = 'py-1.5 px-3 fw-bold small d-flex flex-wrap justify-content-between align-items-center gap-1 bg-light text-secondary';
            if (badge) {
                badge.className = 'badge bg-secondary rounded-pill';
                badge.textContent = 'Opsional (≤ 170rb)';
            }
            if (alertBox) alertBox.classList.add('d-none');
        }
    }

    function populateExpenseFields(prefix, rep, defaultLoc = '') {
        const tbodyId = prefix + '_expense_list';
        const totalId = prefix + '_expense_total';
        const terbilangId = prefix + '_expense_terbilang';
        const tbody = document.getElementById(tbodyId);
        if (!tbody) return;

        const box = document.getElementById(prefix + '_receipt_box');
        const hasReceipt = !!(rep && rep.expense_receipt_path);
        if (box) box.setAttribute('data-has-receipt', hasReceipt ? '1' : '0');

        tbody.innerHTML = '';
        const items = (rep && Array.isArray(rep.resolved_expense_items) && rep.resolved_expense_items.length)
            ? rep.resolved_expense_items
            : (rep && Array.isArray(rep.expense_items) && rep.expense_items.length
                ? rep.expense_items
                : [{ description: buildDefaultExpenseDesc(defaultLoc), amount: 50000 }]);

        items.forEach(item => {
            addExpenseRow(tbodyId, totalId, terbilangId, item.description || '', Number(item.amount || 0));
        });

        const recExisting = document.getElementById(prefix + '_receipt_existing');
        const recEmpty = document.getElementById(prefix + '_receipt_empty');
        const recLink = document.getElementById(prefix + '_receipt_existing_link');
        const recAnchor = document.getElementById(prefix + '_receipt_preview_anchor');
        const recImg = document.getElementById(prefix + '_receipt_existing_img');
        const recPdf = document.getElementById(prefix + '_receipt_pdf_badge');
        const recInput = document.getElementById(prefix + '_expense_receipt_input');
        if (recInput) recInput.value = '';

        if (hasReceipt) {
            const url = storageMediaUrl(rep.expense_receipt_path);
            const isPdf = /\.pdf(\?|$)/i.test(String(rep.expense_receipt_path));
            if (recExisting) recExisting.classList.remove('d-none');
            if (recEmpty) recEmpty.classList.add('d-none');
            if (recLink) recLink.href = url;
            if (recAnchor) recAnchor.href = url;
            if (recImg && recPdf) {
                if (isPdf) {
                    recImg.classList.add('d-none');
                    recImg.src = '';
                    recPdf.classList.remove('d-none');
                } else {
                    recImg.src = url;
                    recImg.classList.remove('d-none');
                    recPdf.classList.add('d-none');
                }
            }
        } else {
            if (recExisting) recExisting.classList.add('d-none');
            if (recEmpty) recEmpty.classList.remove('d-none');
            if (recImg) {
                recImg.classList.add('d-none');
                recImg.src = '';
            }
            if (recPdf) recPdf.classList.add('d-none');
        }
    }

    function recalcExpenses(tbodyId, totalId, terbilangId) {
        const tbody = document.getElementById(tbodyId);
        if (!tbody) return;
        let total = 0;
        let transportSum = 0;
        let hasExplicitTransport = false;
        let nonDailySum = 0;

        tbody.querySelectorAll('tr').forEach(tr => {
            const descInp = tr.querySelector('.expense-desc-input');
            const amtInp = tr.querySelector('.expense-amt-input');
            const desc = (descInp ? String(descInp.value || '') : '').trim().toLowerCase();
            const amt = Math.max(0, Math.round(Number(amtInp ? amtInp.value : 0) || 0));

            total += amt;

            const isDailyAllowance = desc.includes('uang harian')
                && !desc.includes('translok')
                && !desc.includes('transport');

            if (desc.includes('translok') || desc.includes('transport')) {
                hasExplicitTransport = true;
                transportSum += amt;
            }
            if (!isDailyAllowance) {
                nonDailySum += amt;
            }
        });

        const totalEl = document.getElementById(totalId);
        const terbEl = document.getElementById(terbilangId);
        if (totalEl) totalEl.textContent = formatRupiah(total);
        if (terbEl) terbEl.textContent = terbilangRupiah(total);

        const prefix = String(tbodyId).replace(/_expense_list$/, '');
        const translokAmount = hasExplicitTransport ? transportSum : nonDailySum;
        syncReceiptThresholdUI(prefix, translokAmount);
    }

    function buildStPhrase(rep) {
        if (rep.resolved_st_text) return rep.resolved_st_text;
        const actDate = rep.activity_date ? rep.activity_date.substring(0, 10) : '';
        if (rep.st_number) {
            const stDate = rep.st_date ? rep.st_date.substring(0, 10) : actDate;
            return `Surat Tugas Nomor ${rep.st_number} Tanggal ${formatIndonesianDate(stDate)}`;
        }
        const raw = (rep.basis_st || '').trim().replace(/\.$/, '');
        if (!raw) {
            const year = actDate ? actDate.substring(0, 4) : new Date().getFullYear();
            return `Surat Tugas Nomor B-1812/74080/HM.300/${year} Tanggal ${formatIndonesianDate(actDate)}`;
        }
        return raw.replace(/^(Surat Tugas|Berdasarkan Surat Tugas)\s+(Kepala BPS[^N]*?)?(?=Nomor)/i, 'Surat Tugas ');
    }

    function formatCapturedTime(isoStr) {
        if (!isoStr) return '';
        const d = new Date(isoStr);
        if (isNaN(d.getTime())) return isoStr;
        return new Intl.DateTimeFormat('id-ID', {
            day: '2-digit',
            month: 'short',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit',
            timeZoneName: 'short'
        }).format(d);
    }

    function buildAttachmentMetaBlock(att) {
        const meta = document.createElement('div');
        meta.className = 'text-start mt-1 pt-1 border-top';
        meta.style.fontSize = '0.72rem';

        const timeLabel = formatCapturedTime(att.captured_at);
        if (timeLabel) {
            const tDiv = document.createElement('div');
            tDiv.className = 'text-dark fw-semibold';
            tDiv.innerHTML = '<i class="bi bi-clock text-primary me-1"></i>';
            tDiv.appendChild(document.createTextNode(timeLabel));
            meta.appendChild(tDiv);
        }

        if (att.location_address) {
            const lDiv = document.createElement('div');
            lDiv.className = 'text-secondary text-truncate';
            lDiv.title = att.location_address;
            lDiv.innerHTML = '<i class="bi bi-geo-alt text-danger me-1"></i>';
            lDiv.appendChild(document.createTextNode(att.location_address));
            meta.appendChild(lDiv);
        }

        if (att.latitude !== null && att.latitude !== undefined && att.longitude !== null && att.longitude !== undefined) {
            const lat = Number(att.latitude).toFixed(6);
            const lng = Number(att.longitude).toFixed(6);
            const cDiv = document.createElement('div');
            cDiv.className = 'font-monospace text-muted';
            cDiv.textContent = `${lat}, ${lng}`;
            meta.appendChild(cDiv);

            const mapLink = document.createElement('a');
            mapLink.href = `https://www.google.com/maps?q=${lat},${lng}`;
            mapLink.target = '_blank';
            mapLink.className = 'badge bg-info-subtle text-info-emphasis border border-info-subtle text-decoration-none mt-1';
            mapLink.innerHTML = '<i class="bi bi-geo-alt me-1"></i> Lihat Peta GPS';
            meta.appendChild(mapLink);
        } else if (att.caption) {
            const capDiv = document.createElement('div');
            capDiv.className = 'text-muted';
            capDiv.textContent = att.caption;
            meta.appendChild(capDiv);
        }

        return meta;
    }

    function buildPreviewAttachmentCard(att, totalCount = 1) {
        const isSingle = totalCount === 1;
        const col = document.createElement('div');
        col.className = isSingle ? 'col-12 col-md-11 text-center' : 'col-12 col-md-6 text-center';

        const isImg = att.file_type && att.file_type.startsWith('image/');
        const mediaUrl = storageMediaUrl(att.file_path);

        if (isImg) {
            const a = document.createElement('a');
            a.href = mediaUrl;
            a.target = '_blank';
            a.className = 'd-inline-block w-100 text-center';
            if (isSingle) {
                a.style.maxWidth = '680px';
            }
            a.title = 'Klik untuk memperbesar gambar';

            const img = document.createElement('img');
            img.alt = att.file_name || 'Foto Dokumentasi';
            img.className = 'img-fluid rounded border p-1 bg-white shadow-sm d-block mx-auto';
            img.style.width = '100%';
            img.style.height = 'auto';
            img.style.maxHeight = isSingle ? '520px' : '360px';
            img.style.objectFit = 'contain';
            img.onload = () => {
                if (img.naturalHeight > img.naturalWidth) {
                    img.style.width = 'auto';
                }
            };
            img.src = mediaUrl;
            if (img.complete && img.naturalHeight > img.naturalWidth) {
                img.style.width = 'auto';
            }
            a.appendChild(img);
            col.appendChild(a);
            return col;
        }

        const card = document.createElement('div');
        card.className = 'card h-100 border p-2 shadow-sm text-center';
        const pdfBox = document.createElement('div');
        pdfBox.className = 'py-3';
        pdfBox.innerHTML = '<i class="bi bi-file-earmark-pdf fs-1 text-danger"></i>';
        card.appendChild(pdfBox);

        const openBtn = document.createElement('a');
        openBtn.href = mediaUrl;
        openBtn.target = '_blank';
        openBtn.className = 'btn btn-sm btn-link text-decoration-none mt-auto pt-1';
        openBtn.innerHTML = '<i class="bi bi-box-arrow-up-right me-1"></i> Buka Berkas';
        card.appendChild(openBtn);

        col.appendChild(card);
        return col;
    }

    function buildExistingEditAttachmentCard(att) {
        const col = document.createElement('div');
        col.className = 'col-6 col-md-4';

        const card = document.createElement('div');
        card.className = 'card h-100 border p-2 bg-light-subtle';

        const isImg = att.file_type && att.file_type.startsWith('image/');
        const mediaUrl = storageMediaUrl(att.file_path);
        if (isImg) {
            const img = document.createElement('img');
            img.src = mediaUrl;
            img.alt = att.file_name || 'Foto Tersimpan';
            img.className = 'img-fluid rounded mb-2 w-100';
            img.style.maxHeight = '105px';
            img.style.objectFit = 'cover';
            card.appendChild(img);
        }

        card.appendChild(buildAttachmentMetaBlock(att));

        const chkWrap = document.createElement('div');
        chkWrap.className = 'form-check mt-2 pt-1 border-top';
        const chk = document.createElement('input');
        chk.type = 'checkbox';
        chk.className = 'form-check-input border-danger';
        chk.name = 'delete_attachment_ids[]';
        chk.value = att.id;
        chk.id = 'del_att_' + att.id;

        const lbl = document.createElement('label');
        lbl.className = 'form-check-label small text-danger fw-semibold';
        lbl.setAttribute('for', chk.id);
        lbl.textContent = 'Hapus foto ini';

        chkWrap.appendChild(chk);
        chkWrap.appendChild(lbl);
        card.appendChild(chkWrap);

        col.appendChild(card);
        return col;
    }

    function populateReportDocumentPreview(rep, basisDefaults = {}) {
        const badge = document.getElementById('det_status_badge');
        if (badge) {
            badge.className = 'badge ' + (rep.status_badge || 'bg-secondary');
            badge.innerText = rep.status_label || rep.status;
        }

        const officerName = rep.resolved_officer_name || rep.officer_name || (rep.user ? rep.user.name : '-') || '-';
        const officerNik = rep.resolved_officer_nik || rep.officer_nip || (rep.user ? rep.user.nik : '-') || '-';
        const officerRank = rep.resolved_officer_rank || (rep.officer_rank && rep.officer_rank !== '-' ? rep.officer_rank : '') || (rep.user ? rep.user.rank : '-') || '-';
        const officerPosition = rep.resolved_officer_position || rep.officer_position || (rep.user ? rep.user.position : '') || 'Mitra';
        const idType = rep.id_type || 'NIK';

        document.getElementById('det_officer_name').innerText = officerName;
        document.getElementById('det_label_id').innerText = idType;
        document.getElementById('det_officer_nip').innerText = officerNik;
        document.getElementById('det_officer_rank').innerText = officerRank;
        document.getElementById('det_officer_position').innerText = officerPosition;

        const year = rep.activity_date ? new Date(rep.activity_date).getFullYear() : new Date().getFullYear();
        const actDateRaw = rep.activity_date ? rep.activity_date.substring(0, 10) : '';
        const actDateFormatted = actDateRaw ? formatIndonesianDate(actDateRaw) : '-';
        document.getElementById('det_basis_dipa').innerText = rep.basis_dipa || basisDefaults.basis_dipa || ('DIPA Satuan Kerja Badan Pusat Statistik Kabupaten Kolaka Utara Tahun Anggaran ' + year + ' Nomor SP DIPA-054.01.2.667477/' + year + ' tanggal 1 Desember ' + (year - 1) + '.');
        document.getElementById('det_basis_st').innerText = rep.resolved_basis_st || rep.basis_st || basisDefaults.basis_st || ('Surat Tugas Kepala Badan Pusat Statistik Kabupaten Kolaka Utara Nomor: B-1812/74080/HM.300/' + year + ' Tanggal ' + actDateFormatted + '.');

        document.getElementById('det_destination_purpose').innerText = rep.destination_purpose || ('Perjalanan Dinas Biasa dalam kota lebih dari 8 jam dalam rangka pendataan ' + rep.activity_title + '.');
        document.getElementById('det_duration_info').innerText = 'Selama 1 (satu) Hari, pada tanggal ' + actDateFormatted;
        document.getElementById('det_work_description').innerText = rep.work_description || '-';

        const obsBox = document.getElementById('det_obstacles_box');
        if (rep.obstacles && rep.obstacles.trim()) {
            obsBox.classList.remove('d-none');
            document.getElementById('det_obstacles').innerText = rep.obstacles;
        } else {
            obsBox.classList.add('d-none');
        }

        const solBox = document.getElementById('det_solutions_box');
        if (rep.solutions && rep.solutions.trim()) {
            solBox.classList.remove('d-none');
            document.getElementById('det_solutions').innerText = rep.solutions;
        } else {
            solBox.classList.add('d-none');
        }

        document.getElementById('det_recommendations').innerText = rep.recommendations || '-';

        const signCity = rep.signing_city || 'Lasusua';
        const signDateRaw = rep.resolved_signing_date || (rep.signing_date ? rep.signing_date.substring(0, 10) : actDateRaw);
        const signPlaceDate = signCity + ', ' + formatIndonesianDate(signDateRaw);
        const renderSignatureInto = (elId) => {
            const box = document.getElementById(elId);
            if (!box) return;
            box.innerHTML = '';
            if (rep.signature_path) {
                const img = document.createElement('img');
                img.src = storageMediaUrl(rep.signature_path);
                img.alt = 'Tanda Tangan';
                img.style.maxHeight = '60px';
                img.style.maxWidth = '170px';
                box.appendChild(img);
            } else {
                const sp = document.createElement('div');
                sp.style.height = '55px';
                box.appendChild(sp);
            }
        };

        document.getElementById('det_signing_place_date').innerText = signPlaceDate;
        document.getElementById('det_sign_name').innerText = officerName;
        document.getElementById('det_sign_nip').innerText = (officerNik && officerNik !== '-') ? (idType + '. ' + officerNik) : '';
        renderSignatureInto('det_sign_img_container');

        document.getElementById('dpr_officer_name').innerText = officerName;
        document.getElementById('dpr_officer_nik').innerText = officerNik;
        document.getElementById('dpr_officer_position').innerText = officerPosition;
        document.getElementById('dpr_st_text').innerText = buildStPhrase(rep);

        const dprTbody = document.getElementById('dpr_expense_tbody');
        dprTbody.innerHTML = '';
        const locFallback = rep.activity_location || (rep.assignment ? rep.assignment.location : '') || '';
        const rawExpenseItems = (Array.isArray(rep.resolved_expense_items) && rep.resolved_expense_items.length)
            ? rep.resolved_expense_items
            : (Array.isArray(rep.expense_items) && rep.expense_items.length
                ? rep.expense_items
                : [{ description: buildDefaultExpenseDesc(locFallback), amount: 50000 }]);
        const expenseItems = Array.isArray(rep.dpr_expense_items)
            ? rep.dpr_expense_items
            : rawExpenseItems.filter(item => {
                const desc = String(item.description || '').trim().toLowerCase();
                return !(desc.includes('uang harian') && !desc.includes('translok') && !desc.includes('transport'));
            });

        let totalExpense = 0;
        if (expenseItems.length === 0) {
            const tr = document.createElement('tr');
            const tdEmpty = document.createElement('td');
            tdEmpty.colSpan = 3;
            tdEmpty.className = 'text-center fst-italic text-muted';
            tdEmpty.style.borderColor = '#000';
            tdEmpty.textContent = 'Tidak ada biaya translok / transport';
            tr.appendChild(tdEmpty);
            dprTbody.appendChild(tr);
        } else {
            expenseItems.forEach((item, idx) => {
                const amt = Math.max(0, Math.round(Number(item.amount) || 0));
                totalExpense += amt;
                const tr = document.createElement('tr');

                const tdNo = document.createElement('td');
                tdNo.className = 'text-center';
                tdNo.style.borderColor = '#000';
                tdNo.textContent = idx + 1;

                const tdDesc = document.createElement('td');
                tdDesc.style.borderColor = '#000';
                tdDesc.textContent = item.description || '-';

                const tdAmt = document.createElement('td');
                tdAmt.className = 'text-center';
                tdAmt.style.borderColor = '#000';
                tdAmt.textContent = formatRupiah(amt);

                tr.appendChild(tdNo);
                tr.appendChild(tdDesc);
                tr.appendChild(tdAmt);
                dprTbody.appendChild(tr);
            });
        }

        document.getElementById('dpr_total_amount').innerText = formatRupiah(totalExpense);
        document.getElementById('dpr_total_terbilang').innerText = terbilangRupiah(totalExpense);
        document.getElementById('dpr_ppk_name').innerText = rep.ppk_name || 'Hidayatullah, SE';
        document.getElementById('dpr_ppk_nip').innerText = rep.ppk_nip || '198510292011011009';
        document.getElementById('dpr_signing_place_date').innerText = signPlaceDate;
        renderSignatureInto('dpr_sign_img_container');
        document.getElementById('dpr_sign_name').innerText = officerName;
        document.getElementById('dpr_sign_nip').innerText = (officerNik && officerNik !== '-') ? ('NIK/NIP. ' + officerNik) : '';

        // Populate Rincian Biaya Perjalanan Dinas
        const rb = rep.rincian_biaya || {};
        const formatDots = (val) => Math.max(0, Math.round(Number(val) || 0)).toLocaleString('id-ID');
        const rbTransport = Math.max(0, Math.round(Number(rb.transport_amount ?? 0) || 0));
        const rbDaily = Math.max(0, Math.round(Number(rb.daily_allowance_amount ?? 0) || 0));
        const rbDays = Math.max(1, Math.round(Number(rb.duration_days ?? 1) || 1));
        const rbRate = Math.max(0, Math.round(Number(rb.daily_allowance_rate ?? rbDaily) || 0));
        const rbTotal = Math.max(0, Math.round(Number(rb.total_amount ?? (rbTransport + rbDaily)) || 0));

        document.getElementById('rb_st_number').innerText = rb.st_number || rep.st_number || '-';
        document.getElementById('rb_st_date').innerText = rb.st_date_formatted || (rep.st_date ? formatIndonesianDate(rep.st_date.substring(0, 10)) : actDateFormatted);
        document.getElementById('rb_officer_name').innerText = rb.officer_name || officerName;
        document.getElementById('rb_rank_position').innerText = rb.rank_and_position || '-';
        document.getElementById('rb_destination').innerText = rb.destination || rep.display_location || rep.activity_location || '-';
        document.getElementById('rb_duration').innerText = rb.duration_text || (`1 hari (${actDateFormatted})`);

        document.getElementById('rb_transport_amt').innerText = rbTransport > 0 ? formatDots(rbTransport) : '-';
        document.getElementById('rb_daily_label').innerText = (rb.is_op && rbDaily > 0)
            ? `Uang Harian selama ${rbDays} hari @Rp${formatDots(rbRate)}`
            : 'Uang Harian';
        document.getElementById('rb_daily_amt').innerText = (rb.is_op && rbDaily > 0) ? formatDots(rbDaily) : '-';
        document.getElementById('rb_total_amt').innerText = formatDots(rbTotal);
        document.getElementById('rb_total_terbilang').innerText = rb.total_terbilang || terbilangRupiah(rbTotal);

        document.getElementById('rb_paid_amt').innerText = 'Rp' + formatDots(rbTotal);
        document.getElementById('rb_received_amt').innerText = 'Rp' + formatDots(rbTotal);
        document.getElementById('rb_treasurer_name').innerText = rb.treasurer_name || 'Nasrullah, A.Md.Stat.';
        document.getElementById('rb_treasurer_nip').innerText = rb.treasurer_nip || '199406092022031007';
        document.getElementById('rb_signing_place_date').innerText = signPlaceDate;
        renderSignatureInto('rb_sign_img_container');
        document.getElementById('rb_sign_name').innerText = officerName;
        document.getElementById('rb_sign_nip').innerText = (officerNik && officerNik !== '-') ? (idType + '. ' + officerNik) : '';
        document.getElementById('rb_rampung_amt').innerText = 'Rp ' + formatDots(rbTotal);
        document.getElementById('rb_ppk_name').innerText = rep.ppk_name || 'Hidayatullah, S.E.';
        document.getElementById('rb_ppk_nip').innerText = rep.ppk_nip || '198510292011011009';

        // Populate Kuitansi
        const kui = rep.kuitansi || {};
        const kuiTotal = Math.max(0, Math.round(Number(kui.total_amount ?? rbTotal) || 0));
        document.getElementById('kui_mak_code').innerText = kui.mak_code || '';
        document.getElementById('kui_cash_voucher').innerText = kui.cash_voucher_no || '';
        document.getElementById('kui_budget_year').innerText = kui.budget_year || year;
        document.getElementById('kui_received_from').innerText = kui.received_from || 'Kuasa Pengguna Anggaran Badan Pusat Statistik Kabupaten Kolaka Utara';
        document.getElementById('kui_total_amt').innerText = 'Rp. ' + formatDots(kuiTotal);
        document.getElementById('kui_payment_desc').innerText = kui.payment_description || (rep.destination_purpose || '-');
        document.getElementById('kui_st_number').innerText = kui.st_number || rb.st_number || rep.st_number || '-';
        document.getElementById('kui_st_date').innerText = kui.st_date_formatted || rb.st_date_formatted || actDateFormatted;
        document.getElementById('kui_route_text').innerText = kui.route_text || (`${rep.origin_location || 'Kantor BPS Kolaka Utara'} ke ${rep.display_location || '-'}, pada tanggal ${actDateFormatted}`);
        document.getElementById('kui_total_terbilang').innerText = kui.total_terbilang || rb.total_terbilang || terbilangRupiah(kuiTotal);
        document.getElementById('kui_treasurer_name').innerText = kui.treasurer_name || 'Nasrullah, A.Md.Stat.';
        document.getElementById('kui_treasurer_nip').innerText = kui.treasurer_nip || '199406092022031007';
        document.getElementById('kui_ppk_name').innerText = rep.ppk_name || 'Hidayatullah, S.E.';
        document.getElementById('kui_ppk_nip').innerText = rep.ppk_nip || '198510292011011009';
        document.getElementById('kui_signing_place_date').innerText = signPlaceDate;
        renderSignatureInto('kui_sign_img_container');
        document.getElementById('kui_sign_name').innerText = officerName;
        document.getElementById('kui_sign_nip').innerText = (officerNik && officerNik !== '-') ? (idType + '. ' + officerNik) : '';

        const stmtPaper = document.getElementById('det_vehicle_stmt_paper');
        if (rep.include_vehicle_statement === true || rep.include_vehicle_statement === 1) {
            stmtPaper.classList.remove('d-none');
            document.getElementById('stmt_officer_name').innerText = officerName;
            document.getElementById('stmt_officer_nip').innerText = officerNik;
            document.getElementById('stmt_officer_rank').innerText = officerRank;
            document.getElementById('stmt_officer_position').innerText = officerPosition;

            const loc = locFallback || 'Kabupaten Kolaka Utara';
            document.getElementById('stmt_body_text').innerText = `Menerangkan bahwa dalam rangka ${rep.activity_title} di ${loc} sesuai Surat Perjalanan Dinas ${rep.basis_st || basisDefaults.basis_st || 'Nomor Surat Tugas BPS Kolaka Utara'}. Saya benar-benar tidak menggunakan kendaraan dinas pada tanggal ${actDateFormatted}.`;

            document.getElementById('stmt_signing_place_date').innerText = signPlaceDate;
            document.getElementById('stmt_sign_name').innerText = officerName;
            document.getElementById('stmt_sign_nip').innerText = (officerNik && officerNik !== '-') ? (idType + '. ' + officerNik) : '';
            renderSignatureInto('stmt_sign_img_container');
        } else {
            stmtPaper.classList.add('d-none');
        }

        const notesBox = document.getElementById('det_admin_notes_box');
        const notesText = document.getElementById('det_admin_notes_text');
        if (rep.admin_notes) {
            notesBox.classList.remove('d-none');
            notesText.innerText = rep.admin_notes;
        } else {
            notesBox.classList.add('d-none');
        }

        const docsPaper = document.getElementById('det_docs_paper');
        const container = document.getElementById('det_attachments_container');
        container.innerHTML = '';
        if (rep.attachments && rep.attachments.length > 0) {
            if (docsPaper) {
                docsPaper.classList.remove('d-none');
            }
            const total = rep.attachments.length;
            rep.attachments.forEach(att => {
                container.appendChild(buildPreviewAttachmentCard(att, total));
            });
        } else if (docsPaper) {
            docsPaper.classList.add('d-none');
        }
    }
</script>

