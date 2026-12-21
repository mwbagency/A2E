// The anchors work without JavaScript. Mirror the URL when navigating back or forward.
document.querySelectorAll('.a2e-course-navigation').forEach((nav) => {
    const links = Array.from(nav.querySelectorAll('a'));
    // An anchor such as Add-ons may point directly to a native Details block.
    const openSection = (link) => {
        const target = document.getElementById(link.hash.slice(1));
        if (target instanceof HTMLDetailsElement) target.open = true;
    };
    const update = () => {
        const current = links.find((link) => link.hash === window.location.hash) ?? links[0];
        links.forEach((link) => {
            if (link === current) link.setAttribute('aria-current', 'location');
            else link.removeAttribute('aria-current');
        });
        if (current?.hash === window.location.hash) openSection(current);
    };
    // Clicking the same link again does not trigger hashchange.
    links.forEach((link) => link.addEventListener('click', () => openSection(link)));
    update();
    window.addEventListener('hashchange', update);
});
