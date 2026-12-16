// KANTIN UTY - JS keranjang/pesanan (basic, no framework)
(function () {
  var cart = []; // {nama_menu, harga, qty}

  function rupiah(n) {
    return 'Rp ' + Number(n).toLocaleString('id-ID');
  }

  function findItem(nama) {
    for (var i = 0; i < cart.length; i++) {
      if (cart[i].nama_menu === nama) return cart[i];
    }
    return null;
  }

  function total() {
    var t = 0;
    for (var i = 0; i < cart.length; i++) t += cart[i].harga * cart[i].qty;
    return t;
  }

  function render() {
    var list = document.getElementById('cart-items');
    var totalEl = document.getElementById('cart-total');
    var countEl = document.getElementById('cart-count');
    if (!list) return;

    if (cart.length === 0) {
      list.innerHTML = '<p class="cart-empty">Belum ada pesanan.</p>';
    } else {
      var html = '';
      for (var i = 0; i < cart.length; i++) {
        var it = cart[i];
        html += '<div class="cart-item">' +
          '<div class="cart-item-info">' +
            '<div class="cart-item-name">' + escapeHtml(it.nama_menu) + '</div>' +
            '<div class="cart-item-price">' + rupiah(it.harga) + '</div>' +
          '</div>' +
          '<div class="qty-control">' +
            '<button type="button" class="qty-btn" data-action="dec" data-name="' + escapeAttr(it.nama_menu) + '">-</button>' +
            '<span class="qty-num">' + it.qty + '</span>' +
            '<button type="button" class="qty-btn" data-action="inc" data-name="' + escapeAttr(it.nama_menu) + '">+</button>' +
          '</div>' +
        '</div>';
      }
      list.innerHTML = html;
    }
    if (totalEl) totalEl.textContent = rupiah(total());
    if (countEl) countEl.textContent = String(cart.length);
  }

  function escapeHtml(s) {
    return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
  }
  function escapeAttr(s) {
    return escapeHtml(s).replace(/'/g, '&#39;');
  }

  function addToCart(nama, harga, qty) {
    var it = findItem(nama);
    if (it) { it.qty += qty; }
    else { cart.push({nama_menu: nama, harga: Number(harga), qty: Number(qty)}); }
    render();
  }

  function changeQty(nama, delta) {
    var it = findItem(nama);
    if (!it) return;
    it.qty += delta;
    if (it.qty <= 0) {
      cart = cart.filter(function (x) { return x.nama_menu !== nama; });
    }
    render();
  }

  // --- modal ---
  var modal = document.getElementById('order-modal');
  var modalNama = document.getElementById('modal-nama');
  var modalHarga = document.getElementById('modal-harga');
  var modalQty = document.getElementById('modal-qty');
  var modalMenuName = '';
  var modalMenuPrice = 0;

  function openModal(nama, harga) {
    modalMenuName = nama;
    modalMenuPrice = Number(harga);
    if (modalNama) modalNama.textContent = nama;
    if (modalHarga) modalHarga.textContent = rupiah(harga);
    if (modalQty) modalQty.value = 1;
    if (modal) modal.classList.add('is-open');
  }
  function closeModal() {
    if (modal) modal.classList.remove('is-open');
  }

  // click handlers
  document.addEventListener('click', function (e) {
    var t = e.target;

    // tombol "Pesan" pada kartu menu
    if (t.classList && t.classList.contains('btn-pesan')) {
      var card = t.closest('.menu-card');
      var nama = card ? card.getAttribute('data-nama') : t.getAttribute('data-nama');
      var harga = card ? card.getAttribute('data-harga') : t.getAttribute('data-harga');
      openModal(nama, harga);
      return;
    }

    // modal close
    if (t.id === 'modal-cancel' || t.id === 'modal-close' || t.classList.contains('modal-backdrop')) {
      closeModal();
      return;
    }

    // qty in modal
    if (t.id === 'modal-qty-minus') {
      var v = parseInt(modalQty.value || '1', 10); if (v > 1) modalQty.value = v - 1; return;
    }
    if (t.id === 'modal-qty-plus') {
      var v2 = parseInt(modalQty.value || '1', 10); if (v2 < 99) modalQty.value = v2 + 1; return;
    }

    // tambah ke keranjang dari modal
    if (t.id === 'modal-add') {
      var qty = parseInt(modalQty.value || '1', 10);
      if (isNaN(qty) || qty < 1) qty = 1;
      addToCart(modalMenuName, modalMenuPrice, qty);
      closeModal();
      return;
    }

    // qty di keranjang
    if (t.classList && t.classList.contains('qty-btn')) {
      var action = t.getAttribute('data-action');
      var name = t.getAttribute('data-name');
      if (action === 'inc') changeQty(name, 1);
      if (action === 'dec') changeQty(name, -1);
      return;
    }

    // kirim pesanan
    if (t.id === 'btn-kirim') {
      kirimPesanan();
      return;
    }
  });

  function kirimPesanan() {
    var namaInput = document.getElementById('nama-pemesan');
    var status = document.getElementById('order-status');
    var nama = namaInput ? namaInput.value.trim() : '';

    if (nama.length < 2) {
      showStatus('Nama pemesan wajib diisi (min 2 karakter).', 'err');
      if (namaInput) namaInput.focus();
      return;
    }
    if (cart.length === 0) {
      showStatus('Pesanan masih kosong. Tambahkan menu dulu.', 'err');
      return;
    }

    var btn = document.getElementById('btn-kirim');
    if (btn) { btn.disabled = true; btn.textContent = 'Mengirim...'; }
    showStatus('Mengirim pesanan...', 'info');

    fetch('api/simpan_pesanan.php', {
      method: 'POST',
      headers: {'Content-Type': 'application/json'},
      body: JSON.stringify({nama_pemesan: nama, items: cart})
    })
    .then(function (r) { return r.json(); })
    .then(function (res) {
      if (res && res.ok) {
        showStatus('Pesanan berhasil disimpan. ID pesanan: #' + res.id + ' (Total: ' + rupiah(res.total) + ')', 'ok');
        cart = [];
        render();
        if (namaInput) namaInput.value = '';
        loadRiwayat();
      } else {
        showStatus('Gagal: ' + (res && res.error ? res.error : 'Terjadi kesalahan.'), 'err');
      }
    })
    .catch(function () {
      showStatus('Gagal menghubungi server. Pastikan Apache & MySQL aktif.', 'err');
    })
    .finally(function () {
      if (btn) { btn.disabled = false; btn.textContent = 'Kirim Pesanan'; }
    });
  }

  function showStatus(msg, type) {
    var el = document.getElementById('order-status');
    if (!el) return;
    el.className = 'order-status ' + (type || '');
    el.textContent = msg;
  }

  // --- riwayat pesanan ---
  function loadRiwayat() {
    var wrap = document.getElementById('riwayat-list');
    if (!wrap) return;
    fetch('api/list_pesanan.php?limit=10')
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (!res || !res.ok) { wrap.innerHTML = '<p class="cart-empty">Gagal memuat pesanan.</p>'; return; }
        var list = res.pesanan || [];
        if (list.length === 0) { wrap.innerHTML = '<p class="cart-empty">Belum ada pesanan masuk.</p>'; return; }
        var html = '';
        for (var i = 0; i < list.length; i++) {
          var p = list[i];
          html += '<div class="riwayat-card">' +
            '<div class="riwayat-head">' +
              '<strong>#' + p.id + ' - ' + escapeHtml(p.nama_pemesan) + '</strong>' +
              '<span class="riwayat-total">' + rupiah(p.total) + '</span>' +
            '</div>' +
            '<div class="riwayat-meta">' + escapeHtml(p.tanggal) + '</div>' +
            '<ul class="riwayat-items">';
          var items = p.items || [];
          for (var j = 0; j < items.length; j++) {
            var it = items[j];
            html += '<li>' + escapeHtml(it.nama_menu) + ' x' + it.qty + ' <span class="muted">(' + rupiah(it.subtotal) + ')</span></li>';
          }
          html += '</ul></div>';
        }
        wrap.innerHTML = html;
      })
      .catch(function () { wrap.innerHTML = '<p class="cart-empty">Gagal memuat pesanan.</p>'; });
  }

  // init
  render();
  loadRiwayat();
  window.loadRiwayatPesanan = loadRiwayat;
})();
