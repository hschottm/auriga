const assert = require('node:assert/strict');
const vm = require('node:vm');
const fs = require('node:fs');
const listeners = {};
const on = (name, fn) => { listeners[name] = fn; };
const audio = {
    paused: true, readyState: 0, currentTime: 0, duration: 60, addEventListener: on,
    play() { this.paused = false; return Promise.resolve(); },
    pause() { this.paused = true; listeners.pause(); }
};
const el = {audio};
const chapters = [
    {number: 1, offset: 0, parts: [{url: 'one', ranges: [[10, 20], [33, 38]]}]},
    {number: 2, offset: 15, parts: [{url: 'two', ranges: [[2, 22]]}]}
];
const root = {
    dataset: {book: JSON.stringify({chapters, duration:35, position:4, form:'auriga_progress_9'}), token:'token', labels:'{}'},
    querySelector(selector) { return el[selector] ??= {setAttribute(){}}; }
};
const saves = [];
vm.runInNewContext(fs.readFileSync(__dirname + '/../src/Resources/public/js/adventure-player.js', 'utf8'), {
    document: {querySelectorAll: () => [root], addEventListener: on},
    window: {addEventListener: on}, navigator: {}, location: {href:'/test'}, URLSearchParams,
    setTimeout(){}, clearTimeout(){}, setInterval(){},
    async fetch(url, {body}) {
        assert.equal(body.get('REQUEST_TOKEN'), 'token');
        assert.equal(body.get('FORM_SUBMIT'), 'auriga_progress_9');
        saves.push(+body.get('position'));
        return {ok:true,json:async()=>({saved:true})};
    }
});
assert.equal(audio.src, undefined);
el['[data-play]'].onclick();
audio.readyState = 4;
listeners.loadedmetadata();
assert.equal(audio.currentTime,14);
audio.currentTime = 16.25;
el['[data-play]'].onclick();
assert.equal(el.input.value,6.25);
el['[data-play]'].onclick();
audio.currentTime = 20;
listeners.timeupdate();
assert.equal(audio.currentTime,33);
audio.currentTime = 38;
listeners.timeupdate();
assert.equal(audio.src, 'two#t=2');
listeners.loadedmetadata();
assert.equal(el.select.selectedIndex,1);
el['[data-back]'].onclick();
assert.equal(audio.src,'one#t=10');
listeners.loadedmetadata();
el.input.value = 25;
el.input.oninput();
el.input.onchange();
listeners.loadedmetadata();
assert.equal(audio.currentTime,12);
audio.currentTime = 22;
listeners.timeupdate();
assert.equal(audio.paused,true);
assert.equal(el.input.value,0);
setImmediate(() => {
    assert.deepEqual(saves,[6.25,10,15,0,25,0]);
    console.log('OK: resume, pause, segment and file transitions, seeking, ordered progress, final reset');
});
