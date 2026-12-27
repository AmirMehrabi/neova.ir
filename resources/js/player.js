const audio = document.querySelector('#sound');
const key = 'neova-v1.' + (document.body.dataset.user || 'guest');
const saved = () => {
    try {
        return JSON.parse(localStorage.getItem(key)) || {};
    } catch {
        return {};
    }
};
const unique = (items) =>
    Array.from(new Map(items.map((t) => [t.id, t])).values());
let lastTime = 0,
    lastWall = 0,
    total = 0,
    session = '',
    counted = false,
    lastSave = 0;
export default function player() {
    return {
        current: null,
        queue: [],
        recent: [],
        playing: false,
        volume: 70,
        shuffle: false,
        repeat: 0,
        elapsed: 0,
        waiting: false,
        positions: {},
        time(s) {
            let n = Math.floor(s || 0);
            return [Math.floor(n / 60), n % 60]
                .map((x) => String(x).padStart(2, '0'))
                .join(':');
        },
        song(el) {
            return JSON.parse(el.closest('[data-song]').dataset.song);
        },
        collection(el) {
            return unique(
                Array.from(
                    el
                        .closest('[data-list]')
                        ?.querySelectorAll('[data-song]') || [],
                    (e) => this.song(e),
                ),
            );
        },
        playCard(el) {
            const t = this.song(el);
            if (this.current?.id === t.id) {
                if (
                    !this.playing &&
                    location.pathname === t.url &&
                    new URLSearchParams(location.search).has('t') &&
                    !session
                )
                    this.seekTo(
                        Number(new URLSearchParams(location.search).get('t')) ||
                            0,
                    );
                return this.toggle();
            }
            const at =
                location.pathname === t.url
                    ? Number(new URLSearchParams(location.search).get('t'))
                    : 0;
            this.start(t, this.collection(el), at || undefined);
        },
        playList(el, random = false) {
            const list = this.collection(el);
            this.shuffle = random;
            this.start(
                list[random ? Math.floor(Math.random() * list.length) : 0],
                list,
                0,
            );
        },
        loadPlayer() {
            const state = saved();
            this.setVolume(state.volume ?? 70, false);
            this.shuffle = !!state.shuffle;
            this.repeat = state.repeat || 0;
            audio.onplaying = () => {
                this.waiting = false;
                this.playing = true;
                session ??= crypto.randomUUID();
                lastTime = audio.currentTime;
                lastWall = performance.now();
                if (this.current) {
                    this.recent = unique([this.current, ...this.recent]).slice(
                        0,
                        20,
                    );
                    this.progress();
                }
            };
            audio.onwaiting = () => (this.waiting = true);
            audio.onpause = () => {
                this.playing = false;
                this.waiting = false;
                this.progress();
            };
            audio.onseeking = () => {
                lastWall = 0;
            };
            audio.onerror = () => {
                if (audio.hasAttribute('src')) {
                    this.waiting = false;
                    this.playing = false;
                    this.notify('این آهنگ در دسترس نیست.');
                }
            };
            audio.ontimeupdate = () => {
                if (!this.current) return;
                this.elapsed = audio.currentTime;
                const now = performance.now(),
                    delta = this.elapsed - lastTime;
                if (!audio.seeking && lastWall && delta > 0 && delta < 1.6)
                    total += Math.min(delta, (now - lastWall) / 1000);
                lastWall = now;
                lastTime = this.elapsed;
                if (
                    !counted &&
                    total >= Math.min(30, this.current.duration * 0.8)
                ) {
                    counted = true;
                    this.api(this.current.url + '/plays', 'POST', {
                        session_key: session,
                        listened_ms: Math.ceil(total * 1000),
                    }).catch(() => {});
                }
                if (this.playing && now - lastSave > 5000) {
                    this.progress();
                    lastSave = now;
                }
            };
            audio.onended = () => {
                if (this.repeat === 1) this.start(this.current, [], 0);
                else this.step(1, true);
            };
            window.addEventListener('pagehide', () => {
                if (this.playing) this.progress();
                else if (this.current) this.persist();
            });
            if ('mediaSession' in navigator) {
                for (const [action, handler] of Object.entries({
                    play: () => this.resume(),
                    pause: () => audio.pause(),
                    nexttrack: () => this.step(1),
                    previoustrack: () => this.step(-1),
                })) {
                    try {
                        navigator.mediaSession.setActionHandler(
                            action,
                            handler,
                        );
                    } catch {}
                }
            }
            return [...(state.queue || []), ...(state.recent || [])].join(',');
        },
        restore(items) {
            if (this.current) return;
            const state = saved(),
                lookup = (id) => items.find((t) => t.id === id);
            this.queue = (state.queue || []).map(lookup).filter(Boolean);
            this.recent = (state.recent || []).map(lookup).filter(Boolean);
            const t = lookup(state.current);
            if (t) this.start(t, [], state.elapsed, false);
        },
        persist() {
            try {
                localStorage.setItem(
                    key,
                    JSON.stringify({
                        queue: this.queue.map((t) => t.id),
                        recent: this.recent.map((t) => t.id),
                        current: this.current?.id,
                        elapsed: this.elapsed,
                        shuffle: this.shuffle,
                        volume: this.volume,
                        repeat: this.repeat,
                    }),
                );
            } catch {}
        },
        forget() {
            this.stop();
            localStorage.removeItem(key);
            localStorage.removeItem(key + '.search');
        },
        progress() {
            if (!this.current || !session) return;
            this.persist();
            const position = Math.min(
                Math.round(this.elapsed * 1000),
                Math.floor(this.current.duration * 1000),
            );
            this.positions[this.current.id] = position;
            if (this.user)
                this.api(this.current.url + '/progress', 'PUT', {
                    position,
                }).catch(() => {});
        },
        start(track, list = [], at, play = true) {
            if (!track) return;
            if (this.playing) this.progress();
            if (list.length) this.queue = unique(list);
            if (!this.queue.some((t) => t.id === track.id))
                this.queue.push(track);
            this.current = track;
            this.waiting = play;
            total = 0;
            lastTime = 0;
            lastWall = 0;
            counted = false;
            session = play ? crypto.randomUUID() : null;
            const resume = (this.positions[track.id] || 0) / 1000;
            this.elapsed = Math.max(
                0,
                Math.min(
                    track.duration,
                    at ?? (resume < track.duration - 2 ? resume : 0),
                ),
            );
            audio.src = track.url + '/stream';
            audio.currentTime = this.elapsed;
            if ('mediaSession' in navigator && 'MediaMetadata' in window)
                navigator.mediaSession.metadata = new MediaMetadata({
                    title: track.title,
                    artist: track.artist,
                    artwork: [{ src: track.cover }],
                });
            this.persist();
            if (play) this.resume();
        },
        async resume() {
            try {
                await audio.play();
            } catch (e) {
                if (e.name !== 'AbortError') {
                    this.waiting = false;
                    this.notify('پخش انجام نشد. دوباره تلاش کن.');
                }
            }
        },
        toggle() {
            if (!this.current) return;
            if (audio.paused) this.resume();
            else audio.pause();
        },
        step(d, auto = false) {
            const n = this.queue.length;
            if (!n) return;
            let i = this.queue.findIndex((t) => t.id === this.current.id);
            if (auto && i === n - 1 && !this.repeat && !this.shuffle) {
                this.seekTo(0);
                this.progress();
                return;
            }
            const j =
                this.shuffle && n > 1
                    ? 1 + Math.floor(Math.random() * (n - 1))
                    : d;
            this.start(this.queue[(i + j + n) % n], [], 0);
        },
        seekTo(t) {
            if (this.current) {
                lastWall = 0;
                audio.currentTime = Math.max(
                    0,
                    Math.min(t, this.current.duration),
                );
                this.elapsed = audio.currentTime;
            }
        },
        setVolume(n, persist = true) {
            this.volume = Math.min(100, Math.max(0, n));
            audio.volume = this.volume / 100;
            if (persist) this.persist();
        },
        mute() {
            if (this.volume) this.beforeMute = this.volume;
            this.setVolume(this.volume ? 0 : this.beforeMute || 70);
        },
        stop() {
            audio.pause();
            session = '';
            audio.removeAttribute('src');
            audio.load();
            this.current = null;
            this.playing = false;
            this.queue = [];
            this.elapsed = 0;
            this.persist();
        },
        enqueue(t, next = false) {
            if (!this.current) this.start(t, [t], 0, false);
            else if (t.id !== this.current.id) {
                this.queue = this.queue.filter((x) => x.id !== t.id);
                this.queue.splice(
                    next
                        ? this.queue.findIndex(
                              (x) => x.id === this.current.id,
                          ) + 1
                        : this.queue.length,
                    0,
                    t,
                );
            }
            this.persist();
            this.close();
            this.notify('آهنگ در صف پخش است');
        },
        move(i, d) {
            const t = this.queue.splice(i, 1)[0];
            this.queue.splice(i + d, 0, t);
            this.persist();
        },
        remove(i) {
            const [t] = this.queue.splice(i, 1);
            if (!this.queue.length) {
                this.stop();
                this.close();
            } else if (t.id === this.current.id)
                this.start(
                    this.queue[i % this.queue.length],
                    [],
                    0,
                    this.playing,
                );
            this.persist();
        },
        shortcut(e) {
            if (e.key === 'Escape') {
                this.close();
                return;
            }
            if (
                !this.current ||
                this.mode ||
                e.defaultPrevented ||
                e.metaKey ||
                e.ctrlKey ||
                e.altKey ||
                e.target.closest(
                    'input,textarea,select,[contenteditable],button,summary,[role=slider]',
                )
            )
                return;
            const handlers = {
                ' ': () => this.toggle(),
                arrowright: () =>
                    e.shiftKey ? this.step(1) : this.seekTo(this.elapsed + 5),
                arrowleft: () =>
                    e.shiftKey ? this.step(-1) : this.seekTo(this.elapsed - 5),
                arrowup: () => this.setVolume(this.volume + 5),
                arrowdown: () => this.setVolume(this.volume - 5),
                m: () => this.mute(),
                l: () => this.react('like', this.current),
            };
            const fn = handlers[e.key.toLowerCase()];
            if (fn) {
                e.preventDefault();
                fn();
            }
        },
    };
}
