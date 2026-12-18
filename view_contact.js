const contactId = new URLSearchParams(window.location.search).get('id');

// ---------- helpers ----------

// Calls the server, parses the JSON reply, and throws an Error with the
// server's message if the HTTP status is not OK 
async function api(url, options) {
    const res = await fetch(url, options);
    let data = {};
    try {
        data = await res.json();
    } catch (e) {
        throw new Error('Unexpected server response');
    }
    if (!res.ok) {
        throw new Error(data.message || 'Request failed');
    }
    return data;
}

function postJSON(context, body) {
    return api(`dolphin_crm.php?context=${context}`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(body)
    });
}


function formatDate(mysqlDate) {
    if (!mysqlDate) return '';
    const d = new Date(mysqlDate.replace(' ', 'T'));
    return d.toLocaleDateString('en-US', { year: 'numeric', month: 'long', day: 'numeric' });
}


function formatDateTime(mysqlDate) {
    if (!mysqlDate) return '';
    const d = new Date(mysqlDate.replace(' ', 'T'));
    return d.toLocaleDateString('en-US', { year: 'numeric', month: 'long', day: 'numeric' })
        + ' at '
        + d.toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit' });
}


function showMessage(text, isError, boxId = 'message') {
    const box = document.getElementById(boxId);
    box.textContent = text;                       
    box.className = 'message ' + (isError ? 'error' : 'success');
}


async function loadContact() {
    try {
        const data = await api(`dolphin_crm.php?context=contact_details&id=${encodeURIComponent(contactId)}`);
        const c = data.contact;

        // textContent (not innerHTML) means a name like "<script>" is shown as
        // plain text instead of being run, which protects against XSS.
        const title = c.title ? c.title + ' ' : '';
        document.getElementById('contact-name').textContent = `${title}${c.firstname} ${c.lastname}`;
        document.getElementById('contact-created').textContent =
            `Created on ${formatDate(c.created_at)} by ${c.created_by_name || 'Unknown'}`;
        document.getElementById('contact-updated').textContent =
            `Updated on ${formatDate(c.updated_at)}`;
        document.getElementById('contact-email').textContent = c.email;
        document.getElementById('contact-telephone').textContent = c.telephone;
        document.getElementById('contact-company').textContent = c.company;
        document.getElementById('contact-assigned').textContent = c.assigned_to_name || 'Unassigned';
        document.getElementById('note-heading').textContent = `Add a note about ${c.firstname}`;

        // The switch button always offers the OPPOSITE of the current type.
        const switchBtn = document.getElementById('btn-switch');
        switchBtn.textContent = c.type === 'Sales Lead' ? 'Switch to Support' : 'Switch to Sales Lead';
    } catch (err) {
        document.getElementById('contact-name').textContent = 'Contact not found';
        showMessage(err.message, true);
    }
}

async function loadNotes() {
    const list = document.getElementById('notes-list');
    try {
        const data = await api(`dolphin_crm.php?context=get_notes&id=${encodeURIComponent(contactId)}`);
        list.innerHTML = '';                      

        if (data.notes.length === 0) {
            list.textContent = 'No notes yet.';
            return;
        }

        data.notes.forEach(note => {
            
            const item = document.createElement('div');
            item.className = 'note';

            const author = document.createElement('strong');
            author.textContent = note.author || 'Unknown user';

            const comment = document.createElement('p');
            comment.textContent = note.comment;

            const date = document.createElement('small');
            date.textContent = formatDateTime(note.created_at);

            item.append(author, comment, date);
            list.appendChild(item);
        });
    } catch (err) {
        showMessage(err.message, true);
    }
}


async function assignToMe() {
    try {
        const data = await postJSON('assign_to_me', { id: contactId });
        showMessage(data.message, false);
        loadContact();                            
    } catch (err) {
        showMessage(err.message, true);
    }
}

async function switchType() {
    try {
        const data = await postJSON('switch_type', { id: contactId });
        showMessage(data.message, false);
        loadContact();                            
    } catch (err) {
        showMessage(err.message, true);
    }
}

async function addNote(event) {
    event.preventDefault();                       
    const textarea = document.getElementById('note-comment');
    const button = document.querySelector('#note-form button[type="submit"]');
    const comment = textarea.value.trim();

    
    if (comment === '') {
        showMessage('Please enter a note before saving.', true, 'note-message');
        return;
    }

    button.disabled = true;
    try {
        const data = await postJSON('add_note', { id: contactId, comment: comment });
        textarea.value = '';
        showMessage(data.message, false, 'note-message');
        await loadNotes();                              
        loadContact();                            
    } catch (err) {
        showMessage(err.message, true, 'note-message');
    } finally {
        button.disabled = false;
    }
}


document.addEventListener('DOMContentLoaded', () => {
    if (!contactId) {
        document.getElementById('contact-name').textContent = 'No contact selected';
        return;
    }
    document.getElementById('btn-assign').addEventListener('click', assignToMe);
    document.getElementById('btn-switch').addEventListener('click', switchType);
    document.getElementById('note-form').addEventListener('submit', addNote);
    loadContact();
    loadNotes();
});