document.querySelectorAll('.one-202x-pattern-page008_faqs').forEach((page) => {
    const form = page.querySelector('.a2e-faqs-page__search');
    const input = form?.querySelector('input[type="search"]');
    const status = page.querySelector('.a2e-faqs-page__status');
    if (!input || !status) {
        return;
    }

    // Include collapsed answers alongside their questions.
    const normalise = (text) => text.normalize('NFKD').replace(/\p{M}/gu, '').toLocaleLowerCase();
    const groups = Array.from(page.querySelectorAll('.a2e-faqs-page__category'), (section) => ({
        section,
        items: Array.from(section.querySelectorAll('.one-faqs-faqs__item'), (element) => ({
            element,
            text: normalise(element.textContent),
        })),
    }));

    function filterAnswers() {
        const words = normalise(input.value).split(/\s+/).filter(Boolean);
        let total = 0;
        for (const { section, items } of groups) {
            let matches = 0;
            for (const { element, text } of items) {
                element.hidden = !words.every((word) => text.includes(word));
                if (element.hidden) {
                    element.open = false;
                } else {
                    matches++;
                }
            }
            section.hidden = words.length > 0 && matches === 0;
            total += matches;
        }

        status.classList.toggle('screen-reader-text', !words.length || total > 0);
        status.textContent = total ? status.dataset.resultsLabel.replace('%d', String(total)) : status.dataset.emptyLabel;
        if (!words.length) {
            status.textContent = '';
        }
    }

    input.addEventListener('input', filterAnswers);
    form.addEventListener('submit', (event) => {
        event.preventDefault();
        filterAnswers();
    });
});
