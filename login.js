function handleLogin() {
    const form = document.querySelector('#login-form');
    const message = document.querySelector('.login-message');

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        message.textContent = '';

        const data = {
            email: form.email.value.trim(),
            password: form.password.value
        };

        if (!data.email || !data.password) {
            message.textContent = 'Please enter your email and password';
            return;
        }

        fetch('auth.php?action=login', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify(data)
        })
            .then(res => res.json().then(body => ({ ok: res.ok, body })))
            .then(({ ok, body }) => {
                if (!ok) { throw new Error(body.message || 'Login failed'); }
                window.location.href = body.redirect || 'dashboard.html';
            })
            .catch((err) => {
                message.textContent = err.message;
            });
    });
}

// If someone is already logged in, skip the login page.
function redirectIfLoggedIn() {
    fetch('auth.php?action=check', { cache: 'no-store', credentials: 'same-origin' })
        .then(res => { if (res.ok) { window.location.replace('dashboard.html'); } })
        .catch(() => {});
}

window.addEventListener('DOMContentLoaded', () => {
    handleLogin();
    redirectIfLoggedIn();
});