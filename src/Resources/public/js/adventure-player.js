(() => {
    'use strict';
    function clock(seconds) {
        const s = Math.floor(seconds);
        const pad = n => String(n).padStart(2, '0');
        return [Math.floor(s / 3600), pad(Math.floor(s / 60) % 60), pad(s % 60)].join(':');
    }

    function init(root) {
        if (root.dataset.ready) return;
        const {chapters, duration, position, form} = JSON.parse(root.dataset.book);
        const labels = JSON.parse(root.dataset.labels);
        const find = selector => root.querySelector(selector);
        const audio = find('audio'), seek = find('input'), select = find('select');
        const play = find('[data-play]'), prev = find('[data-prev]'), next = find('[data-next]');
        const session = navigator.mediaSession;
        const segments = [];
        chapters.forEach((chapter, index) => {
            let offset = chapter.offset;
            for (const part of chapter.parts) {
                for (const [start, end] of part.ranges) {
                    segments.push({index, offset, start, end, url: part.url});
                    offset += end - start;
                }
            }
        });
        let at = position > 0 && position < duration ? position : 0;
        function locate(t) {
            let i = 0;
            while (i + 1 < segments.length && segments[i + 1].offset <= t) i++;
            return i;
        }
        let current = locate(at), active = false, pending = null, source = '';
        let timer, revision = 0, lastSaved = at, queue = Promise.resolve();
        const segment = () => segments[current];
        const chapter = () => segment().index;
        function save() {
            if (at === lastSaved) return;
            const value = lastSaved = at;
            queue = queue.then(async () => {
                const body = new URLSearchParams({FORM_SUBMIT: form, REQUEST_TOKEN: root.dataset.token, position: value});
                try {
                    const response = await fetch(location.href, {method: 'POST', credentials: 'same-origin', keepalive: true, body});
                    if (!response.ok || !(await response.json()).saved) throw new Error();
                    find('[data-save]').textContent = '';
                } catch {
                    if (lastSaved === value) lastSaved = null;
                    find('[data-save]').textContent = labels.saveError;
                }
            });
        }

        function draw() {
            seek.value = at;
            seek.setAttribute('aria-valuetext', clock(at));
            find('[data-clock]').textContent = clock(at);
            select.selectedIndex = chapter();
            prev.disabled = chapter() === 0;
            next.disabled = chapter() === chapters.length - 1;
            play.textContent = active ? labels.pause : at ? labels.resume : labels.play;
        }
        function syncPosition() {
            if (!active || pending !== null || audio.seeking || !audio.readyState) return;
            const s = segment();
            at = Math.min(duration, s.offset + Math.max(0, Math.min(audio.currentTime, s.end) - s.start));
        }
        function pause() {
            syncPosition();
            active = false;
            revision++;
            clearTimeout(timer);
            audio.pause();
            save();
            draw();
        }
        function fail() {
            pause();
            source = '';
            find('[data-error]').textContent = labels.error;
        }
        function finish() {
            active = false;
            at = current = 0;
            pause();
        }
        function skip(delta) {
            const target = chapters[chapter() + delta];
            if (target) go(target.offset);
        }
        function mediaControls() {
            if (!session) return;
            if (window.MediaMetadata) session.metadata = new MediaMetadata({
                title: root.dataset.title, artist: labels.chapter + ' ' + chapters[chapter()].number
            });
            const actions = {
                play: () => go(at, true), pause, stop: pause,
                previoustrack: () => skip(-1), nexttrack: () => skip(1),
                seekbackward: () => go(at - 15), seekforward: () => go(at + 15),
                seekto: e => go(e.seekTime)
            };
            for (const [action, handler] of Object.entries(actions)) {
                try { session.setActionHandler(action, handler); } catch { /* Optional platform action. */ }
            }
        }
        function go(target, run = active, remember = true) {
            if (target >= duration) return finish();
            at = Math.max(0, target);
            current = locate(at);
            const s = segment();
            const id = ++revision;
            clearTimeout(timer);
            active = run;
            draw();
            if (remember) save();
            if (!run) {
                if (session?.metadata && session.metadata.title === root.dataset.title) mediaControls();
                return;
            }
            find('[data-error]').textContent = '';
            const time = s.start + at - s.offset;
            if (source !== s.url || audio.error) {
                source = s.url;
                pending = time;
                audio.src = source + '#t=' + time;
            } else if (audio.readyState === 0) {
                pending = time;
            } else {
                audio.currentTime = time;
            }
            mediaControls();
            audio.play().catch(() => { if (id === revision) fail(); });
        }
        function advance() {
            if (current + 1 === segments.length) return finish();
            go(segments[current + 1].offset, true);
        }
        // A timer supplements timeupdate, which may arrive several hundred ms late.
        function tick() {
            clearTimeout(timer);
            if (!active || pending !== null || audio.seeking || !audio.readyState) return;
            const s = segment();
            const remaining = Math.min(s.end, audio.duration) - audio.currentTime;
            if (remaining <= 0.015 || audio.ended) return advance();
            if (audio.currentTime < s.start - .1) {
                audio.currentTime = s.start;
                return;
            }
            syncPosition();
            draw();
            if (session?.setPositionState && duration > 0) {
                try { session.setPositionState({duration, position: at, playbackRate: audio.playbackRate}); } catch {}
            }
            timer = setTimeout(tick, Math.max(20, remaining * 1000 / audio.playbackRate));
        }
        audio.addEventListener('loadedmetadata', () => {
            if (pending === null) return;
            const time = pending;
            pending = null;
            if (time >= audio.duration) {
                if (active) advance();
                return;
            }
            audio.currentTime = time;
        });
        for (const event of ['timeupdate', 'playing', 'seeked', 'ended']) audio.addEventListener(event, tick);
        audio.addEventListener('error', fail);
        audio.addEventListener('pause', () => {
            if (active && audio.paused && !audio.ended && pending === null) pause();
        });
        document.addEventListener('play', event => {
            if (event.target === audio) {
                document.querySelectorAll('[data-auriga-audio-player] audio, .auriga-book audio').forEach(other => {
                    if (other !== audio) other.pause();
                });
            } else if (event.target.closest?.('[data-auriga-audio-player], .auriga-book')) {
                if (active) pause();
                if (session && event.target.closest('[data-auriga-audio-player]')) {
                    for (const action of ['play','pause','stop','previoustrack','nexttrack','seekbackward','seekforward','seekto']) {
                        try { session.setActionHandler(action, null); } catch {}
                    }
                    session.metadata = null;
                    session.setPositionState?.();
                }
            }
        }, true);
        play.onclick = () => active ? pause() : go(at, true, false);
        prev.onclick = () => skip(-1);
        next.onclick = () => skip(1);
        find('[data-back]').onclick = () => go(at - 15);
        find('[data-forward]').onclick = () => go(at + 15);
        find('[data-restart]').onclick = () => go(0);
        select.onchange = () => go(chapters[select.selectedIndex].offset, true);
        seek.oninput = () => go(Number(seek.value), active, false);
        seek.onchange = save;
        window.addEventListener('pagehide', () => { syncPosition(); save(); });
        document.addEventListener('visibilitychange', () => { if (document.hidden) save(); });
        setInterval(() => { if (active) save(); }, 15000);
        const volume = find('[data-volume]');
        volume.oninput = () => { audio.volume = Number(volume.value); };
        audio.addEventListener('volumechange', () => { volume.value = audio.volume; });
        find('[data-total]').textContent = clock(duration);
        draw();
        root.dataset.ready = '1';
        root.hidden = false;
    }
    const start = () => document.querySelectorAll('.auriga-book[data-book]').forEach(init);
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
    else start();
})();
