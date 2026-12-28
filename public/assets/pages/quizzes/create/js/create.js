(() => {
    const list = document.getElementById('questions');
    const template = document.getElementById('questionTemplate');
    const addQuestionButton = document.getElementById('addQuestion');

    if (!list || !template || !addQuestionButton) {
        return;
    }

    let nextQuestionIndex = 0;
    list.querySelectorAll('[data-question] [name]').forEach((field) => {
        const match = field.name.match(/^questions\[(\d+)\]/);
        if (match) nextQuestionIndex = Math.max(nextQuestionIndex, Number(match[1]) + 1);
    });

    const refresh = () => {
        [...list.querySelectorAll('[data-question]')].forEach((card, index) => {
            card.querySelector('[data-number]').textContent = index + 1;
            const type = card.querySelector('.question-type').value;
            const correctAnswer = card.querySelector('.correct-answer-input');
            const correctAnswerField = card.querySelector('.correct-answer-field');
            const previousValue = correctAnswer.value;
            const answers = type === 'mcq'
                ? [...card.querySelectorAll('[data-option]')]
                    .map((option) => option.value.trim())
                    .filter(Boolean)
                : type === 'true_false' ? ['true', 'false'] : [];

            correctAnswer.replaceChildren(new Option('Select the correct answer', ''));
            answers.forEach((answer) => {
                const label = type === 'true_false'
                    ? answer.charAt(0).toUpperCase() + answer.slice(1)
                    : answer;
                correctAnswer.add(new Option(label, answer));
            });
            if (answers.includes(previousValue)) correctAnswer.value = previousValue;

            correctAnswer.required = type !== 'essay';
            correctAnswer.disabled = type === 'essay';
            correctAnswer.setCustomValidity(
                type === 'mcq' && answers.length < 2
                    ? 'Add at least two answer options.'
                    : ''
            );
            card.querySelector('.options-fields').hidden = type !== 'mcq';
            correctAnswerField.hidden = type === 'essay';
        });
    };

    const addQuestion = () => {
        const index = nextQuestionIndex++;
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
    list.addEventListener('input', (event) => {
        if (event.target.matches('[data-option]')) refresh();
    });

    refresh();
})();
