import './bootstrap';

/**
 * Menu cepat (Ctrl/Cmd + K): lompat ke halaman mana pun dengan keyboard.
 * Daftar halaman dikirim dari server sesuai peran pengguna.
 */
document.addEventListener('alpine:init', () => {
    window.Alpine.data('palette', (items) => ({
        items,
        open: false,
        q: '',
        cursor: 0,
        get results() {
            const q = this.q.trim().toLowerCase();
            const list = q
                ? this.items.filter((i) => (i.label + ' ' + i.group).toLowerCase().includes(q))
                : this.items;
            if (this.cursor >= list.length) this.cursor = Math.max(list.length - 1, 0);
            return list;
        },
        onKey(e) {
            if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
                e.preventDefault();
                this.open ? this.hide() : this.show();
            }
        },
        show() {
            this.open = true;
            this.q = '';
            this.cursor = 0;
            this.$nextTick(() => this.$refs.q.focus());
        },
        hide() {
            this.open = false;
        },
        move(step) {
            const n = this.results.length;
            if (n) this.cursor = (this.cursor + step + n) % n;
        },
        go() {
            const item = this.results[this.cursor];
            if (item) window.location.href = item.url;
        },
    }));
});
