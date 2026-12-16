// CMS: every change here uses the same API as Postman (GET, POST, PUT, DELETE).

const data = {};   // everything loaded from the API: data.projects, data.skills, ...
const LABELS = { projects: 'project', skills: 'skill', experiences: 'entry' };

document.addEventListener('DOMContentLoaded', async () => {
    showSection();
    $('#baseUrl').value = new URL('api', location.href).href;
    ['projects', 'skills', 'experiences'].forEach(setupForm);
    setupPictures();
    setupDragging('projects', $('#projectRows'));
    setupDragging('experiences', $('#journeyRows'));
    try {
        await Promise.all([loadProfile(), load('projects'), load('skills'), load('experiences'), loadMessages()]);
    } catch (error) {
        toast(error.message);
    }
});
window.addEventListener('hashchange', showSection);

// ---------- Helpers ----------

// Calls the API and returns the reply. Throws an error if the API says no.
async function api(method, path, body) {
    const isFile = body instanceof FormData;
    const res = await fetch('api/' + path, {
        method,
        headers: isFile ? {} : { 'Content-Type': 'application/json' },
        body: isFile ? body : body && JSON.stringify(body),
    });
    if (res.status === 401) location.reload();   // signed out: go back to the sign-in page

    const text = await res.text();
    let json;
    try {
        json = JSON.parse(text);
    } catch {   // the server sent a web page (an error page) instead of JSON
        console.error(text);
        const reasons = { 404: 'this file is missing on the server', 413: 'the picture is too big for the server' };
        throw new Error(`Error ${res.status} from api/${path.split('?')[0]}: ${reasons[res.status] || 'the server had a problem. Try again'}.`);
    }
    if (!json.success) throw new Error(json.message);
    return json;
}

function toast(message) {
    $('#toast').textContent = message;
    $('#toast').classList.add('show');
    clearTimeout(toast.timer);
    toast.timer = setTimeout(() => $('#toast').classList.remove('show'), 3500);
}

// Shows the section from the URL (admin.php#skills) and hides the others.
function showSection() {
    const name = location.hash.slice(1) || 'overview';
    document.querySelectorAll('.workspace > section').forEach((s) => s.classList.toggle('hidden', s.id !== name));
    document.querySelectorAll('.sidebar nav a').forEach((a) => a.classList.toggle('active', a.hash === '#' + name));
    window.scrollTo(0, 0);
}

// Asks a question. Returns true if the answer is yes.
function ask(title, text, yesButton, noButton = 'Cancel') {
    const box = $('#confirmBox');
    $('h2', box).textContent = title;
    $('p', box).textContent = text;
    $('[value=yes]', box).textContent = yesButton;
    $('[value=no]', box).textContent = noButton;
    box.returnValue = 'no';
    box.showModal();
    return new Promise((resolve) => {
        box.onclose = () => resolve(box.returnValue === 'yes');
    });
}

// Puts a record's values into the inputs with the same names.
function fillForm(form, record) {
    form.querySelectorAll('[name]').forEach((input) => {
        if (input.type === 'checkbox') input.checked = Boolean(record[input.name]);
        else input.value = record[input.name] ?? '';
    });
}

function readForm(form) {
    const values = {};
    form.querySelectorAll('[name]').forEach((input) => {
        values[input.name] = input.type === 'checkbox' ? input.checked : input.value;
    });
    return values;
}

// ---------- Buttons: <button data-action="edit" data-table="projects" data-id="3"> ----------

const find = (table, id) => data[table].find((row) => row.id === Number(id));

