<div
    x-data="{
        editMode: false,
        fullHidden: localStorage.getItem('sf_sidebar_full_hidden') === '1',
        hiddenItems: JSON.parse(localStorage.getItem('sf_hidden_nav_items') || '[]'),
        init() {
            this.$nextTick(() => {
                this.applyVisibility();
                this.applyFullHidden();
            });
            document.addEventListener('livewire:navigated', () => {
                this.$nextTick(() => {
                    this.applyVisibility();
                    this.applyFullHidden();
                });
            });
        },
        toggleEditMode() {
            this.editMode = !this.editMode;
            this.applyVisibility();
        },
        toggleFullHidden() {
            this.fullHidden = !this.fullHidden;
            localStorage.setItem('sf_sidebar_full_hidden', this.fullHidden ? '1' : '0');
            this.applyFullHidden();
        },
        applyFullHidden() {
            const sidebar = document.querySelector('.fi-main-sidebar');
            const floatBtn = document.getElementById('sf-unhide-sidebar-float');
            if (!sidebar) return;
            if (this.fullHidden) {
                sidebar.style.display = 'none';
                if (floatBtn) floatBtn.style.display = 'inline-flex';
            } else {
                sidebar.style.display = '';
                if (floatBtn) floatBtn.style.display = 'none';
            }
        },
        isHidden(key) {
            return this.hiddenItems.includes(key);
        },
        toggleItem(key) {
            if (this.isHidden(key)) {
                this.hiddenItems = this.hiddenItems.filter(k => k !== key);
            } else {
                this.hiddenItems.push(key);
            }
            localStorage.setItem('sf_hidden_nav_items', JSON.stringify(this.hiddenItems));
            this.applyVisibility();
        },
        unhideAll() {
            this.hiddenItems = [];
            localStorage.setItem('sf_hidden_nav_items', '[]');
            this.applyVisibility();
        },
        applyVisibility() {
            const self = this;
            const nav = document.querySelector('.fi-sidebar-nav');
            if (!nav) return;

            nav.querySelectorAll('.fi-sidebar-item').forEach((li) => {
                const labelEl = li.querySelector('.fi-sidebar-item-label');
                if (!labelEl) return;
                const key = (labelEl.textContent || '').trim();
                if (!key) return;

                li.style.position = 'relative';
                const hidden = self.isHidden(key);

                let btn = li.querySelector('.sf-item-toggle-btn');
                if (self.editMode) {
                    li.style.display = '';
                    li.style.opacity = hidden ? '0.45' : '1';

                    if (!btn) {
                        btn = document.createElement('button');
                        btn.type = 'button';
                        btn.className = 'sf-item-toggle-btn';
                        btn.addEventListener('click', (e) => {
                            e.preventDefault();
                            e.stopPropagation();
                            self.toggleItem(key);
                        });
                        li.appendChild(btn);
                    }

                    btn.textContent = hidden ? 'Unhide' : 'Hide';
                    btn.setAttribute('title', hidden ? 'Tampilkan kembali menu ini' : 'Sembunyikan menu ini');
                    btn.style.cssText = hidden
                        ? 'position:absolute;right:6px;top:50%;transform:translateY(-50%);z-index:20;padding:2px 8px;font-size:11px;font-weight:700;border-radius:6px;border:1px solid #16a34a;background:#dcfce7;color:#15803d;cursor:pointer;line-height:1.4;'
                        : 'position:absolute;right:6px;top:50%;transform:translateY(-50%);z-index:20;padding:2px 8px;font-size:11px;font-weight:600;border-radius:6px;border:1px solid #d1d5db;background:#f3f4f6;color:#374151;cursor:pointer;line-height:1.4;';
                } else {
                    if (btn) {
                        btn.remove();
                    }
                    li.style.opacity = '';
                    li.style.display = hidden ? 'none' : '';
                }
            });

            nav.querySelectorAll('.fi-sidebar-group').forEach((group) => {
                if (self.editMode) {
                    group.style.display = '';
                    return;
                }
                const items = Array.from(group.querySelectorAll('.fi-sidebar-item'));
                if (!items.length) return;
                const anyVisible = items.some((item) => item.style.display !== 'none');
                group.style.display = anyVisible ? '' : 'none';
            });
        }
    }"
    x-show="$store.sidebar.isOpen"
    class="mt-auto pt-4 border-t border-gray-200 dark:border-white/10"
>
    <div class="flex flex-col gap-2">
        <div class="flex items-center justify-between gap-1.5">
            <button
                type="button"
                x-on:click="toggleEditMode()"
                class="flex-1 inline-flex items-center justify-center gap-1.5 rounded-lg px-2.5 py-1.5 text-xs font-semibold transition"
                x-bind:style="editMode
                    ? 'background:#1759CA;color:#ffffff;border:1px solid #1759CA;'
                    : 'background:rgba(107,114,128,0.12);color:inherit;border:1px solid rgba(156,163,175,0.3);'"
            >
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" style="width:15px;height:15px;flex-shrink:0;">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                </svg>
                <span x-text="editMode ? 'Selesai Atur Menu' : 'Hide / Unhide Menu'"></span>
                <template x-if="hiddenItems.length > 0 && !editMode">
                    <span
                        style="background:#d97706;color:#fff;font-size:10px;font-weight:700;padding:1px 6px;border-radius:999px;"
                        x-text="hiddenItems.length"
                    ></span>
                </template>
            </button>

            <button
                type="button"
                x-on:click="toggleFullHidden()"
                title="Sembunyikan seluruh panel menu samping (Full Hide)"
                style="background:rgba(107,114,128,0.12);color:inherit;border:1px solid rgba(156,163,175,0.3);padding:6px 8px;border-radius:8px;font-size:11px;font-weight:600;cursor:pointer;"
            >
                Hide Panel
            </button>
        </div>

        <template x-if="hiddenItems.length > 0">
            <button
                type="button"
                x-on:click="unhideAll()"
                style="width:100%;text-align:center;font-size:11px;font-weight:600;color:#0284c7;background:transparent;border:0;cursor:pointer;padding:2px 0;"
            >
                Unhide Semua Menu (<span x-text="hiddenItems.length"></span> tersembunyi)
            </button>
        </template>
    </div>

    <template x-teleport="body">
        <button
            id="sf-unhide-sidebar-float"
            type="button"
            x-on:click="toggleFullHidden()"
            style="display:none;position:fixed;left:12px;bottom:16px;z-index:50;align-items:center;gap:6px;background:#1759CA;color:#fff;border:0;border-radius:999px;padding:8px 14px;font-size:12px;font-weight:700;box-shadow:0 4px 12px rgba(0,0,0,0.25);cursor:pointer;"
        >
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" style="width:16px;height:16px;">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
            </svg>
            <span>Unhide Menu</span>
        </button>
    </template>
</div>
