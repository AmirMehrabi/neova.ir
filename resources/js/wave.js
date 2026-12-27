export default function wave() {
    let canvas,
        observer,
        peaks = [],
        markers = [];
    return {
        track: JSON.parse(this.$el.dataset.song),
        preview: null,
        async init() {
            canvas = this.$refs.canvas;
            markers = JSON.parse(this.$el.dataset.markers);
            observer = new ResizeObserver(() => this.draw());
            observer.observe(canvas);
            this.$watch('elapsed', () => this.draw());
            this.$watch('current', () => this.draw());
            try {
                peaks = await this.api(this.track.url + '/waveform');
                this.draw();
            } catch {
                canvas.setAttribute('aria-label', 'شکل موج در دسترس نیست');
            }
        },
        destroy() {
            observer?.disconnect();
        },
        position() {
            return this.current?.id === this.track.id ? this.elapsed : 0;
        },
        seek(t) {
            if (this.current?.id === this.track.id) this.seekTo(t);
            else this.start(this.track, this.collection(canvas), t);
        },
        hover(e) {
            this.preview =
                Math.max(0, Math.min(1, e.offsetX / canvas.clientWidth)) *
                this.track.duration;
            if (e.buttons === 1 && canvas.hasPointerCapture(e.pointerId))
                this.seek(this.preview);
            this.draw();
        },
        pick(e) {
            canvas.setPointerCapture(e.pointerId);
            this.hover(e);
            this.seek(this.preview);
        },
        draw() {
            if (!canvas || !peaks.length || !canvas.clientWidth) return;
            const w = canvas.clientWidth,
                h = canvas.clientHeight,
                ctx = canvas.getContext('2d');
            canvas.width = w * 2;
            canvas.height = h * 2;
            ctx.scale(2, 2);
            const time = this.position();
            for (let x = 0; x < w; x += 4) {
                const amp = Math.max(
                    0.04,
                    ...peaks.slice(
                        Math.floor((x / w) * peaks.length),
                        Math.ceil(((x + 4) / w) * peaks.length),
                    ),
                );
                const t = (x / w) * this.track.duration;
                ctx.fillStyle =
                    t < time
                        ? '#ff600d'
                        : t < this.preview
                          ? '#ffa878'
                          : '#eee';
                ctx.fillRect(x, h * (0.72 - amp * 0.7), 2.6, amp * h * 0.7);
                ctx.globalAlpha = 0.38;
                ctx.fillRect(x, h * 0.72 + 2, 2.6, amp * h * 0.22);
                ctx.globalAlpha = 1;
            }
            ctx.fillStyle = '#ff722b';
            for (const ms of markers)
                ctx.fillRect(
                    (ms / 1000 / this.track.duration) * w,
                    h - 8,
                    5,
                    8,
                );
        },
    };
}
