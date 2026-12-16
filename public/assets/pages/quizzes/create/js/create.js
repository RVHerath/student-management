(() => {
    const list = document.getElementById('questions');
    const template = document.getElementById('questionTemplate');
    const addQuestionButton = document.getElementById('addQuestion');

    if (!list || !template || !addQuestionButton) {
        return;
    }

    const refresh = () => {
        [...list.querySelectorAll('[data-question]')].forEach((card, index) => {
            card.querySelector('[data-number]').textContent = index + 1;
            const type = card.querySelector('.question-type').value;
            card.querySelector('.options-fields').hidden = type !== 'mcq';
            card.querySelector('.correct-answer-field').hidden = type === 'essay';
        });
    };

    const addQuestion = () => {
        const index = Date.now() + Math.floor(Math.random() * 1000);
        const card = template.content.firstElementChild.cloneNode(true);

        card.querySelectorAll('[data-field]').forEach((field) => {
            field.name = `questions[${index}][${field.dataset.field}]`;
        });
        card.querySelectorAll('[data-option]').forEach((field) => {
            field.name = `questions[${index}][options][]`;
        });

        list.append(card);
        refresh();
    };

    addQuestionButton.addEventListener('click', addQuestion);
    list.addEventListener('click', (event) => {
        const removeButton = event.target.closest('.remove-question');

        if (removeButton) {
            const cards = list.querySelectorAll('[data-question]');
            if (cards.length > 1) removeButton.closest('[data-question]').remove();
            refresh();
        }
    });
    list.addEventListener('change', (event) => {
        if (event.target.matches('.question-type')) refresh();
    });

    refresh();
})();
