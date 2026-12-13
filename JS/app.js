/* =========================================================
 *  KANTIN UTY - interaksi UI
 * ========================================================= */

(function () {
    'use strict';

    const rupiah = (angka) =>
        new Intl.NumberFormat('id-ID', {
            style: 'currency',
            currency: 'IDR',
            maximumFractionDigits: 0,
        }).format(Number(angka) || 0).replace(/\s/g, ' ');

    /* ---------- Navigasi utama (mobile) ---------- */
    const navToggle = document.querySelector('.nav-toggle');
    const navMenu = document.getElementById('navMenu');

    if (navToggle && navMenu) {
        navToggle.addEventListener('click', () => {
            const open = navMenu.classList.toggle('is-open');
            navToggle.setAttribute('aria-expanded', String(open));
        });
    }

    /* ---------- Dropdown kantin ---------- */
    const dropdown = document.querySelector('.nav-dropdown');
    if (dropdown) {
        const button = dropdown.querySelector('.nav-dropbtn');

        button?.addEventListener('click', (e) => {
            e.preventDefault();
            const open = dropdown.classList.toggle('is-open');
            button.setAttribute('aria-expanded', String(open));
        });

        document.addEventListener('click', (e) => {
            if (!dropdown.contains(e.target)) {
                dropdown.classList.remove('is-open');
                button?.setAttribute('aria-expanded', 'false');
            }
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                dropdown.classList.remove('is-open');
                button?.setAttribute('aria-expanded', 'false');
            }
        });

        /* Tombol "Pilih Kantin" membuka dropdown kantin di navbar */
        document.querySelectorAll('[data-open-kantin]').forEach((trigger) => {
            trigger.addEventListener('click', (event) => {
                event.preventDefault();
                event.stopPropagation();
                navMenu?.classList.add('is-open');
                navToggle?.setAttribute('aria-expanded', 'true');
                dropdown.classList.add('is-open');
                button?.setAttribute('aria-expanded', 'true');
                document.querySelector('.site-header')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
            });
        });
    }

    /* ---------- Flash message ---------- */
    document.querySelectorAll('.flash').forEach((flash) => {
        const close = flash.querySelector('.flash-close');
        close?.addEventListener('click', () => flash.remove());

        setTimeout(() => {
            flash.classList.add('is-hiding');
            setTimeout(() => flash.remove(), 350);
        }, 7000);
    });

    /* ---------- Stepper jumlah ---------- */
    document.querySelectorAll('.qty-stepper').forEach((stepper) => {
        const input = stepper.querySelector('input[data-qty]');
        if (!input) {
            return;
        }

        stepper.querySelectorAll('[data-step]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const step = Number(btn.dataset.step) || 0;
                const min = Number(input.min) || 1;
                const max = Number(input.max) || 9999;
                const value = (Number(input.value) || min) + step;
                input.value = Math.min(Math.max(value, min), Math.max(min, max));
            });
        });

        input.addEventListener('change', () => {
            const min = Number(input.min) || 1;
            const max = Number(input.max) || 9999;
            input.value = Math.min(Math.max(Number(input.value) || min, min), Math.max(min, max));
        });
    });

    /* ---------- Form menu: varian, harga, stok ---------- */
    const updateMenuForm = (form) => {
        const checked = form.querySelector('input[name="varian_id"]:checked');
        if (!checked) {
            return;
        }

        const harga = checked.dataset.harga;
        const stok = Number(checked.dataset.stok) || 0;

        const priceEl = form.querySelector('.js-price');
        if (priceEl && harga !== undefined) {
            priceEl.textContent = rupiah(harga);
        }

        const stockEl = form.querySelector('.js-stock');
        if (stockEl) {
            stockEl.textContent = String(stok);
        }

        const qty = form.querySelector('input[data-qty]');
        if (qty) {
            qty.max = String(Math.max(1, stok));
            if (Number(qty.value) > stok) {
                qty.value = String(Math.max(1, stok));
            }
        }

        const addBtn = form.querySelector('.btn-add');
        if (addBtn) {
            addBtn.disabled = stok < 1;
            addBtn.textContent = stok < 1 ? 'Habis' : 'Tambah';
        }
    };

    document.querySelectorAll('form[data-menu-form]').forEach((form) => {
        form.querySelectorAll('input[name="varian_id"]').forEach((radio) => {
            radio.addEventListener('change', () => updateMenuForm(form));
        });
        updateMenuForm(form);
    });

    /* ---------- Preview foto menu (admin) ---------- */
    const photoInput = document.querySelector('[data-photo-input]');
    const photoPreview = document.querySelector('[data-photo-preview]');

    if (photoInput && photoPreview) {
        photoInput.addEventListener('change', () => {
            const file = photoInput.files && photoInput.files[0];
            if (!file) {
                return;
            }

            if (file.size > 2 * 1024 * 1024) {
                alert('Ukuran foto maksimal 2 MB.');
                photoInput.value = '';
                return;
            }

            const url = URL.createObjectURL(file);
            photoPreview.style.backgroundImage = `url("${url}")`;
            photoPreview.classList.remove('is-placeholder');
            photoPreview.classList.add('has-photo');
            photoPreview.textContent = '';
        });
    }

    /* ---------- Toggle varian berdasarkan kategori (admin) ---------- */
    const kategoriSelect = document.querySelector('[data-kategori-select]');

    if (kategoriSelect) {
        const syncKategori = () => {
            document.querySelectorAll('[data-kategori-group]').forEach((group) => {
                const show = group.dataset.kategoriGroup === kategoriSelect.value;
                group.hidden = !show;

                group.querySelectorAll('input').forEach((input) => {
                    input.disabled = !show;
                });
            });
        };

        kategoriSelect.addEventListener('change', syncKategori);
        syncKategori();
    }

    /* ---------- Konfirmasi form ---------- */
    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (e) => {
            if (!window.confirm(form.dataset.confirm || 'Lanjutkan?')) {
                e.preventDefault();
            }
        });
    });

    /* ---------- Toggle password ---------- */
    document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const input = document.getElementById(btn.dataset.togglePassword);
            if (!input) {
                return;
            }

            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.textContent = show ? 'Sembunyikan' : 'Lihat';
        });
    });

    /* ---------- Admin sidebar (mobile) ---------- */
    const adminToggle = document.querySelector('.admin-menu-toggle');
    const adminOverlay = document.querySelector('[data-admin-overlay]');

    const closeAdminNav = () => {
        document.body.classList.remove('admin-nav-open');
        adminToggle?.setAttribute('aria-expanded', 'false');
    };

    adminToggle?.addEventListener('click', () => {
        const open = document.body.classList.toggle('admin-nav-open');
        adminToggle.setAttribute('aria-expanded', String(open));
    });

    adminOverlay?.addEventListener('click', closeAdminNav);

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            closeAdminNav();
        }
    });

    /* ---------- Checkout: sembunyikan nomor meja saat takeaway ---------- */
    const tipeRadios = document.querySelectorAll('#tipePesanan input[name="tipe"]');
    const mejaField = document.getElementById('mejaField');

    if (tipeRadios.length && mejaField) {
        const syncTipe = () => {
            const tipe = document.querySelector('#tipePesanan input[name="tipe"]:checked');
            const takeaway = tipe && tipe.value === 'takeaway';
            mejaField.hidden = Boolean(takeaway);
        };

        tipeRadios.forEach((radio) => radio.addEventListener('change', syncTipe));
        syncTipe();
    }
})();
