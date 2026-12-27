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
            if (source?.startsWith('blob:')) URL.revokeObjectURL(source);
            source = file.url || URL.createObjectURL(file);
            audio.src = source;
            audio.onplay = () => document.querySelector('#sound')?.pause();
            this.unsupported = false;
        },
        destroy() {
            document.removeEventListener('play', pauseOtherPlayers, true);
            audio?.pause();
            if (source?.startsWith('blob:')) URL.revokeObjectURL(source);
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