const ACTIONS = {
    add: ({ table, group }) => openForm(table, { category: group }),
    edit: ({ table, id }) => openForm(table, find(table, id)),

    async remove({ table, id }) {
        const row = find(table, id);
        const name = row.title || row.name;
        if (!await ask(`Delete this ${LABELS[table]}?`, `“${name}” will be removed from your site. You can't undo this.`, 'Delete')) return;
        toast((await api('DELETE', `${table}.php?id=${id}`)).message);
        await load(table);
    },

    async star({ id }) {
        await api('PUT', `projects.php?id=${id}`, { is_featured: !find('projects', id).is_featured });
        await load('projects');
        $(`.star[data-id="${id}"]`).focus();
    },

    // Swaps a row with the one above or below it, then saves the new order.
    async move({ table, id, step }) {
        const rows = data[table];
        const from = rows.indexOf(find(table, id));
        const to = from + Number(step);
        [rows[from], rows[to]] = [rows[to], rows[from]];
        await saveOrder(table, rows);
        $(`[data-table="${table}"][data-id="${id}"][data-step="${step}"]`)?.focus();
    },

    async readMessage({ id, read }) {
        await api('PUT', `contact.php?id=${id}`, { is_read: Number(read) });
        await loadMessages();
    },

    async deleteMessage({ id }) {
        if (!await ask('Delete this message?', "You can't undo this.", 'Delete')) return;
        toast((await api('DELETE', `contact.php?id=${id}`)).message);
        await loadMessages();
    },

    undoProfile() {
        fillForm($('#profileForm'), data.profile);
        profileChanged();
    },

    async copy({ input }) {
        await navigator.clipboard.writeText($('#' + input).value);
        toast('Copied.');
    },
};

document.addEventListener('click', async (e) => {
    const button = e.target.closest('[data-action]');
    if (!button) return;
    try {
        await ACTIONS[button.dataset.action](button.dataset);
    } catch (error) {
        toast(error.message);
    }
});

// ---------- Changing the order ----------

// Gives every row its new position and saves the ones that changed.
async function saveOrder(table, rows) {
    const changed = rows.map((row, i) => [row, i + 1]).filter(([row, position]) => row.sort_order !== position);
    await Promise.all(changed.map(([row, position]) => api('PUT', `${table}.php?id=${row.id}`, { sort_order: position })));
    await load(table);
}

// Lets you drag rows by the dots. The order is saved when you let go.
function setupDragging(table, list) {
    let dragged = null;

    list.ondragstart = (e) => {
        dragged = e.target.closest('li');
        dragged.classList.add('dragging');
        e.dataTransfer.setDragImage(dragged, 20, 20);
    };
    list.ondragover = (e) => {
        const row = e.target.closest('li');
        if (!dragged || !row) return;
        e.preventDefault();
        const box = row.getBoundingClientRect();
        const below = e.clientY > box.top + box.height / 2;
        if (row !== dragged) list.insertBefore(dragged, below ? row.nextSibling : row);
    };
    list.ondrop = (e) => e.preventDefault();
    list.ondragend = async () => {
        dragged = null;
        const order = [...list.children].map((li) => find(table, li.dataset.id));
        try {
            await saveOrder(table, order);
        } catch (error) {
            toast(error.message);
        }
    };
}

// ---------- Loading and showing ----------

const DRAW = { projects: drawProjects, skills: drawSkills, experiences: drawJourney };

async function load(table) {
    data[table] = (await api('GET', `${table}.php`)).data;
    DRAW[table]();
    drawOverview();
}

const button = (action, table, id, label, extra = '') =>
    `<button class="btn" data-action="${action}" data-table="${table}" data-id="${id}" ${extra}>${label}</button>`;

// The up and down arrows, Edit and Delete at the end of each row.
function rowButtons(table, id, index) {
    const last = data[table].length - 1;
    return `<div class="row-buttons">
        ${button('move', table, id, '↑', `data-step="-1" aria-label="Move up" ${index === 0 ? 'disabled' : ''}`)}
        ${button('move', table, id, '↓', `data-step="1" aria-label="Move down" ${index === last ? 'disabled' : ''}`)}
        ${button('edit', table, id, 'Edit')}
        ${button('remove', table, id, 'Delete')}
    </div>`;
}

const GRIP = '<span class="grip" draggable="true" title="Drag to change the order" aria-hidden="true">⠿</span>';

function drawProjects() {
    $('#projectRows').innerHTML = data.projects.map((p, i) => `
        <li data-id="${p.id}">
            ${GRIP}
            <div class="cover">${coverHtml(p)}</div>
            <div class="row-text"><button class="row-title" data-action="edit" data-table="projects" data-id="${p.id}">${esc(p.title)}</button><small>${esc(p.category)}${p.tech_stack ? ': ' + esc(p.tech_stack) : ''}</small></div>
            <button class="star" data-action="star" data-id="${p.id}" aria-pressed="${Boolean(p.is_featured)}" aria-label="Star ${esc(p.title)}">★</button>
            ${rowButtons('projects', p.id, i)}
        </li>`).join('') || '<li class="muted">No projects yet. Add your first one.</li>';

    findProjects();

    $('#projectCategories').innerHTML = options(['Web Application', 'Mobile Application', 'Game Development', ...data.projects.map((p) => p.category)]);
}

