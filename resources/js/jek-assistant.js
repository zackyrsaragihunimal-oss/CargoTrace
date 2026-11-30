document.querySelectorAll('[data-jek-assistant]').forEach((assistant) => {
    const tabs = assistant.querySelectorAll('[data-jek-tab]');
    const panels = assistant.querySelectorAll('[data-jek-panel]');
    const chips = assistant.querySelectorAll('[data-jek-question]');
    const answerBox = assistant.querySelector('[data-jek-answer-box]');

    tabs.forEach((tab) => {
        tab.addEventListener('click', () => {
            const target = tab.dataset.jekTab;

            tabs.forEach((item) => {
                const active = item.dataset.jekTab === target;
                item.classList.toggle('is-active', active);
                item.setAttribute('aria-selected', String(active));
            });

            panels.forEach((panel) => {
                const active = panel.dataset.jekPanel === target;
                panel.classList.toggle('is-active', active);
                panel.hidden = !active;
            });
        });
    });

    chips.forEach((chip) => {
        chip.addEventListener('click', () => {
            chips.forEach((c) => c.classList.remove('is-selected'));
            chip.classList.add('is-selected');

            if (answerBox) {
                answerBox.textContent = chip.dataset.jekAnswer || '';
                answerBox.hidden = false;
            }
        });
    });
});
