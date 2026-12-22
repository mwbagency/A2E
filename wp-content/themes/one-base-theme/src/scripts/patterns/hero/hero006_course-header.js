// Courses with a separate introductory block should land on its heading and actions.
const includeTestimonialHeading = (sections) => {
    const cards = sections.querySelector(':scope > .one-202x-pattern-show013_testimonials#testimonials');
    const intro = cards?.previousElementSibling;
    if (intro?.matches('.one-202x-pattern-show011_content-feed:not([id])') &&
        intro.querySelector('.a2e-content-feed__intro') && !intro.querySelector('.wp-block-query')) {
        intro.id = cards.id;
        cards.removeAttribute('id');
    }
};

// Earlier profiles saved the tailored training copy as a plain Add-ons accordion.
// Leave richer panels and explicitly populated introductions where the editor put them.
const includeTrainingOptions = (sections) => {
    const panel = sections.querySelector('.one-202x-pattern-show007_course-details > details#add-ons');
    const intro = sections.querySelector('#related-courses .a2e-popular-courses__intro:not([id])');
    const description = intro?.querySelector('.a2e-popular-courses__description');
    if (!panel || !description?.querySelector(':scope > .a2e-button-group:only-child')) return;

    const [summary, ...paragraphs] = panel.children;
    if (!summary?.matches('summary') || !paragraphs.length ||
        !paragraphs.every((element) => element.matches('p:not(.is-style-eyebrow)'))) return;

    const copy = document.createElement('section');
    copy.className = 'a2e-course-options';
    copy.setAttribute('aria-label', summary.textContent.trim());
    copy.append(...paragraphs);
    description.prepend(copy);
    intro.id = panel.id;
    panel.remove();
};

// The anchors work without JavaScript. Mirror the URL when navigating back or forward.
document.querySelectorAll('.a2e-course-navigation').forEach((nav) => {
    const sections = nav.nextElementSibling;
    if (sections?.matches('.a2e-course-sections')) {
        includeTestimonialHeading(sections);
        includeTrainingOptions(sections);
    }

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