// The "Find a project" box hides the rows that don't match.
function findProjects() {
    const word = $('#projectFind').value.trim().toLowerCase();
    $('#projectRows').classList.toggle('searching', word !== '');
    document.querySelectorAll('#projectRows li').forEach((li) => li.classList.toggle('hidden', !li.querySelector('.row-text')?.textContent.toLowerCase().includes(word)));
}
$('#projectFind').oninput = findProjects;

function drawJourney() {
    $('#journeyRows').innerHTML = data.experiences.map((e, i) => `
        <li data-id="${e.id}">
            ${GRIP}
            <div class="row-text"><button class="row-title" data-action="edit" data-table="experiences" data-id="${e.id}">${esc(e.title)}</button><small>${esc([e.organization, years(e)].filter(Boolean).join(', '))}</small></div>
            <span class="tag">${esc(e.type)}</span>
            ${rowButtons('experiences', e.id, i)}
        </li>`).join('') || '<li class="muted">Nothing here yet. Start with your school.</li>';
}

function drawSkills() {
    $('#skillGroups').innerHTML = groupSkills(data.skills).map(([group, items]) => `
        <div class="stack-row">
            <h3>${esc(group)}</h3>
            <div class="stack-items">
                ${items.map((s) => `
                    <span class="tech">
                        <button data-action="edit" data-table="skills" data-id="${s.id}" aria-label="Edit ${esc(s.name)}">${skillIcon(s)}${esc(s.name)}</button>
                        <button class="tech-x" data-action="remove" data-table="skills" data-id="${s.id}" aria-label="Delete ${esc(s.name)}">×</button>
                    </span>`).join('')}
                <button class="tech add" data-action="add" data-table="skills" data-group="${esc(group)}" aria-label="Add a skill to ${esc(group)}">+ Add</button>
            </div>
        </div>`).join('') || '<p class="muted">No skills yet. Add your first one.</p>';

    $('#techNames').innerHTML = options(data.skills.map((s) => s.name));
    $('#skillCategories').innerHTML = options(['Languages', 'Frameworks & Libraries', 'Databases', 'Tools & Platforms', ...data.skills.map((s) => s.category)]);
}

const options = (names) => [...new Set(names)].map((name) => `<option value="${esc(name)}">`).join('');

// ---------- Overview ----------

function drawOverview() {
    const { profile: p, projects, skills, experiences, messages } = data;
    if (!p || !projects || !skills || !experiences || !messages) return;   // still loading

    const noPicture = projects.filter((x) => !x.image_url).length;
    const noLink = projects.filter((x) => !x.github_url && !x.demo_url).length;
    const count = (n, word) => `${n} ${word}${n === 1 ? '' : 's'}`;

    // [is it done?, what to do, why, which section]
    const steps = [
        [p.about.length >= 80, 'Write your About me', 'A few sentences are enough.', 'profile'],
        [p.email, 'Add your e-mail', 'Right now, people can only reach you through the contact form.', 'profile'],
        [p.github_url, 'Add your GitHub link', 'It shows as an icon at the top of your site.', 'profile'],
        [p.resume_url, 'Add your résumé link', 'It adds an “Open résumé” button at the top.', 'profile'],
        [projects.length >= 3, 'Add at least 3 projects', `You have ${projects.length}.`, 'projects'],
        [projects.length && !noPicture, 'Add pictures to your projects', `${count(noPicture, 'project')} without a picture yet.`, 'projects'],
        [projects.length && !noLink, 'Link your projects', `${count(noLink, 'project')} without source code or a live demo.`, 'projects'],
        [skills.length >= 5, 'List at least 5 skills', `You have ${skills.length}.`, 'skills'],
    ];
    const todo = steps.filter(([done]) => !done);

    $('#checklist').innerHTML = `
        <h2>${todo.length ? `${steps.length - todo.length} of ${steps.length} steps done` : 'Your portfolio is complete'}</h2>
        <div class="progress">${steps.map((_, i) => `<i class="${i < steps.length - todo.length ? 'on' : ''}"></i>`).join('')}</div>
        <ul>${todo.map(([, title, why, section]) => `
            <li><div class="row-text"><strong>${title}</strong><small>${why}</small></div><a class="btn" href="#${section}">Go to ${section === 'skills' ? 'tech stack' : section}</a></li>`).join('')}
        </ul>`;

    $('#latest').innerHTML = messages.slice(0, 4).map((m) => `
        <a class="latest ${m.is_read ? '' : 'unread'}" href="#messages"><strong>${esc(fullName(m))}</strong><small>${esc(m.subject || m.message.slice(0, 60))}</small></a>`).join('')
        || '<p class="muted">No messages yet.</p>';

    $('#totals').innerHTML = [
        ['projects', projects.length, 'Projects'], ['skills', skills.length, 'Skills'],
        ['experiences', experiences.length, 'Journey'], ['messages', messages.length, 'Messages'],
    ].map(([id, n, name]) => `<a class="panel total" href="#${id}">${name}<b>${n}</b></a>`).join('');
}

