(() => {
    const timer = document.getElementById('quizTimer');

    if (!timer) {
        return;
    }

    const expires = Number(timer.dataset.expires) * 1000;
    const update = () => {
        const seconds = Math.max(0, Math.floor((expires - Date.now()) / 1000));
        timer.querySelector('strong').textContent = `${String(Math.floor(seconds / 60)).padStart(2, '0')}:${String(seconds % 60).padStart(2, '0')}`;
        if (seconds === 0) timer.classList.add('timer-expired');
    };

    update();
    window.setInterval(update, 1000);
})();
