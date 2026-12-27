const post = async (url, data) => {
    const response = await fetch(url, {
        method: 'POST',
        headers: {
            Accept: 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')
                .content,
        },
        body: data,
    });
    if (!response.ok) throw new Error('خطا در بررسی یا بارگذاری فایل');
    return response.json();
};

async function inspect(file) {
    const form = new FormData();
    form.set('audio', file);
    return post('/studio/inspect', form);
}

function matchOption(select, name) {
    return [...select.options].find(
        option => option.value && option.text.trim().toLowerCase() === name?.trim().toLowerCase(),
    )?.value || '';
}

function embeddedCover(dataUrl) {
    const bytes = Uint8Array.from(atob(dataUrl.split(',')[1]), c => c.charCodeAt(0));
    return new File([bytes], 'cover.jpg', { type: 'image/jpeg' });
}

export function audioPreview() {
    let source;
    let audio;
    const pauseOtherPlayers = (event) => {
        if (event.target !== audio && event.target instanceof HTMLAudioElement)
            audio.pause();
    };
    return {
        unsupported: false,
        init() {
            document.addEventListener('play', pauseOtherPlayers, true);
        },
        loadFile(file) {
            audio = this.$root.querySelector('audio');
            if (source) URL.revokeObjectURL(source);
            source = URL.createObjectURL(file);
            audio.src = source;
            audio.onplay = () => document.querySelector('#sound')?.pause();
            this.unsupported = false;
        },
        destroy() {
            document.removeEventListener('play', pauseOtherPlayers, true);
            audio?.pause();
            if (source) URL.revokeObjectURL(source);
        },
    };
}

function changeCover(row, file) {
    if (row.cover?.startsWith('blob:')) URL.revokeObjectURL(row.cover);
    row.artwork = file;
    row.cover = file ? URL.createObjectURL(file) : '';
}

export function uploader() {
    return {
        row: { file: null, title: '', cover: '' },
        changeCover,
        destroy() {
            changeCover(this.row, null);
        },
        busy: false,
        error: '',
        percent: 0,
        inspecting: false,
        drop(e) {
            if (this.busy || this.inspecting) return;
            this.$refs.file.files = e.dataTransfer.files;
            this.filename();
        },
        async filename() {
            const file = this.$refs.file.files[0];
            const fields = this.$refs.file.form.elements;
            if (this.row.file) {
                fields.description.value = '';
                fields.artist_id.value = '';
                fields.genre_id.selectedIndex = 0;
            }
            this.error = '';
            const title = file?.name.replace(/\.[^.]+$/, '') || '';
            this.row = { file, title, cover: fields.artwork.files.length ? this.row.cover : '' };
            fields.title.value = title;
            if (!file) return;
            this.inspecting = true;
            try {
                const info = await inspect(file);
                Object.assign(this.row, info, {
                    title: info.title || title,
                    cover: fields.artwork.files.length ? this.row.cover : info.cover || '',
                });
                fields.title.value = this.row.title;
                fields.description.value = info.description;
                fields.artist_id.value = matchOption(fields.artist_id, info.artist);
                fields.genre_id.value = matchOption(fields.genre_id, info.genre) || fields.genre_id.options[0]?.value;
            } catch {
                this.error = 'خواندن اطلاعات فایل ممکن نشد. اطلاعات را دستی وارد کن.';
            } finally {
                this.inspecting = false;
            }
        },
        send(form) {
            if (this.busy || this.inspecting) return;
            this.busy = true;
            this.error = '';
            const xhr = new XMLHttpRequest();
            xhr.open('POST', form.action);
            xhr.setRequestHeader('Accept', 'application/json');
            xhr.responseType = 'json';
            xhr.upload.onprogress = (e) => {
                if (e.lengthComputable)
                    this.percent = Math.round((e.loaded / e.total) * 100);
            };
            xhr.onerror = () => {
                this.error = 'اتصال قطع شد. دوباره تلاش کن.';
                this.busy = false;
            };
            xhr.onload = async () => {
                if (![200, 201].includes(xhr.status)) {
                    this.error =
                        Object.values(xhr.response?.errors || {})
                            .flat()
                            .join(' ') ||
                        'ارسال ناموفق بود. حجم و نوع فایل را بررسی کن.';
                    this.busy = false;
                    return;
                }
                const url = xhr.response.url;
                try {
                    for (let i = 0; i < 60; i++) {
                        const data = await this.api(url + '/status');
                        if (data.processing_status === 'ready') {
                            this.visit(xhr.response.destination || url);
                            return;
                        }
                        if (data.processing_status === 'failed') {
                            this.error = data.processing_error;
                            return;
                        }
                        await new Promise((resolve) =>
                            setTimeout(resolve, 3000),
                        );
                        if (!form.isConnected) return;
                    }
                    this.visit('/studio/tracks');
                } catch {
                    this.error = 'وضعیت را در استودیو بررسی کن.';
                } finally {
                    this.busy = false;
                }
            };
            const body = new FormData(form);
            if (this.row.cover.startsWith('data:'))
                body.set('artwork', embeddedCover(this.row.cover));
            xhr.send(body);
        },
    };
}
export function processing(url) {
    return {
        init() {
            this.timer = setInterval(async () => {
                try {
                    if (
                        ['ready', 'failed'].includes(
                            (await this.api(url + '/status')).processing_status,
                        )
                    )
                        this.visit(location.href, false);
                } catch {
                    clearInterval(this.timer);
                }
            }, 4000);
        },
        destroy() {
            clearInterval(this.timer);
        },
    };
}

