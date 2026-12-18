(function () {
    document.documentElement.style.visibility = 'hidden';

    function checkSession() {
        fetch('auth.php?action=check', { cache: 'no-store', credentials: 'same-origin' })
            .then(function (res) {
                if (!res.ok) { throw new Error('not logged in'); }
                document.documentElement.style.visibility = 'visible';
            })
            .catch(function () {
                window.location.replace('login.html');
            });
    }

    checkSession();
    window.addEventListener('pageshow', function (e) {
        if (e.persisted) { checkSession(); }
    });
})();