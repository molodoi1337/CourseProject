/**
 * Компонент Alpine.js для экрана тренировки.
 * Карточки приходят с сервера в виде JSON; ответ отправляется на сервер без перезагрузки страницы.
 */
const voices = { en: 'en-GB', de: 'de-DE', fr: 'fr-FR', es: 'es-ES', it: 'it-IT' };

export default (config) => ({
    queue: config.cards,
    demo: config.demo,
    total: config.cards.length,
    current: null,
    revealed: false,
    done: false,
    busy: false,
    error: null,
    seen: new Set(),
    stats: { reviewed: 0, learned: 0, answers: 0, correct: 0 },
    startedAt: Date.now(),
    elapsed: '',

    init() {
        this.next();
        window.addEventListener('keydown', (e) => this.onKey(e));
    },

    next() {
        this.revealed = false;
        this.current = this.queue.shift() ?? null;
        if (this.current === null) {
            this.finish();
        }
    },

    reveal() {
        if (this.current !== null) {
            this.revealed = true;
        }
    },

    /** Оценка ответа: 1 — Снова, 2 — Трудно, 3 — Хорошо, 4 — Легко. */
    async rate(rating) {
        if (!this.revealed || this.busy) return;
        const card = this.current;
        this.error = null;

        if (!this.demo) {
            this.busy = true;
            try {
                const response = await fetch(card.review_url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': config.csrf,
                    },
                    body: JSON.stringify({ rating }),
                });
                if (!response.ok) throw new Error(response.status);
                card.intervals = (await response.json()).intervals;
            } catch {
                this.error = 'Не удалось сохранить ответ. Проверьте соединение и попробуйте ещё раз.';
                return;
            } finally {
                this.busy = false;
            }
        }

        this.stats.answers++;
        if (rating > 1) this.stats.correct++;
        if (!this.seen.has(card.id)) {
            this.seen.add(card.id);
            card.is_new ? this.stats.learned++ : this.stats.reviewed++;
        }

        // Невспомненное слово повторяется в конце текущей тренировки
        if (rating === 1) {
            card.is_new = false;
            this.queue.push(card);
        }

        this.next();
    },

    speak() {
        if (!this.current || !('speechSynthesis' in window)) return;
        const utterance = new SpeechSynthesisUtterance(this.current.word);
        utterance.lang = voices[this.current.lang] ?? this.current.lang;
        window.speechSynthesis.cancel();
        window.speechSynthesis.speak(utterance);
    },

    onKey(event) {
        if (this.done || event.target.closest('input, textarea, select')) return;
        if (event.code === 'Space') {
            event.preventDefault();
            this.reveal();
        } else if (this.revealed && ['1', '2', '3', '4'].includes(event.key)) {
            this.rate(Number(event.key));
        }
    },

    finish() {
        this.done = true;
        const seconds = Math.round((Date.now() - this.startedAt) / 1000);
        this.elapsed = `${Math.floor(seconds / 60)} мин ${seconds % 60} с`;
    },

    get remaining() {
        return this.queue.length + (this.current ? 1 : 0);
    },

    get progress() {
        return this.total ? Math.round((this.seen.size / this.total) * 100) : 100;
    },

    get accuracy() {
        return this.stats.answers ? Math.round((this.stats.correct / this.stats.answers) * 100) : 0;
    },
});
