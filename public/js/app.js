const menuButton = document.querySelector('.menu-button');
menuButton.addEventListener('click', () => {
    const open = menuButton.getAttribute('aria-expanded') === 'true';
    menuButton.setAttribute('aria-expanded', String(!open));
});

document.querySelectorAll('[data-video]').forEach((button) => {
    button.addEventListener('click', () => {
        const video = document.querySelector('#tour');
        video.src = button.dataset.video;
        video.play();
    });
});

document.querySelectorAll('[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (!window.confirm(form.dataset.confirm)) {
            event.preventDefault();
        }
    });
});

document.querySelector('[data-print]')?.addEventListener('click', () => window.print());

// Live total on the checkout page. The server always computes the real one.
const seats = document.querySelector('[data-price]');
seats?.addEventListener('input', () => {
    const count = Math.min(Number(seats.max), Math.max(1, Number.parseInt(seats.value, 10) || 1));
    const cents = count * Number(seats.dataset.price);
    const decimals = cents % 100 === 0 ? 0 : 2;
    document.querySelector('#total').textContent =
        `${(cents / 100).toFixed(decimals).replace(/\B(?=(\d{3})+(?!\d))/g, ' ')} MAD`;
});
