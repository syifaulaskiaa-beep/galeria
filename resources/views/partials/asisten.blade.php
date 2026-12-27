<style>
#ga-btn{position:fixed;right:18px;bottom:18px;z-index:60;background:#7a1d2e;color:#fff;border:0;border-radius:999px;padding:14px 20px;font-weight:700;cursor:pointer;box-shadow:0 6px 20px #0004}
#ga-box{position:fixed;right:18px;bottom:80px;z-index:60;width:min(370px,calc(100vw - 36px));height:min(520px,75vh);background:#fdf6f0;color:#2b1a1a;border:1px solid #c9a15c;border-radius:18px;display:flex;flex-direction:column;overflow:hidden;box-shadow:0 12px 40px #0005}
#ga-box[hidden]{display:none}
#ga-log{flex:1;overflow:auto;padding:12px;font-size:14px}
#ga-log p{margin:0 0 8px;padding:8px 12px;border-radius:12px;background:#fff;white-space:pre-wrap}
#ga-log p.me{background:#7a1d2e;color:#fff;margin-left:40px}
#ga-log a{text-decoration:underline;font-weight:700}
#ga-chips{display:flex;flex-wrap:wrap;gap:6px;padding:0 12px}
#ga-chips button,#ga-form label{border:1px solid #7a1d2e;border-radius:999px;padding:4px 10px;font-size:12px;background:#fff;color:#7a1d2e;cursor:pointer}
#ga-form{display:flex;gap:6px;padding:12px;align-items:center}
#ga-text{flex:1;min-width:0;border:1px solid #ddc;border-radius:999px;padding:8px 12px;background:#fff;color:#222}
#ga-send{background:#7a1d2e;color:#fff;border:0;border-radius:999px;padding:8px 14px;cursor:pointer}
#ga-menu,#ga-new{background:none;border:0;color:#fff;font-size:17px;cursor:pointer}
#ga-list{flex:1;overflow:auto;padding:8px 12px;font-size:14px}
#ga-list[hidden],#ga-log[hidden]{display:none}
#ga-list div{display:flex;gap:8px;border-bottom:1px solid #eadfd4}
#ga-list button{background:none;border:0;padding:10px 0;text-align:left;cursor:pointer;color:#2b1a1a}
#ga-list button:first-child{flex:1}
</style>
@php($peran = auth()->user()->role ?? 'tamu')
@php($saran = [
    'artist' => ['Saran judul dan harga karyaku', 'Tips foto karya', 'Bagaimana bagi hasilnya?'],
    'curator' => ['Apa saja kriteria kurasi?', 'Bantu tulis alasan penolakan', 'Ide tema sesi lelang'],
    'admin' => ['Buat draf pengumuman lelang', 'Jelaskan alur pembayaran', 'Ide promosi galeri'],
][$peran] ?? ['Bagaimana cara menawar?', 'Rekomendasikan karya di bawah Rp 5 juta', 'Strategi menawar'])
<button id="ga-btn" type="button">✨ Tanya AI</button>
<div id="ga-box" hidden>
    <div style="background:#7a1d2e;color:#fff;padding:12px;font-weight:700;display:flex;justify-content:space-between"><span><button id="ga-menu" type="button" title="Riwayat chat">☰</button> <button id="ga-new" type="button" title="Chat baru">＋</button> Asisten AI</span><button id="ga-close" type="button" aria-label="Tutup" style="background:none;border:0;color:#fff;font-size:18px;cursor:pointer">✕</button></div>
    <div id="ga-list" hidden></div>
    <div id="ga-log" aria-live="polite"><p>Halo! Tanya apa saja soal karya dan lelang. Kamu juga bisa kirim foto untuk mencari karya yang mirip.</p></div>
    <div id="ga-chips">@foreach($saran as $s)<button type="button">{{ $s }}</button>@endforeach</div>
    <form id="ga-form">
        <label id="ga-mic" title="Bicara">🎤</label>
        <label id="ga-voice" title="Bacakan jawaban">🔇</label>
        <label>📷<input id="ga-photo" type="file" accept="image/*" hidden></label>
        <input id="ga-text" maxlength="500" placeholder="Tulis pertanyaan..." autocomplete="off">
        <button id="ga-send">Kirim</button>
    </form>
