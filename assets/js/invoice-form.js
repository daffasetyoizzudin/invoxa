document.addEventListener('DOMContentLoaded', () => {
    const itemsBody = document.getElementById('invoice-items-body');
    const addBtn = document.getElementById('add-item-btn');
    const discountInput = document.getElementById('discount_percent');
    const taxInput = document.getElementById('tax_percent');
    const previewBtn = document.getElementById('preview-invoice-btn');

    if (!itemsBody) {
        return;
    }

    const formatRupiah = (num) => {
        const rounded = Math.round((num + Number.EPSILON) * 100) / 100;
        const abs = Math.abs(rounded);
        const parts = abs.toFixed(2).split('.');
        const intFmt = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        const decFmt = parts[1] === '00' ? '' : ',' + parts[1];
        return (rounded < 0 ? '-Rp ' : 'Rp ') + intFmt + decFmt;
    };

    const parseNum = (val) => {
        if (val === null || val === undefined) return 0;
        let s = String(val).trim().replace(/[^\d,.\-]/g, '');
        if (!s || s === '-') return 0;
        if (s.includes(',') && s.includes('.')) {
            if (s.lastIndexOf(',') > s.lastIndexOf('.')) {
                s = s.replace(/\./g, '').replace(',', '.');
            } else {
                s = s.replace(/,/g, '');
            }
        } else if (s.includes(',')) {
            const p = s.split(',');
            if (p.length === 2 && p[1].length <= 2) {
                s = p[0] + '.' + p[1];
            } else {
                s = s.replace(/,/g, '');
            }
        }
        const n = parseFloat(s);
        return Number.isFinite(n) ? n : 0;
    };

    const escHtml = (str) => {
        const div = document.createElement('div');
        div.textContent = str || '';
        return div.innerHTML;
    };

    const formatDateId = (iso) => {
        if (!iso) return '-';
        const m = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        const parts = iso.split('-');
        if (parts.length !== 3) return iso;
        const idx = parseInt(parts[1], 10) - 1;
        return `${parseInt(parts[2], 10)} ${m[idx] || parts[1]} ${parts[0]}`;
    };

    const reindexRows = () => {
        const rows = itemsBody.querySelectorAll('.item-row');
        rows.forEach((row, idx) => {
            row.querySelectorAll('[data-name]').forEach((el) => {
                el.name = `items[${idx}][${el.getAttribute('data-name')}]`;
            });
            const rm = row.querySelector('.remove-item-btn');
            if (rm) {
                rm.disabled = rows.length === 1;
            }
        });
    };

    const recalc = () => {
        let subtotal = 0;
        itemsBody.querySelectorAll('.item-row').forEach((row) => {
            const qty = Math.max(0, parseNum(row.querySelector('.item-qty')?.value));
            const price = Math.max(0, parseNum(row.querySelector('.item-price')?.value));
            const lineTotal = Math.round((qty * price + Number.EPSILON) * 100) / 100;
            subtotal += lineTotal;
            const out = row.querySelector('.item-subtotal');
            if (out) {
                out.textContent = formatRupiah(lineTotal);
            }
        });

        subtotal = Math.round((subtotal + Number.EPSILON) * 100) / 100;
        const discPct = Math.min(100, Math.max(0, parseNum(discountInput?.value)));
        const discAmt = Math.round((subtotal * (discPct / 100) + Number.EPSILON) * 100) / 100;
        const dpp = Math.max(0, Math.round(((subtotal - discAmt) + Number.EPSILON) * 100) / 100);
        const taxPct = Math.min(100, Math.max(0, parseNum(taxInput?.value)));
        const taxAmt = Math.round((dpp * (taxPct / 100) + Number.EPSILON) * 100) / 100;
        const total = Math.round(((dpp + taxAmt) + Number.EPSILON) * 100) / 100;

        const setEl = (id, text) => {
            const el = document.getElementById(id);
            if (el) el.textContent = text;
        };

        setEl('summary-subtotal', formatRupiah(subtotal));
        setEl('summary-discount-label', `Diskon (${discPct}%)`);
        setEl('summary-discount', '-' + formatRupiah(discAmt));
        setEl('summary-dpp', formatRupiah(dpp));
        setEl('summary-tax-label', `Pajak (${taxPct}%)`);
        setEl('summary-tax', formatRupiah(taxAmt));
        setEl('summary-total', formatRupiah(total));

        return { subtotal, discPct, discAmt, dpp, taxPct, taxAmt, total };
    };

    const createRow = (data = {}) => {
        const tr = document.createElement('tr');
        tr.className = 'item-row';
        tr.innerHTML = `
            <td>
                <input type="text" class="form-control form-control-sm item-name mb-1" data-name="item_name" maxlength="150" placeholder="Nama produk / jasa" required value="${escHtml(data.item_name || '')}">
                <input type="text" class="form-control form-control-sm text-muted item-desc" data-name="description" placeholder="Deskripsi singkat (opsional)" value="${escHtml(data.description || '')}">
            </td>
            <td style="width: 110px;">
                <input type="number" step="0.01" min="0.01" class="form-control form-control-sm text-end tabular-nums item-qty" data-name="quantity" required value="${escHtml(data.quantity || '1')}">
            </td>
            <td style="width: 170px;">
                <input type="number" step="0.01" min="0" class="form-control form-control-sm text-end tabular-nums item-price" data-name="unit_price" required placeholder="0" value="${escHtml(data.unit_price || '')}">
            </td>
            <td class="text-end fw-semibold tabular-nums item-subtotal" style="width: 160px;">Rp 0</td>
            <td class="text-center" style="width: 48px;">
                <button type="button" class="btn btn-sm btn-outline-danger remove-item-btn" title="Hapus baris">
                    <i class="bi bi-trash"></i>
                </button>
            </td>
        `;
        itemsBody.appendChild(tr);
        reindexRows();
        recalc();
    };

    if (addBtn) {
        addBtn.addEventListener('click', () => {
            createRow();
            const lastInput = itemsBody.querySelector('.item-row:last-child .item-name');
            if (lastInput) lastInput.focus();
        });
    }

    itemsBody.addEventListener('click', (e) => {
        const btn = e.target.closest('.remove-item-btn');
        if (!btn) return;
        const rows = itemsBody.querySelectorAll('.item-row');
        if (rows.length <= 1) return;
        btn.closest('.item-row')?.remove();
        reindexRows();
        recalc();
    });

    itemsBody.addEventListener('input', (e) => {
        if (e.target.matches('.item-qty, .item-price')) {
            recalc();
        }
    });

    [discountInput, taxInput].forEach((el) => {
        if (el) el.addEventListener('input', recalc);
    });

    // Quick tax buttons
    document.querySelectorAll('[data-tax-preset]').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (taxInput) {
                taxInput.value = btn.getAttribute('data-tax-preset') || '0';
                recalc();
            }
        });
    });

    // Live Preview Modal
    if (previewBtn) {
        previewBtn.addEventListener('click', () => {
            const totals = recalc();
            const biz = window.INVOXA_BUSINESS || {};
            const customerSelect = document.getElementById('customer_id');
            const opt = customerSelect?.selectedOptions?.[0];
            const custName = opt && opt.value ? opt.getAttribute('data-name') || opt.textContent : 'Belum dipilih';
            const custEmail = opt ? opt.getAttribute('data-email') || '' : '';
            const custPhone = opt ? opt.getAttribute('data-phone') || '' : '';
            const custAddr = opt ? opt.getAttribute('data-address') || '' : '';

            const issueDate = document.getElementById('issue_date')?.value || '';
            const dueDate = document.getElementById('due_date')?.value || '';
            const paymentInfo = document.getElementById('payment_info')?.value || '';
            const notes = document.getElementById('notes')?.value || '';
            const invNumber = document.getElementById('preview-modal')?.getAttribute('data-invoice-number') || 'Otomatis saat disimpan';

            let rowsHtml = '';
            itemsBody.querySelectorAll('.item-row').forEach((row) => {
                const name = row.querySelector('.item-name')?.value || '-';
                const desc = row.querySelector('.item-desc')?.value || '';
                const qty = Math.max(0, parseNum(row.querySelector('.item-qty')?.value));
                const price = Math.max(0, parseNum(row.querySelector('.item-price')?.value));
                const sub = Math.round((qty * price + Number.EPSILON) * 100) / 100;
                rowsHtml += `
                    <tr>
                        <td>
                            <div class="fw-semibold">${escHtml(name)}</div>
                            ${desc ? `<div class="small text-muted">${escHtml(desc)}</div>` : ''}
                        </td>
                        <td class="text-end tabular-nums">${qty}</td>
                        <td class="text-end tabular-nums">${formatRupiah(price)}</td>
                        <td class="text-end fw-semibold tabular-nums">${formatRupiah(sub)}</td>
                    </tr>
                `;
            });

            const logoHtml = biz.logoUrl
                ? `<img src="${escHtml(biz.logoUrl)}" alt="Logo" class="invoice-logo-preview mb-2">`
                : '';

            const previewBody = document.getElementById('preview-modal-body');
            if (previewBody) {
                previewBody.innerHTML = `
                    <div class="invoice-paper border-0 shadow-none p-2">
                        <div class="row g-3 align-items-start pb-3 border-bottom mb-3">
                            <div class="col-sm-7">
                                ${logoHtml}
                                <h4 class="fw-bold mb-1">${escHtml(biz.name || 'Nama Bisnis')}</h4>
                                ${biz.owner ? `<div class="small text-muted">a.n. ${escHtml(biz.owner)}</div>` : ''}
                                ${biz.email ? `<div class="small text-muted">${escHtml(biz.email)}</div>` : ''}
                                ${biz.phone ? `<div class="small text-muted">${escHtml(biz.phone)}</div>` : ''}
                                ${biz.address ? `<div class="small text-muted">${escHtml(biz.address).replace(/\n/g, '<br>')}</div>` : ''}
                            </div>
                            <div class="col-sm-5 text-sm-end">
                                <div class="text-uppercase fw-bold text-primary fs-4">INVOICE</div>
                                <div class="small text-muted">No: <strong class="text-dark">${escHtml(invNumber)}</strong></div>
                                <div class="small text-muted">Terbit: ${escHtml(formatDateId(issueDate))}</div>
                                <div class="small text-muted">Jatuh Tempo: ${escHtml(formatDateId(dueDate))}</div>
                            </div>
                        </div>

                        <div class="mb-4">
                            <div class="small text-uppercase text-muted fw-semibold mb-1">Ditagihkan Kepada</div>
                            <div class="fw-bold">${escHtml(custName)}</div>
                            ${custEmail ? `<div class="small text-muted">${escHtml(custEmail)}</div>` : ''}
                            ${custPhone ? `<div class="small text-muted">${escHtml(custPhone)}</div>` : ''}
                            ${custAddr ? `<div class="small text-muted">${escHtml(custAddr).replace(/\n/g, '<br>')}</div>` : ''}
                        </div>

                        <div class="table-responsive mb-4">
                            <table class="table table-sm table-bordered mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Item</th>
                                        <th class="text-end" style="width:90px;">Qty</th>
                                        <th class="text-end" style="width:140px;">Harga Satuan</th>
                                        <th class="text-end" style="width:140px;">Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody>${rowsHtml}</tbody>
                            </table>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                ${paymentInfo ? `<div class="small fw-semibold mb-1">Informasi Pembayaran</div><div class="small text-muted mb-3">${escHtml(paymentInfo).replace(/\n/g, '<br>')}</div>` : ''}
                                ${notes ? `<div class="small fw-semibold mb-1">Catatan</div><div class="small text-muted">${escHtml(notes).replace(/\n/g, '<br>')}</div>` : ''}
                            </div>
                            <div class="col-md-6">
                                <table class="table table-sm table-borderless mb-0">
                                    <tr><td class="text-muted">Subtotal</td><td class="text-end tabular-nums">${formatRupiah(totals.subtotal)}</td></tr>
                                    <tr><td class="text-muted">Diskon (${totals.discPct}%)</td><td class="text-end tabular-nums text-danger">-${formatRupiah(totals.discAmt)}</td></tr>
                                    <tr><td class="text-muted">DPP</td><td class="text-end tabular-nums">${formatRupiah(totals.dpp)}</td></tr>
                                    <tr><td class="text-muted">Pajak (${totals.taxPct}%)</td><td class="text-end tabular-nums">${formatRupiah(totals.taxAmt)}</td></tr>
                                    <tr class="border-top"><td class="fw-bold fs-6 pt-2">Total Tagihan</td><td class="text-end fw-bold fs-6 text-primary pt-2 tabular-nums">${formatRupiah(totals.total)}</td></tr>
                                </table>
                            </div>
                        </div>
                    </div>
                `;
            }

            if (window.bootstrap && window.bootstrap.Modal) {
                const modal = window.bootstrap.Modal.getOrCreateInstance(document.getElementById('preview-modal'));
                modal.show();
            }
        });
    }

    reindexRows();
    recalc();
});
