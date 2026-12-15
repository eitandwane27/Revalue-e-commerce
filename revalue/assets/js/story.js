import { animate } from "./vendor/framer-motion-mini.js";

const reducedMotion = window.matchMedia("(prefers-reduced-motion: reduce)");
const easeOut = [0.22, 1, 0.36, 1];
const hero = document.querySelector(".story-hero");
const entrance = [];

if (reducedMotion.matches) {
  hero.classList.add("is-still");
} else if (!document.documentElement.classList.contains("m-enter-done")) {
  hero.classList.add("is-entering");

  hero.querySelectorAll("[data-story-enter]").forEach((element, index) => {
    entrance.push(animate(element, {
      opacity: [0, 1],
      transform: ["translateY(14px)", "none"],
    }, { duration: 0.42, delay: index * 0.045, ease: easeOut }));
  });

  entrance.push(animate(hero.querySelector("[data-enter-media]"), {
    opacity: [0.55, 1],
    clipPath: ["inset(0 0 5% 0)", "inset(0)"],
  }, { duration: 0.55, ease: easeOut }));

  Promise.all(entrance).then(() => {
    entrance.length = 0;
    hero.classList.remove("is-entering");
    hero.classList.add("is-entered");
  });
}

const menu = document.querySelector(".story-page .mobile-nav");
const panel = menu.querySelector(".mobile-nav__panel");
let menuAnimation;

menu.addEventListener("toggle", () => {
  menuAnimation?.cancel();
  menuAnimation = undefined;

  if (menu.open && !reducedMotion.matches) {
    menuAnimation = animate(panel, {
      opacity: [0, 1],
      transform: ["translateY(-6px)", "none"],
    }, { duration: 0.2, ease: easeOut });
  }
});

reducedMotion.addEventListener("change", (event) => {
  if (!event.matches) return;

  entrance.forEach((animation) => animation.complete());
  menuAnimation?.complete();
});