// ---------- Profile ----------

async function loadProfile() {
    data.profile = (await api('GET', 'profile.php')).data;
    $('.brand-mark').textContent = initials(`${data.profile.first_name} ${data.profile.last_name}`);
    const form = $('#profileForm');
    fillForm(form, data.profile);
    form.oninput = profileChanged;
    form.onsubmit = saveProfile;
    profileChanged();
    drawOverview();
}

function profileIsChanged() {
    const saved = (name) => (data.profile[name] ?? '').replace(/\r\n/g, '\n');
    return Object.entries(readForm($('#profileForm'))).some(([name, value]) => value !== saved(name));
}

// Runs on every key press: updates the preview and shows the save bar if something changed.
function profileChanged() {
    const p = readForm($('#profileForm'));
    showPicture($('#profileForm'));
    const links = [['E-mail', p.email], ['GitHub', p.github_url], ['LinkedIn', p.linkedin_url], ['Facebook', p.facebook_url]].filter(([, link]) => link);

    $('#profilePreview').innerHTML = `
        <img src="${esc(safeUrl(p.avatar_url) || 'img/profile.jpg')}" alt="" onerror="this.onerror = null; this.src = 'img/profile.jpg'">
        <h3>Hi, I'm ${esc(shortName(p))}.</h3>
        <p class="headline">${esc(p.headline)}</p>
        <p class="muted">${esc(p.tagline)}</p>
        ${p.availability ? `<p class="status"><span class="dot"></span>${esc(p.availability)}</p>` : ''}
        <div class="tags">${links.map(([name]) => `<span class="tag">${name}</span>`).join('')}</div>`;

    $('#saveBar').classList.toggle('hidden', !profileIsChanged());
    $('#saveBar .form-status').textContent = 'You have unsaved changes.';
    $('#saveBar .form-status').classList.remove('err');
}

async function saveProfile(e) {
    e.preventDefault();
    try {
        const reply = await api('PUT', 'profile.php', readForm(e.target));
        toast(reply.message);
        await loadProfile();
    } catch (error) {
        $('#saveBar .form-status').textContent = error.message;
        $('#saveBar .form-status').classList.add('err');
    }
}

// The browser warns you if you close the page before saving.
window.addEventListener('beforeunload', (e) => {
    if (data.profile && profileIsChanged()) e.preventDefault();
});

// ---------- Add / edit pop-ups ----------

const PREVIEW = {
    projects: (p) => {
        $('#projectPreview').innerHTML = projectCard(p);
        drawTech();
        showPicture($('#projects-form'));
    },
    skills: (s) => { $('#skillPreview').innerHTML = s.name ? `<span class="tech">${skillIcon(s)}${esc(s.name)}</span>` : ''; },
};

