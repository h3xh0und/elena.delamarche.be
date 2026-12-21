'use strict';

/* ── Sound (generated, no audio files) ─────────────────── */
// Off by default (classroom); the choice is remembered in localStorage.
const Sound = (() => {
  let on    = false;
  let ctx   = null;
  let noise = null;   // white-noise buffer for applause

  function init(btn) {
    try { on = localStorage.getItem('geluid') === 'aan'; } catch (e) {}
    if (!btn) return;
    const update = () => {
      btn.textContent = on ? '🔊' : '🔇';
      btn.setAttribute('aria-pressed', on ? 'true' : 'false');
    };
    update();
    btn.addEventListener('click', () => {
      on = !on;
      try { localStorage.setItem('geluid', on ? 'aan' : 'uit'); } catch (e) {}
      update();
      play('good');
    });
  }

  function tone(freq, at, type) {
    const osc  = ctx.createOscillator();
    const gain = ctx.createGain();
    const t    = ctx.currentTime + at;
    osc.type = type;
    osc.frequency.value = freq;
    gain.gain.setValueAtTime(.0001, t);
    gain.gain.exponentialRampToValueAtTime(.25, t + .02);
    gain.gain.exponentialRampToValueAtTime(.0001, t + .22);
    osc.connect(gain).connect(ctx.destination);
    osc.start(t);
    osc.stop(t + .25);
  }

  // Many short filtered noise bursts at random moments sound like a clapping crowd
  function applause(start) {
    if (!noise) {
      noise = ctx.createBuffer(1, ctx.sampleRate, ctx.sampleRate);
      const data = noise.getChannelData(0);
      for (let i = 0; i < data.length; i++) data[i] = Math.random() * 2 - 1;
    }
    const length = 2.4;
    for (let i = 0; i < 110; i++) {
      const at = Math.random() * length;
      // swell in fast, fade out slowly
      const level = Math.min(1, at / .3) * Math.min(1, (length - at) / 1);
      const t    = ctx.currentTime + start + at;
      const src  = ctx.createBufferSource();
      const bp   = ctx.createBiquadFilter();
      const gain = ctx.createGain();
      src.buffer = noise;
      bp.type = 'bandpass';
      bp.frequency.value = 900 + Math.random() * 1600;
      bp.Q.value = 1.2;
      gain.gain.setValueAtTime(.0001, t);
      gain.gain.exponentialRampToValueAtTime(.05 + .25 * level, t + .003);
      gain.gain.exponentialRampToValueAtTime(.0001, t + .07);
      src.connect(bp).connect(gain).connect(ctx.destination);
      src.start(t, Math.random() * .9, .1);
    }
  }

  // A small bell: a sine with a few inharmonic partials and a long decay
  function bell(freq, at, length = .6) {
    [[1, .22], [2.0, .08], [3.01, .05], [4.2, .02]].forEach(([mult, level]) => {
      const osc  = ctx.createOscillator();
      const gain = ctx.createGain();
      const t    = ctx.currentTime + at;
      osc.type = 'sine';
      osc.frequency.value = freq * mult;
      gain.gain.setValueAtTime(.0001, t);
      gain.gain.exponentialRampToValueAtTime(level, t + .01);
      gain.gain.exponentialRampToValueAtTime(.0001, t + length);
      osc.connect(gain).connect(ctx.destination);
      osc.start(t);
      osc.stop(t + length + .05);
    });
  }

  // "Jingle bells, jingle bells, jingle all the way" on bells
  function jingle(start = 0) {
    const E = 659, G = 784, C = 523, D = 587;
    const notes = [[E,1],[E,1],[E,2],[E,1],[E,1],[E,2],[E,1],[G,1],[C,1.5],[D,.5],[E,4]];
    let at = start;
    notes.forEach(([f, beats]) => { bell(f, at, Math.min(1.2, .25 + beats * .2)); at += beats * .2; });
    return at;
  }

  // Santa's voice through the browser's speech synthesis, if there is one
  function hohoho(delay) {
    if (!('speechSynthesis' in window)) return;
    setTimeout(() => {
      try {
        const u = new SpeechSynthesisUtterance('Ho ho ho! Vrolijk kerstfeest!');
        u.lang  = 'nl-BE';
        u.pitch = .4;
        u.rate  = .8;
        window.speechSynthesis.cancel();
        window.speechSynthesis.speak(u);
      } catch (e) {}
    }, delay * 1000);
  }

  function play(kind) {
    if (!on) return;
    const Ctx = window.AudioContext || window.webkitAudioContext;
    if (!Ctx) return;
    try {
      ctx = ctx || new Ctx();
      if (ctx.state === 'suspended') ctx.resume();
      if (kind === 'good')  { tone(660, 0, 'triangle'); tone(880, .1, 'triangle'); }
      if (kind === 'wrong') { tone(300, 0, 'sine');     tone(250, .14, 'sine'); }
      if (kind === 'round') {
        [523, 659, 784, 1047].forEach((f, i) => tone(f, i * .12, 'triangle'));
        applause(.45);
      }
      if (kind === 'jingle') jingle();
      if (kind === 'hohoho') { hohoho(0); jingle(1.6); }
    } catch (e) {}
  }

  return { init, play };
})();
