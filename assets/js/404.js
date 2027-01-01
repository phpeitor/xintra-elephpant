const furLightColor = "#FFF",
  furDarkColor = "#67b1e0",
  skinLightColor = "#ddf1fa",
  skinDarkColor = "#88c9f2",
  lettersSideLight = "#3A7199",
  lettersSideDark = "#051d2c",
  lettersFrontLight = "#67B1E0",
  lettersFrontDark = "#051d2c",
  lettersStrokeLight = "#265D85",
  lettersStrokeDark = "#031219";

function goDark() {
  gsap.set('#light', { visibility: "hidden" });
  gsap.set('.lettersSide', { fill: lettersSideDark, stroke: lettersStrokeDark });
  gsap.set('.lettersFront', { fill: lettersFrontDark, stroke: lettersStrokeDark });
  gsap.set(['#lettersShadow', '#lastDigit3Shadow'], { opacity: 0.05 });
  gsap.set('.hlFur', { fill: furDarkColor });
  gsap.set('.hlSkin', { fill: skinDarkColor });
}

function goLight() {
  gsap.set('#light', { visibility: "visible" });
  gsap.set('.lettersSide', { fill: lettersSideLight, stroke: lettersStrokeLight });
  gsap.set('.lettersFront', { fill: lettersFrontLight, stroke: lettersStrokeLight });
  gsap.set(['#lettersShadow', '#lastDigit3Shadow'], { opacity: 0.2 });
  gsap.set('.hlFur', { fill: furLightColor });
  gsap.set('.hlSkin', { fill: skinLightColor });
}

const forbidden = document.body.dataset.errorCode === "403";
const eyes = ["#eyeL", "#eyeR"];
const torch = ["#armL", "#flashlightFront", "#light"];
const shoulder = { svgOrigin: "213 160" };

goDark();
gsap.matchMedia().add({
  animate: "(prefers-reduced-motion: no-preference)",
  reduce: "(prefers-reduced-motion: reduce)"
}, context => {
  goLight();
  gsap.set("#armR", { ...shoulder, rotation: -54 });
  if (context.conditions.reduce) {
    if (forbidden) gsap.set("#access-lock", { opacity: 1 });
    return;
  }

  const scene = gsap.timeline({ repeat: -1, repeatDelay: 1.6, defaults: { ease: "sine.inOut" } });
  scene.fromTo("#light", { opacity: 0 }, { opacity: 1, duration: .55 }, 0)
    .fromTo("#armR", { ...shoulder, rotation: 0 }, { rotation: -54, duration: .65 }, 0);

  if (forbidden) {
    // The free hand lifts briefly beside the face as the lock closes.
    scene.to("#armR", { rotation: -30, duration: .35 }, .8)
      .to(eyes, { x: 3, y: 2, duration: .35 }, .8)
      .fromTo("#access-lock", { opacity: 0 }, { opacity: 1, duration: .35 }, 1)
      .fromTo("#lock-shackle", { y: -6 }, { y: 0, duration: .3, ease: "power2.in" }, 1.35)
      .to("#armR", { rotation: -54, duration: .45 }, 2.8)
      .to("#access-lock", { opacity: 0, duration: .45 }, 4.2);
  } else {
    // Rotate the lens, beam and torch hand around the same SVG coordinate.
    scene.to(torch, { svgOrigin: "60 152", rotation: -10, duration: .85 }, .75)
      .to(eyes, { x: 3, y: -1, duration: .6 }, .75)
      .to(torch, { rotation: 12, duration: 1.4 }, 1.8)
      .to(eyes, { x: -2, y: 3, duration: 1 }, 1.8)
      .to(torch, { rotation: 0, duration: .75 }, 3.5);
  }
  scene.to(eyes, { x: 0, y: 0, duration: .4 }, 4.4)
    .to("#light", { opacity: 0, duration: .55 }, 4.7)
    .call(goDark, [], 5.25)
    .to("#armR", { rotation: 0, duration: .55 }, 5.25)
    .call(goLight, [], 0);
});