function setupForm(table) {
    const dialog = $(`#${table}-form`);
    const form = $('form', dialog);

    const close = async () => {
        const changed = JSON.stringify(readForm(form)) !== dialog.dataset.before;
        if (!changed || await ask('Close without saving?', 'What you typed here will be lost.', 'Close without saving', 'Keep editing')) dialog.close();
    };
    $('[data-cancel]', dialog).onclick = close;
    dialog.oncancel = (e) => {   // the Esc key
        if (e.target !== dialog) return;
        e.preventDefault();
        close();
    };

    form.oninput = () => PREVIEW[table]?.({ ...readForm(form), id: Number(dialog.dataset.id) });

    form.onsubmit = async (e) => {
        e.preventDefault();
        if (table === 'projects') addTech();   // include what's still typed in the box
        const { id } = dialog.dataset;
        const save = $('.btn-primary', form);
        save.disabled = true;
        try {
            const reply = id
                ? await api('PUT', `${table}.php?id=${id}`, readForm(form))
                : await api('POST', `${table}.php`, readForm(form));
            dialog.close();
            toast(reply.message);
            await load(table);
        } catch (error) {
            $('.form-status', form).textContent = error.message;
        }
        save.disabled = false;
    };

    // An entry that's still ongoing has no end year.
    if (table === 'experiences') {
        form.oninput = () => {
            form.end_year.disabled = form.is_current.checked;
            if (form.is_current.checked) form.end_year.value = '';
        };
    }
}

// record has an id when editing. Without one, it's something new.
function openForm(table, record) {
    const dialog = $(`#${table}-form`);
    const form = $('form', dialog);

    form.reset();
    form.querySelectorAll('[type=hidden]').forEach((input) => { input.value = ''; });
    if (record.id) fillForm(form, record);
    if (!record.id && table === 'skills') {
        form.category.value = record.category ?? '';
        form.sort_order.value = data.skills.filter((s) => s.category === record.category).length + 1;
    }
    $('.modal-title', dialog).textContent = `${record.id ? 'Edit' : 'Add'} ${LABELS[table]}`;
    $('.form-status', form).textContent = '';

    dialog.dataset.id = record.id ?? '';
    dialog.dataset.before = JSON.stringify(readForm(form));   // to notice unsaved changes
    form.oninput();
    dialog.showModal();
}

// ---------- Tech stack box: one chip per technology ----------

const techInput = $('#techInput');
const techValue = $('#projects-form [name=tech_stack]');   // hidden: "PHP, MySQL"
const techNames = () => techValue.value.split(',').map((name) => name.trim()).filter(Boolean);

function drawTech() {
    $('#techChips').innerHTML = techNames()
        .map((name, i) => `<span class="tag">${esc(name)}<button type="button" data-index="${i}" aria-label="Remove ${esc(name)}">×</button></span>`)
        .join('');
}

function setTech(names) {
    techValue.value = names.join(', ');
    $('#projects-form form').oninput();
}

// Adds what's typed in the box, unless it's already there.
function addTech() {
    const names = techNames();
    techInput.value.split(',').map((name) => name.trim()).filter(Boolean).forEach((name) => {
        if (!names.some((n) => n.toLowerCase() === name.toLowerCase())) names.push(name);
    });
    techInput.value = '';
    setTech(names);
}

techInput.onkeydown = (e) => {
    if (e.key === 'Enter' || e.key === ',') {
        e.preventDefault();
        addTech();
    } else if (e.key === 'Backspace' && techInput.value === '') {
        setTech(techNames().slice(0, -1));
    }
};
techInput.onblur = () => { if (techInput.value.trim()) addTech(); };
$('#techChips').onclick = (e) => {
    if (e.target.dataset.index) setTech(techNames().filter((_, i) => i !== Number(e.target.dataset.index)));
};

// ---------- Pictures: POST api/upload.php ----------

// Shows the picture from the input in the small box.
function showPicture(form) {
    const url = safeUrl($('.picture input[name]', form).value);
    $('.picture-box', form).innerHTML = url ? `<img src="${esc(url)}" alt="">` : 'No picture yet';
    $('[data-remove-picture]', form).classList.toggle('hidden', !url);
}

// Makes big pictures smaller before sending: at most 1600 pixels wide, saved as WebP.
async function shrink(picture) {
    if (picture.type === 'image/gif') return picture;
    try {
        const image = await createImageBitmap(picture);
        const scale = Math.min(1, 1600 / image.width);
        const canvas = document.createElement('canvas');
        canvas.width = Math.round(image.width * scale);
        canvas.height = Math.round(image.height * scale);
        canvas.getContext('2d').drawImage(image, 0, 0, canvas.width, canvas.height);
        const small = await new Promise((resolve) => canvas.toBlob(resolve, 'image/webp', 0.85));
        return small && small.size < picture.size ? small : picture;
    } catch {
        return picture;   // not a picture: the server will explain
    }
}

