const base = '/studio/releases';
const headers = () => ({
    Accept: 'application/json',
    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
});

async function post(url, data) {
    const form = data instanceof FormData;
    const response = await fetch(url, {
        method: 'POST',
        headers: form
            ? headers()
            : { ...headers(), 'Content-Type': 'application/json' },
        body: form ? data : JSON.stringify(data),
    });
    const result = await response.json();
    if (!response.ok)
        throw new Error(
            Object.values(result.errors || {})
                .flat()
                .join(' ') ||
                result.message ||
                'اطلاعات و مجوز انتشار را بررسی کنید.',
        );
    return result;
}

const fields = [
    'id',
    'title',
    'filename',
    'artist',
    'album',
    'albumArtist',
    'date',
    'composer',
    'copyright',
    'number',
    'disc',
    'genre',
    'genre_id',
    'description',
    'tags',
    'coverId',
    'credits',
];

function common(values) {
    const counts = new Map();
    for (const value of values.filter(Boolean))
        counts.set(value, (counts.get(value) || 0) + 1);
    return [...counts].sort((a, b) => b[1] - a[1])[0]?.[0] || '';
}

export default function releaseStudio(config) {
    let creating,
        timer,
        polling,
        serial = 0,
        closed = false;
    let saving = Promise.resolve();
    const transfers = new Map();
    const saved = config.payload || {};
    const fileUrl = (id, kind) =>
        id ? base + '/' + config.id + '/files/' + id + '/' + kind : '';
    const original = (file, index) => ({
        key: ++serial,
        file,
        filename: file.name,
        title: file.name.replace(/\.[^.]+$/, ''),
        number: index + 1,
        disc: 1,
        genre_id: '',
        credits: [],
        dirty: {},
        sent: 0,
        stage: 'waiting',
        status: 'در صف',
        cover: '',
        coverId: null,
        id: null,
    });
    const persisted =
        saved.rows ||
        config.files
            .filter((f) => f.metadata)
            .map((f) => ({
                ...f.metadata,
                id: f.id,
                coverId: f.cover ? f.id : null,
            }));
    const rows = persisted.flatMap((data, index) => {
        const file = config.files.find((f) => f.id === Number(data.id));
        if (!file) return [];
        file.url = fileUrl(file.id, 'audio');
        return [
            {
                ...original(file, index),
                ...data,
                number: data.number || index + 1,
                credits: data.credits || [],
                info: file.metadata,
                seconds: file.metadata.seconds,
                duplicate: file.metadata.duplicate,
                cover: fileUrl(data.coverId, 'cover'),
                sent: file.size,
                stage: 'ready',
                status: file.failed
                    ? 'پردازش ناموفق'
                    : file.duration_ms
                      ? 'پردازش شد'
                      : 'آماده',
            },
        ];
    });
    const { rows: ignored, ...details } = saved;
    return {
        rows,
        state: config.state,
        artistQuery: '',
        reviewing: config.review,
        details: {
            format: config.format,
            contribution: false,
            artist_id: '',
            title: '',
            date: '',
            coverId: null,
            existing: null,
            ...config.album,
            ...details,
        },
        dirty: {},
        rights: false,
        reason: '',
        error: '',
        notice: '',
        busy: false,
        artworkBusy: 0,
        speed: 0,
        lastSample: 0,
        bytes: 0,
        dragging: null,
        defaultGenre: '',
        init() {
            if (this.state === 'processing') this.poll();
            if (saved.rows)
                this.dirty = {
                    title: true,
                    date: true,
                    coverId: true,
                    order: true,
                    artist_id: true,
                };
        },
        destroy() {
            closed = true;
            clearTimeout(timer);
            clearTimeout(polling);
            for (const xhr of transfers.values()) xhr.abort();
        },
        get editable() {
            return config.editable && this.state !== 'processing';
        },
        get artistUrl() {
            const artist = config.artists.find(
                (a) => a.id === Number(this.details.artist_id),
            );
            return artist ? '/artists/' + artist.slug : '';
        },
        get active() {
            return this.rows.some((r) =>
                ['waiting', 'sending'].includes(r.stage),
            );
        },
        get complete() {
            return (
                this.rows.length &&
                !this.artworkBusy &&
                this.rows.every((r) => r.id)
            );
        },
        get total() {
            return this.rows.reduce((n, r) => n + r.file.size, 0);
        },
        get sent() {
            return this.rows.reduce((n, r) => n + r.sent, 0);
        },
        get percent() {
            return Math.floor((this.sent * 100) / (this.total || 1));
        },
        get cover() {
            return fileUrl(this.details.coverId, 'cover');
        },
        mb(n) {
            return (n / 1048576).toFixed(2);
        },
        async session() {
            if (!config.id) {
                creating ||= post(base, {}).finally(() => (creating = null));
                config.id = (await creating).id;
                if (!closed)
                    history.replaceState(null, '', base + '/' + config.id);
            }
            return base + '/' + config.id;
        },
        add(files, index = null) {
            if (!files.length || !this.editable || this.reviewing || this.busy)
                return;
            if (index === null && this.rows.length + files.length > 30) {
                this.error = 'حداکثر ۳۰ آهنگ در هر انتشار مجاز است.';
                return;
            }
            this.error = '';
            if (!this.active) {
                this.speed = 0;
                this.lastSample = performance.now();
                this.bytes = 0;
            }
            if (index !== null) {
                const row = this.rows[index];
                this.cancel(row);
                const edits = Object.fromEntries(
                    fields
                        .filter((field) => row.dirty[field])
                        .map((field) => [field, row[field]]),
                );
                this.rows.splice(index, 1, {
                    ...original(files[0], index),
                    ...edits,
                    dirty: row.dirty,
                    credits: row.credits,
                    cover: fileUrl(edits.coverId, 'cover'),
                    number: row.number,
                    disc: row.disc,
                });
            } else {
                for (const file of files)
                    this.rows.push(original(file, this.rows.length));
            }
            if (this.rows.length > 1 && this.details.format === 'single')
                this.details.format = 'album';
            this.pump();
        },
        pump() {
            if (closed) return;
            for (const row of this.rows) {
                if (this.rows.filter((r) => r.stage === 'sending').length >= 3)
                    break;
                if (row.stage === 'waiting') this.upload(row);
            }
        },
        async upload(row) {
            row.stage = 'sending';
            row.status = 'در حال بارگذاری';
            row.sent = 0;
            try {
                const url = await this.session();
                if (closed || row.stage !== 'sending') return;
                const result = await new Promise((resolve, reject) => {
                    const xhr = new XMLHttpRequest();
                    transfers.set(row.key, xhr);
                    xhr.open('POST', url + '/files');
                    for (const [key, value] of Object.entries(headers()))
                        xhr.setRequestHeader(key, value);
                    xhr.responseType = 'json';
                    xhr.upload.onprogress = (e) => {
                        if (!e.lengthComputable) return;
                        const sent = Math.floor(
                            (row.file.size * e.loaded) / e.total,
                        );
                        this.bytes += sent - row.sent;
                        row.sent = sent;
                        const now = performance.now(),
                            elapsed = now - this.lastSample;
                        if (elapsed > 350) {
                            const speed = (1000 * this.bytes) / elapsed;
                            this.speed = this.speed
                                ? this.speed * 0.65 + speed * 0.35
                                : speed;
                            this.lastSample = now;
                            this.bytes = 0;
                        }
                        row.status =
                            sent === row.file.size
                                ? 'خواندن اطلاعات…'
                                : Math.floor((100 * e.loaded) / e.total) + '٪';
                    };
                    xhr.onload = () =>
                        xhr.status === 200 && xhr.response?.id
                            ? resolve(xhr.response)
                            : reject(
                                  new Error(
                                      xhr.response?.errors?.audio?.[0] ||
                                          'نوع یا حجم فایل را بررسی کنید.',
                                  ),
                              );
                    xhr.onerror = () => reject(new Error('اتصال قطع شد.'));
                    xhr.onabort = () => reject(new Error('لغو شد'));
                    const body = new FormData();
                    body.set('audio', row.file);
                    xhr.send(body);
                });
                const info = result.metadata;
                row.id = result.id;
                row.info = info;
                for (const field of fields) {
                    if (!row.dirty[field] && info[field])
                        row[field] = info[field];
                }
                if (!row.dirty.genre_id)
                    row.genre_id =
                        this.defaultGenre ||
                        config.genres.find(
                            (g) =>
                                g.name.toLowerCase() ===
                                info.genre.toLowerCase(),
                        )?.id ||
                        '';
                if (!row.dirty.coverId)
                    this.setCover(row, result.cover ? result.id : null);
                row.seconds = info.seconds;
                row.duplicate =
                    info.duplicate ||
                    this.rows.some((r) => r !== row && r.title === row.title);
                row.stage = 'ready';
                row.status = 'آماده';
                row.sent = row.file.size;
                this.suggest();
                this.schedule();
            } catch (e) {
                row.stage = 'failed';
                row.sent = 0;
                row.status = e.message;
            } finally {
                transfers.delete(row.key);
                this.pump();
            }
        },
        suggest() {
            const mode = (key) => common(this.rows.map((r) => r.info?.[key]));
            if (!this.dirty.title && !this.details.existing)
                this.details.title = mode('album');
            if (!this.dirty.coverId && !this.details.existing)
                this.details.coverId =
                    common(this.rows.map((r) => r.coverId)) || null;
            const date = mode('date');
            if (
                !this.dirty.date &&
                !this.details.existing &&
                /^\d{4}-\d{2}-\d{2}$/.test(date)
            )
                this.details.date = date;
            if (!this.dirty.artist_id && !this.details.existing) {
                const name = mode('albumArtist') || mode('artist');
                const matches = config.artists.filter(
                    (a) =>
                        a.name === name &&
                        (this.details.contribution ||
                            config.managed.includes(a.id)),
                );
                this.details.artist_id =
                    matches.length === 1 ? matches[0].id : '';
                if (this.details.contribution && !this.dirty.suggestion)
                    this.details.suggestion = name;
            }
            if (!this.dirty.order) this.sortTracks();
        },
        cancel(row) {
            row.stage = 'failed';
            row.status = 'لغو شد';
            row.sent = 0;
            transfers.get(row.key)?.abort();
        },
        remove(index) {
            this.cancel(this.rows[index]);
            this.rows.splice(index, 1);
            this.suggest();
            this.schedule();
        },
        move(from, to) {
            if (from === null || from === to) return;
            this.rows.splice(to, 0, this.rows.splice(from, 1)[0]);
            this.dirty.order = true;
            this.rows.forEach((row, i) => {
                row.number = i + 1;
                row.dirty.number = true;
            });
            this.schedule();
        },
        sortTracks() {
            this.rows.sort((a, b) => a.disc - b.disc || a.number - b.number);
        },
        setCover(target, id) {
            target.coverId = id;
            if (target.file) target.cover = fileUrl(id, 'cover');
        },
        async artwork(target, file) {
            if (!file) return;
            this.artworkBusy++;
            try {
                const form = new FormData();
                form.set('artwork', file);
                const result = await post(
                    (await this.session()) + '/files',
                    form,
                );
                this.setCover(target, result.id);
                this.schedule();
            } catch (e) {
                this.error = e.message;
            } finally {
                this.artworkBusy--;
            }
        },
        apply(field, value) {
            for (const row of this.rows) {
                row.dirty[field] = true;
                if (field === 'coverId') this.setCover(row, value);
                else row[field] = value;
            }
            this.schedule();
        },
        schedule() {
            clearTimeout(timer);
            if (
                closed ||
                !this.editable ||
                this.reviewing ||
                this.busy ||
                !config.id
            )
                return;
            timer = setTimeout(() => this.save('auto'), 650);
        },
        async save(action) {
            if (this.busy) return;
            clearTimeout(timer);
            this.error = '';
            this.notice = '';
            if (['publish', 'approve', 'submit'].includes(action)) {
                if (
                    this.details.format !== 'single' &&
                    !this.details.title?.trim()
                ) {
                    this.error = 'نام آلبوم را وارد کنید.';
                    return;
                }
                const index = this.rows.findIndex(
                    (row) => !row.genre_id || !row.title?.trim(),
                );
                if (index >= 0) {
                    this.error =
                        'عنوان و سبک آهنگ شماره ' +
                        (index + 1) +
                        ' را بررسی کنید.';
                    return;
                }
            }
            if (action !== 'auto') this.busy = true;
            const rows = this.rows
                .filter((r) => r.id)
                .map((r) => Object.fromEntries(fields.map((k) => [k, r[k]])));
            const body = {
                ...this.details,
                rows,
                action,
                rights: this.rights,
                reason: this.reason,
                private:
                    !this.details.contribution &&
                    this.details.format === 'single' &&
                    !!this.details.private,
            };
            try {
                saving = saving
                    .catch(() => {})
                    .then(async () => post(await this.session(), body));
                const result = await saving;
                if (closed) return;
                this.state = result.state;
                if (this.state === 'processing') this.poll();
                else if (action === 'auto')
                    this.notice =
                        'ذخیره خودکار · برای نگهداری بیشتر از ۲۴ ساعت، پیش‌نویس را ذخیره کنید.';
                else
                    this.visit(
                        this.reviewing
                            ? '/admin/submissions'
                            : '/studio/submissions',
                    );
            } catch (e) {
                this.error = e.message;
            } finally {
                if (action !== 'auto') this.busy = false;
            }
        },
        async poll() {
            if (closed) return;
            try {
                const result = await this.api(
                    base + '/' + config.id + '/status',
                );
                if (closed) return;
                if (result.destination) {
                    this.visit(result.destination);
                    return;
                }
                if (result.state === 'failed') {
                    this.visit(location.href, false);
                    return;
                }
                for (const row of this.rows)
                    row.status = result.ready.includes(row.id)
                        ? 'پردازش شد'
                        : 'در صف پردازش';
            } catch {
                this.error = 'وضعیت پردازش را در استودیو بررسی کنید.';
            }
            if (!closed) polling = setTimeout(() => this.poll(), 3000);
        },
    };
}
