@if(auth()->check() && auth()->user()->hasRole('super_admin'))
<div
    id="sf-ai-floating"
    x-data="{
        open: false,
        input: '',
        loading: false,
        messages: [
            { role: 'assistant', text: 'Halo! Tanya apa saja tentang data **background favorit**, **paket terlaris**, **pendapatan**, **booking**, **jam ramai**, **stok**, **aset**, atau **PO**.' }
        ],
        formatText(t) {
            const esc = String(t || '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
            return esc.replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>').replace(/\n/g, '<br>');
        },
        async send(customText = null) {
            const q = String(customText ?? this.input).trim();
            if (!q || this.loading) return;
            this.messages.push({ role: 'user', text: q });
            this.input = '';
            this.loading = true;
            this.$nextTick(() => { if (this.$refs.box) this.$refs.box.scrollTop = this.$refs.box.scrollHeight; });
            try {
                const res = await fetch('/api/admin/ai-chat', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || ''
                    },
                    body: JSON.stringify({ question: q })
                });
                const data = await res.json();
                this.messages.push({ role: 'assistant', text: data.answer || 'Maaf, tidak ada respons.' });
            } catch (e) {
                this.messages.push({ role: 'assistant', text: 'Gagal menghubungi server. Coba lagi.' });
            } finally {
                this.loading = false;
                this.$nextTick(() => { if (this.$refs.box) this.$refs.box.scrollTop = this.$refs.box.scrollHeight; });
            }
        }
    }"
    style="position:fixed;right:20px;bottom:20px;z-index:9999;font-family:inherit;"
>
    {{-- Panel Chat Popup --}}
    <div
        x-show="open"
        x-transition
        x-cloak
        style="width:360px;max-width:calc(100vw - 32px);height:480px;max-height:calc(100vh - 100px);margin-bottom:12px;border-radius:16px;overflow:hidden;box-shadow:0 20px 50px rgba(0,0,0,0.28);display:flex;flex-direction:column;background:#ffffff;border:1px solid #e5e7eb;"
    >
        <div style="flex-shrink:0;background:#1759CA;color:#fff;padding:12px 16px;display:flex;align-items:center;justify-content:space-between;">
            <div>
                <div style="font-size:14px;font-weight:700;">Asisten AI Snap Fun</div>
                <div style="font-size:11px;opacity:0.85;">Data live • Khusus Super Admin</div>
            </div>
            <button type="button" @click="open = false" style="background:rgba(255,255,255,0.2);border:0;color:#fff;width:28px;height:28px;border-radius:99px;cursor:pointer;font-size:16px;line-height:1;">&times;</button>
        </div>

        <div style="flex-shrink:0;padding:8px 10px;display:flex;flex-wrap:wrap;gap:6px;background:#f8fafc;border-bottom:1px solid #e5e7eb;">
            <button type="button" @click="send('Background favorit apa?')" style="font-size:11px;padding:4px 8px;border-radius:99px;border:1px solid #cbd5e1;background:#fff;color:#1e293b;cursor:pointer;">BG Favorit</button>
            <button type="button" @click="send('Pendapatan bulan ini?')" style="font-size:11px;padding:4px 8px;border-radius:99px;border:1px solid #cbd5e1;background:#fff;color:#1e293b;cursor:pointer;">Pendapatan</button>
            <button type="button" @click="send('Booking hari ini & paket terlaris?')" style="font-size:11px;padding:4px 8px;border-radius:99px;border:1px solid #cbd5e1;background:#fff;color:#1e293b;cursor:pointer;">Booking</button>
            <button type="button" @click="send('Jam paling ramai?')" style="font-size:11px;padding:4px 8px;border-radius:99px;border:1px solid #cbd5e1;background:#fff;color:#1e293b;cursor:pointer;">Jam Ramai</button>
            <button type="button" @click="send('Stok menipis?')" style="font-size:11px;padding:4px 8px;border-radius:99px;border:1px solid #cbd5e1;background:#fff;color:#1e293b;cursor:pointer;">Stok</button>
        </div>

        <div x-ref="box" style="flex:1 1 0%;min-height:0;overflow-y:auto;overscroll-behavior:contain;-webkit-overflow-scrolling:touch;padding:12px;display:flex;flex-direction:column;gap:10px;background:#ffffff;">
            <template x-for="(m, idx) in messages" :key="idx">
                <div :style="m.role === 'user' ? 'display:flex;justify-content:flex-end;' : 'display:flex;justify-content:flex-start;'">
                    <div
                        :style="m.role === 'user'
                            ? 'background:#1759CA;color:#fff;padding:8px 12px;border-radius:14px 14px 4px 14px;font-size:13px;max-width:85%;line-height:1.45;'
                            : 'background:#f1f5f9;color:#0f172a;padding:8px 12px;border-radius:14px 14px 14px 4px;font-size:13px;max-width:90%;line-height:1.45;'"
                        x-html="formatText(m.text)"
                    ></div>
                </div>
            </template>
            <div x-show="loading" style="font-size:12px;color:#64748b;">Membaca data live...</div>
        </div>

        <form @submit.prevent="send()" style="flex-shrink:0;padding:10px;border-top:1px solid #e5e7eb;display:flex;gap:8px;background:#fff;">
            <input
                type="text"
                x-model="input"
                placeholder="Tanya apa saja..."
                style="flex:1;padding:8px 12px;border-radius:10px;border:1px solid #cbd5e1;font-size:13px;color:#0f172a;outline:none;"
            >
            <button type="submit" :disabled="loading" style="background:#1759CA;color:#fff;border:0;border-radius:10px;padding:0 14px;font-size:13px;font-weight:600;cursor:pointer;">Kirim</button>
        </form>
    </div>

    {{-- Floating Trigger Button di Pojok Kanan Bawah --}}
    <button
        type="button"
        @click="open = !open"
        style="margin-left:auto;display:flex;align-items:center;gap:8px;background:#1759CA;color:#fff;border:0;border-radius:999px;padding:12px 18px;font-size:13px;font-weight:700;box-shadow:0 10px 25px rgba(23,89,202,0.45);cursor:pointer;"
    >
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 3l1.9 5.8a2 2 0 0 0 1.3 1.3L21 12l-5.8 1.9a2 2 0 0 0-1.3 1.3L12 21l-1.9-5.8a2 2 0 0 0-1.3-1.3L3 12l5.8-1.9a2 2 0 0 0 1.3-1.3L12 3z"/></svg>
        <span x-text="open ? 'Tutup AI' : 'Asisten AI'"></span>
    </button>
</div>
@endif