async function uploadPicture(form, picture) {
    if (!picture) return;
    const input = $('.picture input[name]', form);
    const status = $('.form-status', form);
    const save = $('.btn-primary', form);
    const body = new FormData();

    $('.picture-box', form).textContent = 'Uploading…';
    save.disabled = true;
    try {
        body.append('file', await shrink(picture), 'picture');
        input.value = (await api('POST', 'upload.php', body)).data.url;
        status.textContent = '';
    } catch (error) {
        toast(error.message);
        setTimeout(() => { status.textContent = error.message; });   // after the form has redrawn
    }
    save.disabled = false;
    form.oninput();
}

// Each picture box accepts a chosen file, a dropped file or a pasted screenshot.
function setupPictures() {
    document.querySelectorAll('.picture').forEach((box) => {
        const form = box.closest('form');

        $('[type=file]', box).onchange = (e) => {
            uploadPicture(form, e.target.files[0]);
            e.target.value = '';
        };
        $('[data-remove-picture]', box).onclick = () => {
            $('input[name]', box).value = '';
            form.oninput();
        };
        box.ondragover = (e) => {
            e.preventDefault();
            box.classList.add('over');
        };
        box.ondragleave = () => box.classList.remove('over');
        box.ondrop = (e) => {
            e.preventDefault();
            box.classList.remove('over');
            uploadPicture(form, e.dataTransfer.files[0]);
        };
    });

    document.addEventListener('paste', (e) => {
        const picture = [...e.clipboardData.files].find((file) => file.type.startsWith('image/'));
        const form = $('dialog[open]') ? $('#projects-form[open] form') : $('#profile:not(.hidden) form');
        if (!picture || !form) return;
        e.preventDefault();
        uploadPicture(form, picture);
    });
}

// Ctrl + S saves the form you're in.
document.addEventListener('keydown', (e) => {
    if (!(e.ctrlKey || e.metaKey) || e.key.toLowerCase() !== 's') return;
    const form = $('dialog[open] form:not([method=dialog])') || $('#profile:not(.hidden) form');
    if (!form) return;
    e.preventDefault();
    form.requestSubmit();
});

// ---------- Messages ----------

async function loadMessages() {
    data.messages = (await api('GET', 'contact.php')).data;
    drawMessages();
    drawOverview();
}

function drawMessages() {
    const unread = data.messages.filter((m) => !m.is_read);
    $('#unread').textContent = unread.length;
    $('#unread').classList.toggle('hidden', unread.length === 0);

    const list = $('#unreadOnly').checked ? unread : data.messages;
    $('#inbox').innerHTML = list.map((m) => `
        <details class="panel message ${m.is_read ? '' : 'unread'}" data-id="${m.id}">
            <summary>
                <strong>${esc(fullName(m))}</strong>
                <span>${esc(m.subject || 'No subject')}</span>
                <time>${new Date(m.created_at.replace(' ', 'T')).toLocaleString([], { dateStyle: 'medium', timeStyle: 'short' })}</time>
            </summary>
            <p class="message-text">${esc(m.message)}</p>
            <a class="btn btn-primary" href="mailto:${esc(m.email)}?subject=${encodeURIComponent('Re: ' + (m.subject || 'your message'))}">Reply to ${esc(m.email)}</a>
            <button class="btn" data-action="readMessage" data-id="${m.id}" data-read="0">Mark as unread</button>
            <button class="btn" data-action="deleteMessage" data-id="${m.id}">Delete</button>
        </details>`).join('')
        || `<p class="panel muted">${$('#unreadOnly').checked ? 'No unread messages.' : 'No messages yet. They appear here when someone uses your contact form.'}</p>`;
}

$('#unreadOnly').onchange = drawMessages;

// Opening a message marks it as read.
$('#inbox').addEventListener('toggle', async (e) => {
    const message = data.messages.find((m) => m.id === Number(e.target.dataset.id));
    if (!e.target.open || message.is_read) return;
    message.is_read = 1;
    e.target.classList.remove('unread');
    const unread = data.messages.filter((m) => !m.is_read).length;
    $('#unread').textContent = unread;
    $('#unread').classList.toggle('hidden', unread === 0);
    drawOverview();
    await api('PUT', `contact.php?id=${message.id}`, { is_read: 1 });
}, true);
