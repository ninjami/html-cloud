/**
 * Start page "Shredded before it leaves your browser" (partials/shred-story).
 * The animation itself is CSS; this holds it at the first frame until it is
 * seen, and pauses it whenever it is off screen.
 */
const stage = document.getElementById('shred-stage');
const story = stage?.closest('.shred');

if (story) {
  story.classList.add('is-paused');
  new IntersectionObserver((entries) => {
    story.classList.toggle('is-paused', !entries.at(-1).isIntersecting);
  }, { threshold: 0.35 }).observe(stage);
}
