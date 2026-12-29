// JavaScript Murni (Vanilla JS) — Tanpa Bootstrap / jQuery
document.addEventListener('DOMContentLoaded', () => {
    // 1. Toggle Sidebar Mobile
    const btnMenu = document.getElementById('btn-menu');
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebar-overlay');

    if (btnMenu && sidebar && overlay) {
        btnMenu.addEventListener('click', () => {
            sidebar.classList.toggle('open');
            overlay.classList.toggle('show');
        });
        overlay.addEventListener('click', () => {
            sidebar.classList.remove('open');
            overlay.classList.remove('show');
        });
    }

    // 2. Konfirmasi otomatis untuk form dengan atribut data-confirm
    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (e) => {
            if (!confirm(form.getAttribute('data-confirm'))) {
                e.preventDefault();
            }
        });
    });

    // 3. Logika Form Buat Invoice (tambah item, hitung otomatis, preview modal)
    const tbody = document.getElementById('items-body');
    if (!tbody) return;

    const btnTambah  = document.getElementById('btn-tambah-item');
    const inputDisk  = document.getElementById('discount_percent');
    const inputPajak = document.getElementById('tax_percent');
    const btnPreview = document.getElementById('btn-preview');
    const modal      = document.getElementById('preview-modal');
    const btnTutup   = document.getElementById('btn-tutup-modal');

    const formatRupiah = (angka) => {
        const n = Math.round(angka * 100) / 100;
        const bulat = Number.isInteger(n);
        return 'Rp ' + n.toLocaleString('id-ID', {
            minimumFractionDigits: bulat ? 0 : 2,
            maximumFractionDigits: 2,
        });
    };

    const hitungTotal = () => {
        let subtotal = 0;
        const rows = tbody.querySelectorAll('.item-row');

        rows.forEach((row) => {
            const qty   = parseFloat(row.querySelector('.item-qty').value) || 0;
            const harga = parseFloat(row.querySelector('.item-price').value) || 0;
            const sub   = Math.max(0, qty) * Math.max(0, harga);
            subtotal += sub;
            row.querySelector('.item-sub').textContent = formatRupiah(sub);

            const btnHapus = row.querySelector('.btn-hapus-item');
            btnHapus.disabled = rows.length === 1;
        });

        const diskPersen  = Math.min(100, Math.max(0, parseFloat(inputDisk.value) || 0));
        const diskNominal = subtotal * (diskPersen / 100);
        const dpp         = Math.max(0, subtotal - diskNominal);
        const pajakPersen = Math.min(100, Math.max(0, parseFloat(inputPajak.value) || 0));
        const pajakNom    = dpp * (pajakPersen / 100);
        const total       = dpp + pajakNom;

        document.getElementById('ringkas-subtotal').textContent = formatRupiah(subtotal);
        document.getElementById('ringkas-diskon-lbl').textContent = `Diskon (${diskPersen}%)`;
        document.getElementById('ringkas-diskon').textContent = '-' + formatRupiah(diskNominal);
        document.getElementById('ringkas-dpp').textContent = formatRupiah(dpp);
        document.getElementById('ringkas-pajak-lbl').textContent = `Pajak (${pajakPersen}%)`;
        document.getElementById('ringkas-pajak').textContent = formatRupiah(pajakNom);
        document.getElementById('ringkas-total').textContent = formatRupiah(total);

        return { subtotal, diskPersen, diskNominal, dpp, pajakPersen, pajakNom, total };
    };

    const reindex = () => {
        tbody.querySelectorAll('.item-row').forEach((row, i) => {
            row.querySelector('.item-name').name  = `items[${i}][item_name]`;
            row.querySelector('.item-desc').name  = `items[${i}][description]`;
            row.querySelector('.item-qty').name   = `items[${i}][quantity]`;
            row.querySelector('.item-price').name = `items[${i}][unit_price]`;
        });
    };

    const tambahBaris = () => {
        const tr = document.createElement('tr');
        tr.className = 'item-row';
        tr.innerHTML = `
            <td>
                <input type="text" class="input item-name mb-2" maxlength="150" placeholder="Nama produk / jasa" required>
                <input type="text" class="input item-desc" placeholder="Deskripsi singkat (opsional)">
            </td>
            <td style="width:100px;">
                <input type="number" step="0.01" min="0.01" class="input text-right item-qty" value="1" required>
            </td>
            <td style="width:160px;">
                <input type="number" step="0.01" min="0" class="input text-right item-price" placeholder="0" required>
            </td>
            <td class="text-right fw-bold item-sub" style="width:140px;">Rp 0</td>
            <td class="text-center" style="width:52px;">
                <button type="button" class="btn btn-sm btn-outline-danger btn-hapus-item" title="Hapus">&times;</button>
            </td>
        `;
        tbody.appendChild(tr);
        reindex();
        hitungTotal();
    };

    btnTambah.addEventListener('click', tambahBaris);

    tbody.addEventListener('click', (e) => {
        if (e.target.classList.contains('btn-hapus-item') && tbody.querySelectorAll('.item-row').length > 1) {
            e.target.closest('.item-row').remove();
            reindex();
            hitungTotal();
        }
    });

    tbody.addEventListener('input', (e) => {
        if (e.target.classList.contains('item-qty') || e.target.classList.contains('item-price')) {
            hitungTotal();
        }
    });

    inputDisk.addEventListener('input', hitungTotal);
    inputPajak.addEventListener('input', hitungTotal);

    document.querySelectorAll('[data-pajak]').forEach((btn) => {
        btn.addEventListener('click', () => {
            inputPajak.value = btn.getAttribute('data-pajak');
            hitungTotal();
        });
    });

    // Modal Live Preview
    const esc = (s) => {
        const d = document.createElement('div');
        d.textContent = s || '';
        return d.innerHTML;
    };

    if (btnPreview && modal) {
        btnPreview.addEventListener('click', () => {
            const h = hitungTotal();
            const sel = document.getElementById('customer_id');
            const namaKlien = sel.selectedIndex > 0 ? sel.options[sel.selectedIndex].text : 'Belum dipilih';
            const tglTerbit = document.getElementById('issue_date').value || '-';
            const tglTempo  = document.getElementById('due_date').value || '-';
            const catatan   = document.getElementById('notes').value || '';

            let baris = '';
            tbody.querySelectorAll('.item-row').forEach((row) => {
                const nm = row.querySelector('.item-name').value || '-';
                const qt = parseFloat(row.querySelector('.item-qty').value) || 0;
                const pr = parseFloat(row.querySelector('.item-price').value) || 0;
                baris += `<tr><td>${esc(nm)}</td><td class="text-right">${qt}</td><td class="text-right">${formatRupiah(pr)}</td><td class="text-right fw-bold">${formatRupiah(qt * pr)}</td></tr>`;
            });

            document.getElementById('preview-isi').innerHTML = `
                <div class="invoice-paper">
                    <div class="inv-head">
                        <div>
                            <strong style="font-size:16px;">${esc(window.NAMA_BISNIS || 'Bisnis Anda')}</strong>
                            <div class="small text-muted">Ditagihkan kepada: <strong>${esc(namaKlien)}</strong></div>
                        </div>
                        <div class="text-right">
                            <div style="font-size:20px;font-weight:700;color:#4f46e5;">INVOICE</div>
                            <div class="small text-muted">Terbit: ${esc(tglTerbit)} | JT: ${esc(tglTempo)}</div>
                        </div>
                    </div>
                    <div class="table-wrap mb-3">
                        <table class="table">
                            <thead><tr><th>Item</th><th class="text-right">Qty</th><th class="text-right">Harga</th><th class="text-right">Subtotal</th></tr></thead>
                            <tbody>${baris}</tbody>
                        </table>
                    </div>
                    <div class="summary-box">
                        <div class="summary-row"><span>Subtotal</span><span>${formatRupiah(h.subtotal)}</span></div>
                        <div class="summary-row"><span>Diskon (${h.diskPersen}%)</span><span class="text-danger">-${formatRupiah(h.diskNominal)}</span></div>
                        <div class="summary-row"><span>DPP</span><span>${formatRupiah(h.dpp)}</span></div>
                        <div class="summary-row"><span>Pajak (${h.pajakPersen}%)</span><span>${formatRupiah(h.pajakNom)}</span></div>
                        <div class="summary-row summary-total"><span>Total</span><span>${formatRupiah(h.total)}</span></div>
                    </div>
                    ${catatan ? `<p class="small text-muted mt-2"><strong>Catatan:</strong> ${esc(catatan)}</p>` : ''}
                </div>
            `;
            modal.classList.add('show');
        });

        btnTutup.addEventListener('click', () => modal.classList.remove('show'));
        modal.addEventListener('click', (e) => {
            if (e.target === modal) modal.classList.remove('show');
        });
    }

    reindex();
    hitungTotal();
});
