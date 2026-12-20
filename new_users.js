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
        
        addNewUser(sanitized);
    })
}

function showResult(message, isError){
    const container = document.querySelector('.results');
    container.classList.remove('success');
    container.classList.remove('error');
    container.classList.add(isError ? 'error' : 'success');
    container.textContent = message;
}

function addNewUser(user){
    const url = `dolphin_crm.php?context=add_user`;
    const form = document.querySelector('form');
    const button = document.querySelector('.saveUserBtn');
    button.disabled = true;
    
    fetch(url, {
        method: 'POST',
        headers: {'Content-Type':'application/json'},
        body: JSON.stringify(user)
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
            form.reset();
            showResult(result.message, false);
        })
        .catch((err) => {
            showResult(err.message, true);
        })
        .finally(() => {
            button.disabled = false;
        });
}


window.onload = function(){
    submitFormData();
}