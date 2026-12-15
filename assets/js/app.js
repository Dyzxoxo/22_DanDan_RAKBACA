/**
 * RakBaca - interaksi & validasi sisi klien.
 */
document.addEventListener('DOMContentLoaded', () => {

    /* ---------- 1. Validasi form (Bootstrap + aturan khusus) ---------- */
    const rules = {
        // ISBN: 10 atau 13 digit angka (boleh diakhiri X untuk ISBN-10)
        isbn: (v) => /^(\d{13}|\d{9}[\dXx])$/.test(v) || 'ISBN harus 10 atau 13 digit angka.',
        // Telepon: 10-15 digit, boleh diawali +
        phone: (v) => v === '' || /^\+?\d{10,15}$/.test(v) || 'Nomor telepon harus 10–15 digit angka.',
        // Username: huruf kecil, angka, underscore
        username: (v) => /^[a-z0-9_]{4,30}$/.test(v) || 'Username 4–30 karakter: huruf kecil, angka, atau _.',
    };

    function validateCustom(form) {
        // aturan berbasis atribut data-rule
        form.querySelectorAll('[data-rule]').forEach((input) => {
            const result = rules[input.dataset.rule](input.value.trim());
            input.setCustomValidity(result === true ? '' : result);
            setFeedback(input);
        });

        // batas kembali >= tanggal pinjam
        const pinjam = form.querySelector('[name="tanggal_pinjam"]');
        const batas = form.querySelector('[name="batas_kembali"]');
        if (pinjam && batas && pinjam.value && batas.value) {
            batas.setCustomValidity(batas.value < pinjam.value ? 'Batas kembali tidak boleh sebelum tanggal pinjam.' : '');
            setFeedback(batas);
        }

        // konfirmasi password
        const pass = form.querySelector('[name="password"]');
        const conf = form.querySelector('[name="password_confirm"]');
        if (pass && conf) {
            conf.setCustomValidity(conf.value !== pass.value ? 'Konfirmasi password tidak sama.' : '');
            setFeedback(conf);
        }

        // stok total tidak boleh kurang dari jumlah yang sedang dipinjam
        const stok = form.querySelector('[name="stok_total"]');
        if (stok && stok.dataset.min) {
            const min = parseInt(stok.dataset.min, 10);
            stok.setCustomValidity(parseInt(stok.value || '0', 10) < min
                ? `Stok minimal ${min} karena ${min} eksemplar sedang dipinjam.` : '');
            setFeedback(stok);
        }
    }

    // tulis pesan error ke elemen .invalid-feedback terdekat
    function setFeedback(input) {
        const fb = input.parentElement.querySelector('.invalid-feedback');
        if (fb && input.validationMessage) fb.textContent = input.validationMessage;
    }

    document.querySelectorAll('form.needs-validation').forEach((form) => {
        form.addEventListener('submit', (ev) => {
            validateCustom(form);
            if (!form.checkValidity()) {
                ev.preventDefault();
                ev.stopPropagation();
                const firstInvalid = form.querySelector(':invalid');
                if (firstInvalid) firstInvalid.focus();
            }
            form.classList.add('was-validated');
        });
        // validasi ulang secara langsung saat pengguna mengetik
        form.addEventListener('input', () => {
            if (form.classList.contains('was-validated')) validateCustom(form);
        });
    });

    /* ---------- 2. Modal konfirmasi untuk aksi hapus / kembalikan ---------- */
    const modalEl = document.getElementById('confirmModal');
    if (modalEl) {
        const modal = new bootstrap.Modal(modalEl);
        let pendingForm = null;
        document.querySelectorAll('form[data-confirm]').forEach((form) => {
            form.addEventListener('submit', (ev) => {
                if (form.dataset.confirmed === '1') return;
                ev.preventDefault();
                pendingForm = form;
                document.getElementById('confirmMessage').textContent = form.dataset.confirm;
                modal.show();
            });
        });
        document.getElementById('confirmYes').addEventListener('click', () => {
            if (pendingForm) {
                pendingForm.dataset.confirmed = '1';
                pendingForm.submit();
            }
        });
    }

    /* ---------- 3. Filter otomatis saat pilihan diubah ---------- */
    document.querySelectorAll('[data-autosubmit]').forEach((el) => {
        el.addEventListener('change', () => el.form.submit());
    });

    /* ---------- 4. Form peminjaman: batas kembali otomatis & info stok ---------- */
    const tglPinjam = document.querySelector('[name="tanggal_pinjam"]');
    const tglBatas = document.querySelector('[name="batas_kembali"]');
    if (tglPinjam && tglBatas && tglBatas.dataset.lama) {
        tglPinjam.addEventListener('change', () => {
            if (!tglPinjam.value) return;
            const d = new Date(tglPinjam.value + 'T00:00:00');
            d.setDate(d.getDate() + parseInt(tglBatas.dataset.lama, 10));
            const pad = (n) => String(n).padStart(2, '0');
            tglBatas.value = `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
        });
    }

    const selBuku = document.querySelector('select[name="buku_id"]');
    const infoStok = document.getElementById('infoStok');
    if (selBuku && infoStok) {
        const showStok = () => {
            const opt = selBuku.selectedOptions[0];
            if (!opt || !opt.dataset.stok) { infoStok.textContent = ''; return; }
            const stok = parseInt(opt.dataset.stok, 10);
            infoStok.className = 'form-text ' + (stok > 0 ? 'text-success' : 'text-danger');
            infoStok.textContent = stok > 0 ? `Tersedia ${stok} eksemplar.` : 'Stok habis, buku tidak dapat dipinjam.';
        };
        selBuku.addEventListener('change', showStok);
        showStok();
    }

    /* ---------- 5. Tampilkan / sembunyikan password ---------- */
    document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const input = document.getElementById(btn.dataset.togglePassword);
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.innerHTML = show ? '<i class="bi bi-eye-slash"></i>' : '<i class="bi bi-eye"></i>';
        });
    });

    /* ---------- 6. Alert hilang otomatis ---------- */
    document.querySelectorAll('.alert-dismissible').forEach((al) => {
        setTimeout(() => bootstrap.Alert.getOrCreateInstance(al).close(), 5000);
    });

    /* ---------- 7. Hitung karakter pada textarea ---------- */
    document.querySelectorAll('textarea[maxlength]').forEach((ta) => {
        const counter = document.createElement('div');
        counter.className = 'form-text text-end';
        ta.after(counter);
        const update = () => (counter.textContent = `${ta.value.length}/${ta.maxLength}`);
        ta.addEventListener('input', update);
        update();
    });
});
