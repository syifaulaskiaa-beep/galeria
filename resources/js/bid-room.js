// Ruang lelang: memperbarui harga, hitung mundur, dan riwayat tawaran setiap 2 detik.
const rp = (n) => 'Rp ' + Number(n).toLocaleString('id-ID');
const root = document.getElementById('bid-room');

if (root) {
    const $ = (s) => root.querySelector(s);
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    let offset = 0;      // selisih jam server dan jam peramban
    let closesAt = null;
    let state = null;

    const fmtTime = (s) => {
        s = Math.max(0, s);
        const m = String(Math.floor(s / 60)).padStart(2, '0');
        return `${m}:${String(Math.floor(s % 60)).padStart(2, '0')}`;
    };

    const render = (d) => {
        state = d;
        offset = new Date(d.server_now).getTime() - Date.now();
        closesAt = new Date(d.closes_at).getTime();

        const text = (sel, value) => { const el = $(sel); if (el) el.textContent = value; };
        text('[data-price]', rp(d.current_price));
        text('[data-min]', rp(d.minimum_bid));
        text('[data-leader]', d.leading_paddle ? `Paddle #${d.leading_paddle}` : 'Belum ada tawaran');
        text('[data-reserve]', d.reserve_met ? 'Harga cadangan tercapai' : 'Harga cadangan belum tercapai');
        $('[data-reserve]').className = d.reserve_met ? 'text-sm font-semibold g-ok' : 'text-sm g-muted';
        text('[data-ext]', d.extended_count ? `Diperpanjang ${d.extended_count}x (anti-sniping)` : '');
        $('[data-you]').classList.toggle('hidden', !d.you_leading);
        const amount = $('[name=amount]');
        if (amount && document.activeElement !== amount) amount.value = d.minimum_bid;
        text('[data-myauto]', d.my_auto_max ? `Auto-bid Anda aktif sampai ${rp(d.my_auto_max)}` : '');

        $('[data-bids]').innerHTML = d.bids.length
            ? d.bids.map((b) => `<li class="g-bid-row"><span>Paddle #${b.paddle ?? '-'} ${b.auto ? '<em class="g-muted">(auto)</em>' : ''}</span><span><b>${rp(b.amount)}</b> <span class="g-muted">${b.at}</span></span></li>`).join('')
            : '<li class="g-muted py-2 text-sm">Belum ada tawaran.</li>';

        if (!d.open) {
            root.querySelectorAll('form button').forEach((b) => (b.disabled = true));
            const label = { sold: 'Terjual', unsold: 'Tidak terjual', pending: 'Belum dibuka' }[d.status] ?? 'Ditutup';
            $('[data-status]').textContent = d.status === 'sold' ? `${label} seharga ${rp(d.final_price)}` : label;
        } else {
            $('[data-status]').textContent = 'Sedang berlangsung';
        }
    };

    const tick = () => {
        if (!closesAt || !state?.open) return;
        const left = (closesAt - (Date.now() + offset)) / 1000;
        const el = $('[data-countdown]');
        el.textContent = fmtTime(left);
        el.classList.toggle('g-bad', left <= 120);
    };

    const poll = async () => {
        try {
            const r = await fetch(root.dataset.stateUrl, { headers: { Accept: 'application/json' } });
            if (r.ok) render(await r.json());
        } catch (e) { /* jaringan putus; coba lagi pada putaran berikut */ }
    };

    root.querySelectorAll('form[data-ajax]').forEach((form) => {
        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            const msg = $('[data-msg]');
            msg.textContent = '';
            const res = await fetch(form.action, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrf, Accept: 'application/json' },
                body: new FormData(form),
            });
            const data = await res.json().catch(() => ({ ok: false, message: 'Terjadi kesalahan.' }));
            msg.textContent = data.message || Object.values(data.errors ?? {}).flat()[0] || 'Gagal.';
            msg.className = 'mt-3 text-sm font-semibold ' + (res.ok ? 'g-ok' : 'g-bad');
            poll();
        });
    });

    render(JSON.parse(root.dataset.initial));
    setInterval(tick, 250);
    setInterval(poll, 2000);
}
