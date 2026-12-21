'use strict';

/* Kerstchallenge: lampjes die net aangingen, de ster en de kerstman die overvliegt. */
document.addEventListener('DOMContentLoaded', () => {
  const soundBtn = document.getElementById('geluid-knop');
  const santa    = document.getElementById('kerstman');
  const party    = document.getElementById('feest');
  const star     = document.getElementById('ster');
  const starBtn  = document.getElementById('ster-knop');
  const calm     = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  Sound.init(soundBtn);

  function flySanta() {
    santa.classList.remove('verborgen', 'vlieg');
    void santa.offsetWidth;            // restart the animation
    santa.classList.add('vlieg');
    Sound.play('hohoho');
    if (calm) setTimeout(() => santa.classList.add('verborgen'), 2500);
  }
  santa.addEventListener('animationend', () => santa.classList.add('verborgen'));

  function celebrate() {
    star.classList.add('wordt-aan');
    flySanta();
    setTimeout(() => {
      party.classList.remove('verborgen');
      document.getElementById('feest-sluit').focus({ preventScroll: true });
    }, calm ? 300 : 2600);
  }

  document.getElementById('feest-sluit').addEventListener('click', () => party.classList.add('verborgen'));
  starBtn.addEventListener('click', () => { if (!starBtn.disabled) flySanta(); });

  // Back from a round with 9/10 or more: that day's row lights up bulb by bulb
  const fresh = document.querySelector('.slinger.net-aan');
  if (fresh) {
    fresh.scrollIntoView({ block: 'center', behavior: calm ? 'auto' : 'smooth' });
    Sound.play('jingle');
    const bulbs = fresh.querySelectorAll('.lampje').length;
    if (KERST.finale) setTimeout(celebrate, calm ? 0 : 600 + bulbs * 120);
  }

  // Clean URL so a reload doesn't replay the animation
  if (KERST.netAan && history.replaceState) history.replaceState(null, '', 'kerst.php');
});
