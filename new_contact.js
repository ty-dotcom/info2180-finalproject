function loadUsers(){
    const url = 'dolphin_crm.php?context=user_options';
    const select = document.querySelector('#assigned_to');
    fetch(url)
        .then(res => {
            if (res.status === 401){
                window.location.replace('login.html');
                throw new Error("Not logged in");
            }
            if (!res.ok){
                throw new Error("Could not load the list of users");
            }
            return res.json();
        })
        .then(data => {
            data.users.forEach((user)=>{
                const option = document.createElement('option');
                option.value = user.id;
                option.textContent = `${user.firstname} ${user.lastname}`;
                select.appendChild(option);
            })
        })
        .catch((err) => {
            showResult(err.message, true);
        });
}

function showResult(message, isError){
    const container = document.querySelector('.results');
    container.classList.remove('success');
    container.classList.remove('error');
    container.classList.add(isError ? 'error' : 'success');
    container.textContent = message;
}

function submitFormData(){
    const form = document.querySelector('form');
    form.addEventListener('submit', (event)=>{
        event.preventDefault();

        const formInput = new FormData(form);
        const data = Object.fromEntries(formInput.entries());
        const sanitized = {};

        for (const [key, value] of Object.entries(data)){
            sanitized[key] = value.trim();
        };

        addNewContact(sanitized);
    })
}

function addNewContact(contact){
    const url = 'dolphin_crm.php?context=add_contact';
    const form = document.querySelector('form');
    const button = document.querySelector('.saveUserBtn');
    button.disabled = true;
    fetch(url, {
        method: 'POST',
        headers: {'Content-Type':'application/json'},
        body: JSON.stringify(contact)
    })
        .then(res => {
            return res.json().then(result => {
                if (!res.ok){
                    throw new Error(result.message);
                }
                return result;
            });
        })
        .then((result) => {
            showResult(result.message, false);
            form.reset();
        })
        .catch((err) => {
            showResult(err.message, true);
        })
        .finally(() => {
            button.disabled = false;
        });
}

window.onload = function(){
    loadUsers();
    submitFormData();
}