export function batchUpload() {
    return {
        rows: [],
        changeCover,
        removeRow(index) {
            const [row] = this.rows.splice(index, 1);
            changeCover(row, null);
        },
        destroy() {
            for (const row of this.rows) changeCover(row, null);
        },
        busy: false,
        notice: '',
        destination: '',
        async inspectFiles(files) {
            for (const row of this.rows) changeCover(row, null);
            this.rows = [];
            this.destination = '';
            this.busy = true;
            this.notice = '';
            if (files.length > 30) {
                this.notice = 'حداکثر ۳۰ فایل انتخاب کنید.';
                this.busy = false;
                return;
            }
            for (const file of files) {
                try {
                    const info = await inspect(file);
                    if (this.rows.some((r) => r.title === info.title))
                        info.duplicate = true;
                    this.rows.push({
                        ...info,
                        genreId: matchOption(this.$refs.genres, info.genre),
                        tags: '',
                        artwork: null,
                        file,
                        key: this.rows.length,
                        status: '',
                    });
                } catch {
                    this.notice += ' بررسی نشد · ' + file.name;
                }
            }
            this.rows.sort((a, b) => a.disc - b.disc || a.number - b.number);
            const first = this.rows[0];
            const match = [...this.$refs.albums.options].find(
                (o) =>
                    first?.album === o.dataset.title &&
                    first?.artist === o.dataset.name,
            );
            if (match && !location.search)
                this.$refs.albums.value = match.value;
            this.busy = false;
        },
        async sendBatch(form) {
            if (this.busy) return;
            this.busy = true;
            const album = this.$refs.albums.selectedOptions[0];
            for (const row of this.rows) {
                if (row.done) continue;
                row.status = 'در حال ارسال';
                try {
                    const body = new FormData();
                    for (const [key, value] of Object.entries({
                        title: row.title,
                        audio: row.file,
                        genre_id: row.genreId || form.elements.genre_id.value,
                        description: row.description,
                        tags: row.tags,
                        artist_id: album.dataset.artist,
                        album_id: album.value,
                        disc: row.disc,
                        rights: 1,
                        visibility: 'private',
                    }))
                        body.set(key, value);
                    if (row.artwork) body.set('artwork', row.artwork);
                    else if (row.cover)
                        body.set('artwork', embeddedCover(row.cover));
                    await post('/tracks', body);
                    row.done = true;
                    row.status = 'در صف پردازش';
                } catch {
                    row.status = 'ناموفق؛ دوباره تلاش کنید';
                    break;
                }
            }
            this.destination = album.dataset.url;
            this.notice = 'تا پایان پردازش، آلبوم خصوصی می‌ماند.';
            this.busy = false;
        },
    };
}
