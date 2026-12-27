import releaseStudio from './release';
import Alpine from 'alpinejs';
import player from './player';
import wave from './wave';
import { audioPreview, uploader, processing } from './upload';
Alpine.data('releaseStudio', releaseStudio);
Alpine.data('audioPreview', audioPreview);
Alpine.data('wave', wave);
Alpine.data('uploader', uploader);
Alpine.data('processing', processing);
const token = document.querySelector('meta[name=csrf-token]').content;
let navigation;
const pending = new Set();
Alpine.data('neova', () => ({
    ...player(),
    user: Number(document.body.dataset.user),
    verified: document.body.dataset.verified === '1',
    liked: [],
    reposted: [],
    following: [],
    saved: [],
    counts: {},
    lists: [],
    notifications: [],
    unread: 0,
    menu: false,
    bells: false,
    mode: '',
    heading: '',
    toast: '',
    selected: null,
    loading: false,
    path: location.pathname,
    returnPath: location.pathname + location.search,
    search: { q: '', open: false, index: -1, items: [] },
    async init() {
        const key = 'neova-v1.' + (this.user || 'guest') + '.search';
        const search = this.search;
        search.remember = () => {
            try {
                if (search.q.trim())
                    localStorage.setItem(
                        key,
                        JSON.stringify(
                            [
                                ...new Set([
                                    search.q,
                                    ...JSON.parse(
                                        localStorage.getItem(key) || '[]',
                                    ),
                                ]),
                            ].slice(0, 6),
                        ),
                    );
            } catch {}
        };
        search.find = async () => {
            const q = search.q.trim();
            search.index = -1;
            try {
                const results = q
                    ? await this.api(
                          '/search/suggestions?q=' + encodeURIComponent(q),
                      )
                    : JSON.parse(localStorage.getItem(key) || '[]').map(
                          (title) => ({
                              title,
                              url: '/search?q=' + encodeURIComponent(title),
                          }),
                      );
                if (
                    search.q.trim() === q &&
                    document.activeElement?.type === 'search'
                ) {
                    search.items = results;
                    search.open = true;
                }
            } catch {
                this.notify('جستجو ناموفق بود.');
            }
        };
        search.move = (d) => {
            if (search.items.length)
                search.index =
                    (search.index + d + search.items.length) %
                    search.items.length;
        };
        search.submit = () => {
            search.remember();
            this.visit(
                search.items[search.index]?.url ||
                    '/search?q=' + encodeURIComponent(search.q),
            );
        };
        document.addEventListener('click', (e) => {
            const a = e.target.closest('a[href]');
            if (
                !a ||
                e.defaultPrevented ||
                e.button ||
                e.ctrlKey ||
                e.metaKey ||
                e.shiftKey ||
                e.altKey ||
                a.target ||
                a.download ||
                a.origin !== location.origin ||
                a.dataset.full !== undefined
            )
                return;
            e.preventDefault();
            this.visit(a.href);
        });
        window.addEventListener('popstate', () =>
            this.visit(location.href, false),
        );
        this.alerts();
        setInterval(() => {
            if (!document.hidden) this.alerts();
        }, 30000);
        const ids = this.loadPlayer();
        try {
            const { available, id, ...data } = await this.api(
                '/me?queue=' + ids,
            );
            if (Number(id) !== this.user) return location.reload();
            Object.assign(this, data);
            this.restore(available);
        } catch {
            this.notify('دریافت کتابخانه ناموفق بود.');
        }
    },
    async api(url, method = 'GET', body) {
        const res = await fetch(url, {
            method,
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': token,
            },
            body: body ? JSON.stringify(body) : undefined,
        });
        if (!res.ok) {
            if (res.status === 401) this.open('auth', 'ورود به نوا');
            if (res.status === 419)
                this.notify('نشست منقضی شده. صفحه را تازه کن.');
            throw new Error(String(res.status));
        }
        return res.json();
    },
    async visit(href, push = true) {
        this.close();
        navigation?.abort();
        const controller = (navigation = new AbortController());
        this.loading = true;
        try {
            const url = new URL(href, location.href);
            const res = await fetch(url, {
                signal: controller.signal,
                headers: { 'X-Neova': 'page' },
            });
            if (!res.ok) {
                location.assign(url);
                return;
            }
            const doc = new DOMParser().parseFromString(
                    await res.text(),
                    'text/html',
                ),
                content = doc.getElementById('content');
            if (controller.signal.aborted) return;
            if (
                !content ||
                doc.body.dataset.user !== document.body.dataset.user ||
                doc.body.dataset.verified !== document.body.dataset.verified ||
                doc.querySelector('meta[name=csrf-token]')?.content !== token
            ) {
                location.assign(res.url);
                return;
            }
            const dest = new URL(res.url);
            dest.hash = url.hash;
            if (push) history.pushState({}, '', dest);
            this.path = dest.pathname;
            this.returnPath = dest.pathname + dest.search;
            document.title = doc.title;
            const old = document.getElementById('content');
            Alpine.mutateDom(() => {
                Alpine.destroyTree(old);
                old.replaceWith(content);
                Alpine.initTree(content);
            });
            this.$nextTick(() => {
                if (dest.pathname.startsWith('/admin') || dest.pathname.startsWith('/metadata/'))
                    content.focus({ preventScroll: true });
                window.scrollTo(0, 0);
                if (dest.hash)
                    document
                        .getElementById(dest.hash.slice(1))
                        ?.scrollIntoView();
            });
        } catch (e) {
            if (!controller.signal.aborted) location.assign(href);
        } finally {
            if (controller === navigation) this.loading = false;
        }
    },
    fa: (n) => Number(n).toLocaleString('fa-IR'),
    date: (s) => new Date(s).toLocaleDateString('fa-IR'),
    relative(s) {
        let seconds = (new Date(s) - Date.now()) / 1000;
        for (const [unit, size] of [
            ['day', 86400],
            ['hour', 3600],
            ['minute', 60],
            ['second', 1],
        ])
            if (Math.abs(seconds) >= size || size === 1)
                return new Intl.RelativeTimeFormat('fa').format(
                    Math.round(seconds / size),
                    unit,
                );
    },
    open(mode, heading) {
        this.mode = mode;
        this.returnPath = location.pathname + location.search;
        this.heading = heading;
        this.$refs.modal.showModal();
    },
    close() {
        this.menu = this.bells = this.search.open = false;
        if (this.$refs.modal.open) this.$refs.modal.close();
        this.mode = '';
    },
    notify(text) {
        this.toast = text;
        clearTimeout(this.timer);
        this.timer = setTimeout(() => (this.toast = ''), 2800);
    },
    guard() {
        if (!this.user) {
            this.open('auth', 'ورود به نوا');
            return false;
        }
        if (!this.verified) {
            this.visit('/verify-email');
            return false;
        }
        return true;
    },
    async change(field, id, url, countKey) {
        if (!this.guard()) return;
        const requestKey = field + id;
        if (pending.has(requestKey)) return;
        pending.add(requestKey);
        const before = this[field].includes(id);
        const set = (on) =>
            (this[field] = on
                ? [...new Set([id, ...this[field]])]
                : this[field].filter((v) => v !== id));
        set(!before);
        try {
            const data = await this.api(url, before ? 'DELETE' : 'PUT');
            if (countKey) this.counts[countKey] = data.count;
            this.close();
        } catch {
            set(before);
            this.notify('تغییر ذخیره نشد. دوباره تلاش کن.');
        } finally {
            pending.delete(requestKey);
        }
    },
    follow(id) {
        return this.change('following', id, '/users/' + id + '/follow');
    },
    react(kind, t) {
        if (t.private) return this.notify('آهنگ خصوصی است.');
        return this.change(
            kind === 'like' ? 'liked' : 'reposted',
            t.id,
            t.url + '/' + kind,
            kind + t.id,
        );
    },
    saveList(id, url) {
        return this.change('saved', id, url + '/save');
    },
    options(t) {
        this.selected = t;
        this.open('options', t.title);
    },
    createList(t = null) {
        if (this.guard()) {
            this.selected = t;
            this.open('create', 'ساخت مجموعه');
        }
    },
    async addTo(p) {
        try {
            await this.api(
                '/playlists/' +
                    p.slug +
                    '/tracks/' +
                    this.selected.url.split('/').pop(),
                'PUT',
            );
            this.close();
            this.notify('به مجموعه اضافه شد.');
        } catch {
            this.close();
            this.notify(
                'افزودن به این مجموعه ممکن نیست. مالکیت آهنگ را بررسی کن.',
            );
        }
    },
    async order(el, i, d) {
        const ids = this.collection(el).map((t) => t.id);
        ids.splice(i + d, 0, ids.splice(i, 1)[0]);
        try {
            await this.api(location.pathname + '/order', 'PATCH', { ids });
            await this.visit(location.href, false);
        } catch {
            this.notify('تغییر ترتیب انجام نشد.');
        }
    },
    async share(t, at = false) {
        const url =
            location.origin +
            t.url +
            (at
                ? '?t=' +
                  Math.floor(t.id === this.current?.id ? this.elapsed : 0)
                : '');
        this.close();
        try {
            await navigator.clipboard.writeText(url);
            this.notify('پیوند کپی شد.');
        } catch {
            prompt('پیوند', url);
        }
    },
    report(type, id) {
        if (!this.guard()) return;
        this.target = { target_type: type, target_id: id };
        this.open('report', 'گزارش تخلف');
    },
    async sendReport(form) {
        try {
            await this.api('/reports', 'POST', {
                ...this.target,
                reason:
                    form.elements.kind.value +
                    ' · ' +
                    form.elements.description.value,
            });
            form.reset();
            this.close();
            this.notify('گزارش ثبت شد.');
        } catch {
            this.close();
            this.notify('گزارش ثبت نشد.');
        }
    },
    async alerts() {
        if (!this.user) return;
        try {
            const data = await this.api('/notifications/recent');
            this.unread = data.unread;
            this.notifications = data.items;
        } catch {
            this.bells = false;
        }
    },
    async read(id) {
        try {
            await this.api('/notifications/read', 'PATCH', { id });
            await this.alerts();
        } catch {
            this.notify('دوباره تلاش کن.');
        }
    },
}));
Alpine.data('carousel', () => ({
    back: false,
    more: false,
    init() {
        this.$nextTick(() => this.update());
    },
    update() {
        const list = this.$refs.list;
        this.back = Math.abs(list.scrollLeft) > 2;
        this.more =
            Math.abs(list.scrollLeft) + list.clientWidth < list.scrollWidth - 2;
    },
    slide(direction) {
        this.$refs.list.scrollBy({
            left: -direction * this.$refs.list.clientWidth * 0.85,
            behavior: 'smooth',
        });
    },
}));
Alpine.start();
