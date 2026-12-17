// wp-content/themes/one-base-theme/src/scripts/patterns/hero/hero006_course-header.js
document.querySelectorAll(".a2e-course-navigation").forEach((nav) => {
  const links = Array.from(nav.querySelectorAll("a"));
  const update = () => {
    const current = links.find((link) => link.hash === window.location.hash) ?? links[0];
    links.forEach((link) => {
      if (link === current) link.setAttribute("aria-current", "location");
      else link.removeAttribute("aria-current");
    });
  };
  update();
  window.addEventListener("hashchange", update);
});
