const reducedMotion = window.matchMedia("(prefers-reduced-motion: reduce)");
const rail = document.querySelector("[data-product-rail]");

if (rail) {
  const track = rail.querySelector(".product-rail__track");
  const controls = rail.querySelector("[data-rail-controls]");
  const buttons = Array.from(controls.querySelectorAll("button"));

  function updateControls() {
    const end = track.scrollWidth - track.clientWidth;
    controls.hidden = end <= 2;
    track.tabIndex = controls.hidden ? -1 : 0;
    buttons[0].setAttribute("aria-disabled", track.scrollLeft <= 2);
    buttons[1].setAttribute("aria-disabled", track.scrollLeft >= end - 2);
  }

  function moveTrack(direction) {
    const [first, second] = track.children;
    if (!second) return;

    track.scrollBy({
      left: direction * (second.offsetLeft - first.offsetLeft),
      behavior: reducedMotion.matches ? "instant" : "smooth",
    });
  }

  for (const button of buttons) {
    button.addEventListener("click", () => {
      if (button.getAttribute("aria-disabled") !== "true") {
        moveTrack(Number(button.dataset.railDirection));
      }
    });
  }

  track.addEventListener("keydown", (event) => {
    if (event.key !== "ArrowLeft" && event.key !== "ArrowRight") return;
    if (controls.hidden || event.altKey || event.metaKey || event.ctrlKey) return;

    event.preventDefault();
    moveTrack(event.key === "ArrowRight" ? 1 : -1);
  });

  track.addEventListener("scroll", updateControls, { passive: true });
  new ResizeObserver(updateControls).observe(track);
  updateControls();

  for (const media of rail.querySelectorAll(".product-card__media")) {
    const image = media.querySelector("img");
    const fallback = media.querySelector(".product-card__missing");

    function showFallback() {
      if (image) image.hidden = true;
      fallback.hidden = false;
    }

    if (!image || (image.complete && image.naturalWidth === 0)) {
      showFallback();
    } else {
      image.addEventListener("error", showFallback, { once: true });
    }
  }
}

const navigation = document.querySelector("[data-navigation]");

if (navigation) {
  const menuButton = navigation.querySelector("summary");

  navigation.addEventListener("click", (event) => {
    if (event.target.closest("a")) {
      navigation.open = false;
      menuButton.focus();
    }
  });

  document.addEventListener("click", (event) => {
    if (!navigation.contains(event.target)) navigation.open = false;
  });

  navigation.addEventListener("keydown", (event) => {
    if (event.key !== "Escape" || !navigation.open) return;

    navigation.open = false;
    menuButton.focus();
  });
}

const film = document.querySelector("[data-film]");

if (film) {
  const player = film.querySelector("video");
  const button = film.querySelector("[data-play-film]");
  const playIcon = button.querySelector("[data-film-play-icon]");
  const pauseIcon = button.querySelector("[data-film-pause-icon]");
  const errorMessage = film.querySelector("[data-film-error]");
  const phoneLayout = window.matchMedia("(max-width: 42.49rem)");

  function updateFilmControl() {
    button.setAttribute("aria-label", player.paused ? "Play background film" : "Pause background film");
    playIcon.hidden = !player.paused;
    pauseIcon.hidden = player.paused;
  }

  async function playFilm(userInitiated = false) {
    errorMessage.hidden = true;
    if (!player.hasAttribute("src") || player.error) {
      player.src = phoneLayout.matches ? player.dataset.mobileSrc : player.dataset.src;
    }

    try {
      await player.play();
    } catch (error) {
      if (userInitiated && error.name !== "AbortError") errorMessage.hidden = false;
      updateFilmControl();
    }
  }

  button.hidden = false;
  button.addEventListener("click", () => {
    if (player.paused) playFilm(true);
    else player.pause();
  });

  player.addEventListener("playing", () => film.classList.add("has-video-frame"));
  player.addEventListener("play", updateFilmControl);
  player.addEventListener("pause", updateFilmControl);
  player.addEventListener("error", () => {
    film.classList.remove("has-video-frame");
    updateFilmControl();
  });

  phoneLayout.addEventListener("change", () => {
    if (!player.hasAttribute("src")) return;
    const wasPlaying = !player.paused;
    film.classList.remove("has-video-frame");
    player.removeAttribute("src");
    player.load();
    if (wasPlaying) playFilm();
  });

  reducedMotion.addEventListener("change", () => {
    if (reducedMotion.matches) player.pause();
  });

  window.addEventListener("load", () => {
    if (!reducedMotion.matches && !navigator.connection?.saveData && !player.hasAttribute("src")) playFilm();
  }, { once: true });
}

