export function uploader() {
    return {
        preview: '',
        busy: false,
        error: '',
        percent: 0,
        drop(e) {
            this.$refs.file.files = e.dataTransfer.files;
            this.filename();
        },
        filename() {
            const file = this.$refs.file.files[0];
            if (file)
                this.$refs.title.value = file.name.replace(/\.[^.]+$/, '');
        },
        send(form) {
            if (this.busy) return;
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
            xhr.send(new FormData(form));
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
    return {
        rows: [],
        busy: false,
        notice: '',
        destination: '',
        async inspectFiles(files) {
            this.rows = [];
            this.busy = true;
            this.notice = '';
            if (files.length > 30) {
                this.notice = 'حداکثر ۳۰ فایل انتخاب کنید.';
                this.busy = false;
                return;
            }
            for (const file of files) {
                const form = new FormData();
                form.set('audio', file);
                try {
                    const info = await post('/studio/inspect', form);
                    if (this.rows.some((r) => r.title === info.title))
                        info.duplicate = true;
                    this.rows.push({
                        ...info,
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
                        genre_id: form.elements.genre_id.value,
                        artist_id: album.dataset.artist,
                        album_id: album.value,
                        disc: row.disc,
                        rights: 1,
                        visibility: 'private',
                    }))
                        body.set(key, value);
                    if (row.cover)
                        body.set(
                            'artwork',
                            await (await fetch(row.cover)).blob(),
                            'cover.jpg',
                        );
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