</div>
<script>
(() => {
    const el = (id) => document.getElementById(id), history = [];
    let speak = false;
    const key = 'ga-{{ auth()->id() ?? 'tamu' }}';
    let saved = [], id = Date.now(), chats = [];
    try { const d = JSON.parse(localStorage.getItem(key)); chats = d.chats || []; id = d.id || id; } catch (e) {}
    const write = () => { try { localStorage.setItem(key, JSON.stringify({ chats: chats.slice(0, 30), id })); sessionStorage.setItem(key + '-open', el('ga-box').hidden ? '' : '1'); } catch (e) {} };
    const store = () => {
        if (saved.length) {
            const first = saved.find((m) => m[1] === 'me') || saved[0];
            const chat = { id, title: first[0].replace('📷 ', '').slice(0, 40), saved: saved.slice(-30), history: history.slice(-6) };
            const i = chats.findIndex((c) => c.id === id);
            if (i < 0) chats.unshift(chat); else chats[i] = chat;
        }
        write();
    };
    const add = (text, cls, temp) => {
        if (!temp) saved.push([text, cls || '']);
        const p = document.createElement('p');
        if (cls) p.className = cls;
        text.split(/(\/lot\/\d+)/).forEach((t, i) => {
            if (i % 2) { const a = document.createElement('a'); a.href = t; a.textContent = 'lihat karya'; p.append(a); }
            else p.append(t);
        });
        el('ga-log').append(p); el('ga-log').scrollTop = el('ga-log').scrollHeight;
        return p;
    };
    const shrink = async (file) => {
        const img = await createImageBitmap(file), k = Math.min(1, 768 / Math.max(img.width, img.height)), c = document.createElement('canvas');
        c.width = Math.round(img.width * k); c.height = Math.round(img.height * k);
        c.getContext('2d').drawImage(img, 0, 0, c.width, c.height);
        return c.toDataURL('image/jpeg', 0.8).split(',')[1];
    };
    const send = async (message) => {
        const file = el('ga-photo').files[0];
        if (!message && file) message = 'Jelaskan foto ini dan carikan karya yang mirip.';
        if (!message || el('ga-send').disabled) return;
        el('ga-send').disabled = true; el('ga-text').value = '';
        add(file ? '📷 ' + message : message, 'me');
        const wait = add('AI sedang mengetik...', '', true);
        try {
            const photo = file ? await shrink(file) : null;
            const m = location.pathname.match(/^\/lot\/(\d+)/);
            const res = await fetch("{{ route('assistant', [], false) }}", {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                body: JSON.stringify({ message, photo, lot_id: m ? m[1] : null, history: history.slice(-6) })
            });
            const data = await res.json();
            if (!res.ok) throw new Error(data.error || data.message);
            wait.remove(); add(data.reply);
            if (speak && window.speechSynthesis) {
                const u = new SpeechSynthesisUtterance(data.reply.replace(/\/lot\/\d+/g, ''));
                u.lang = 'id-ID'; speechSynthesis.cancel(); speechSynthesis.speak(u);
            }
            history.push({ role: 'user', text: message }, { role: 'model', text: data.reply.slice(0, 2000) });
            store();
        } catch (err) { wait.textContent = 'Gagal: ' + err.message; }
        el('ga-photo').value = ''; el('ga-send').disabled = false;
    };
    el('ga-voice').onclick = () => { speak = !speak; el('ga-voice').textContent = speak ? '🔊' : '🔇'; if (!speak && window.speechSynthesis) speechSynthesis.cancel(); };
    el('ga-mic').onclick = () => {
        const SR = window.SpeechRecognition || window.webkitSpeechRecognition;
        if (!SR) { add('Browser ini belum mendukung suara. Coba di Chrome.'); return; }
        const r = new SR(); r.lang = 'id-ID';
        el('ga-mic').textContent = '🔴';
        r.onresult = (e) => send(e.results[0][0].transcript);
        r.onerror = () => add('Suara tidak terbaca. Izinkan mikrofon lalu coba lagi.');
        r.onend = () => { el('ga-mic').textContent = '🎤'; };
        r.start();
    };
    el('ga-btn').onclick = () => { el('ga-box').hidden = !el('ga-box').hidden; store(); };
    el('ga-close').onclick = () => { el('ga-box').hidden = true; store(); };
    const open = (chat) => {
        while (el('ga-log').children.length > 1) el('ga-log').lastChild.remove();
        saved = []; history.length = 0; id = chat ? chat.id : Date.now();
        if (chat) { chat.saved.forEach(([t, c]) => add(t, c)); history.push(...chat.history); }
        el('ga-list').hidden = true; el('ga-log').hidden = false; write();
    };
    const button = (text, fn) => {
        const b = document.createElement('button');
        b.type = 'button'; b.textContent = text; b.onclick = fn;
        return b;
    };
    const list = () => {
        el('ga-list').replaceChildren(...chats.map((c) => {
            const row = document.createElement('div');
            row.append(button(c.title, () => open(c)), button('🗑', () => {
                if (el('ga-send').disabled) return;
                chats = chats.filter((x) => x !== c);
                if (c.id === id) open();
                write(); list(); el('ga-list').hidden = false; el('ga-log').hidden = true;
            }));
            return row;
        }));
        if (!chats.length) el('ga-list').textContent = 'Belum ada riwayat.';
    };
    el('ga-menu').onclick = () => { if (el('ga-send').disabled) return; list(); el('ga-list').hidden = !el('ga-list').hidden; el('ga-log').hidden = !el('ga-list').hidden; };
    el('ga-new').onclick = () => { if (!el('ga-send').disabled) open(); };
    window.gaLog = (title, text) => {
        if (el('ga-send').disabled) return;
        open(); add(title, 'me'); add(text); store();
    };
    open(chats.find((c) => c.id === id));
    try { el('ga-box').hidden = !sessionStorage.getItem(key + '-open'); } catch (e) {}

    // Panel AI untuk halaman sesi lelang dan admin
    const panel = (before, buttons, run) => {
        const box = document.createElement('div'), out = document.createElement('p');
        box.style.cssText = 'max-width:80rem;margin:16px auto;padding:16px;border:1px solid #c9a15c;border-radius:16px;background:#fff;color:#2b1a1a';
        out.style.cssText = 'white-space:pre-wrap;margin-top:8px';
        buttons.forEach(([label, task]) => {
            const b = document.createElement('button');
            b.type = 'button'; b.className = 'g-btn'; b.style.marginRight = '8px'; b.textContent = label;
            b.onclick = async () => {
                b.disabled = true; out.textContent = 'AI sedang bekerja...';
                try { out.textContent = await run(task); window.gaLog(b.textContent, out.textContent); } catch (err) { out.textContent = 'Gagal: ' + err.message; }
                b.disabled = false;
            };
            box.append(b);
        });
        const head = document.createElement('p'), copy = document.createElement('button');
        head.textContent = '✨ Asisten AI: pilih yang mau dibuat'; head.style.cssText = 'font-weight:700;margin-bottom:8px';
        copy.type = 'button'; copy.textContent = '📋 Salin hasil'; copy.style.cssText = 'text-decoration:underline;margin-top:8px;cursor:pointer';
        copy.onclick = () => navigator.clipboard.writeText(out.textContent).then(() => { copy.textContent = '✔ Tersalin'; });
        box.prepend(head); box.append(out, copy); before.parentNode.insertBefore(box, before);
    };
    const post = async (url, body) => {
        const res = await fetch(url, { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' }, body: JSON.stringify(body) });
        const d = await res.json();
        if (!res.ok) throw new Error(d.error || d.message);
        return d;
    };
    const title = el('title'), path = location.pathname;
    if (path === '/kurator/sesi' && title) {
        panel(title.form, [['🤖 Susun sesi dengan AI', 'sesi']], async () => {
            const d = await post('/ai/sesi', { theme: title.value });
            title.value = d.title; el('description').value = d.description;
            return 'Judul dan deskripsi terisi. Karya yang disarankan: ' + (d.picks || 'belum ada karya yang menunggu lot') + '. Atur jadwalnya, lalu simpan.';
        });
    }
    const main = document.querySelector('main');
    if (path.startsWith('/admin') && main && main.firstElementChild) {
        const isi = document.querySelector('.g-page');
        panel(isi ? isi.firstElementChild : main.firstElementChild, [['📝 Catatan laporan', 'laporan'], ['📣 Draf pengumuman', 'pengumuman'], ['✅ Perlu ditindak', 'tindakan']], async (task) => (await post('/ai/admin', { task })).text);
    }
    el('ga-form').onsubmit = (e) => { e.preventDefault(); send(el('ga-text').value.trim()); };
    el('ga-photo').onchange = () => send(el('ga-text').value.trim());
    el('ga-chips').onclick = (e) => { if (e.target.tagName === 'BUTTON') send(e.target.textContent); };
})();
</script>
