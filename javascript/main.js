// Public page: loads everything from GET api/portfolio.php and puts it on the page.

let projects = [];
let shown = [];   // the projects that match the filter and search
let category = 'All';
let search = '';

document.addEventListener('DOMContentLoaded', async () => {
    $('#year').textContent = new Date().getFullYear();
    setupMenu();
    setupContactForm();

    try {
        const res = await fetch('api/portfolio.php');
        const json = await res.json();
        if (!json.success) throw new Error(json.message);

        projects = json.data.projects;
        showProfile(json.data.profile, json.data.experiences);
        showSkills(json.data.skills);
        showFilters();
        showProjects();
        showTimeline(json.data.experiences);
    } catch (error) {
        console.error(error);
        $('#stackList').innerHTML = '';
        $('#projectGrid').innerHTML = `<p class="empty">Couldn't load the portfolio. ${esc(error.message)}</p>`;
    }
});

// ---------- Profile, about and contact details ----------

const ICONS = {
    GitHub: '<path d="M12 .5A11.5 11.5 0 0 0 .5 12a11.5 11.5 0 0 0 7.86 10.92c.58.1.79-.25.79-.56v-2c-3.2.7-3.87-1.37-3.87-1.37-.52-1.33-1.28-1.68-1.28-1.68-1.04-.71.08-.7.08-.7 1.16.08 1.77 1.19 1.77 1.19 1.03 1.76 2.7 1.25 3.36.96.1-.75.4-1.25.73-1.54-2.56-.29-5.25-1.28-5.25-5.68 0-1.26.45-2.28 1.19-3.09-.12-.29-.52-1.46.11-3.05 0 0 .97-.31 3.17 1.18a11 11 0 0 1 5.77 0c2.2-1.49 3.17-1.18 3.17-1.18.63 1.59.23 2.76.11 3.05.74.81 1.19 1.83 1.19 3.09 0 4.41-2.69 5.38-5.26 5.67.41.36.78 1.06.78 2.14v3.17c0 .31.21.67.8.56A11.5 11.5 0 0 0 23.5 12 11.5 11.5 0 0 0 12 .5z"/>',
    LinkedIn: '<path d="M20.45 20.45h-3.56v-5.57c0-1.33-.02-3.04-1.85-3.04-1.85 0-2.14 1.45-2.14 2.94v5.67H9.35V9h3.41v1.56h.05c.48-.9 1.64-1.85 3.37-1.85 3.6 0 4.27 2.37 4.27 5.46v6.28zM5.34 7.43a2.06 2.06 0 1 1 0-4.13 2.06 2.06 0 0 1 0 4.13zM7.12 20.45H3.56V9h3.56v11.45zM22.22 0H1.77C.79 0 0 .77 0 1.73v20.54C0 23.23.79 24 1.77 24h20.45c.98 0 1.78-.77 1.78-1.73V1.73C24 .77 23.2 0 22.22 0z"/>',
    Facebook: '<path d="M24 12.07C24 5.4 18.63 0 12 0S0 5.4 0 12.07C0 18.1 4.39 23.1 10.13 24v-8.44H7.08v-3.49h3.04V9.41c0-3.02 1.8-4.7 4.54-4.7 1.31 0 2.68.24 2.68.24v2.97h-1.51c-1.49 0-1.95.93-1.95 1.88v2.26h3.33l-.53 3.49h-2.8V24C19.61 23.1 24 18.1 24 12.07z"/>',
    'E-mail': '<path d="M20 4H4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2zm0 4-8 5-8-5V6l8 5 8-5z"/>',
    Phone: '<path d="M6.6 10.8a15.1 15.1 0 0 0 6.6 6.6l2.2-2.2a1 1 0 0 1 1-.25 11.4 11.4 0 0 0 3.6.57 1 1 0 0 1 1 1V20a1 1 0 0 1-1 1A17 17 0 0 1 3 4a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1c0 1.25.2 2.45.57 3.57a1 1 0 0 1-.25 1z"/>',
    Location: '<path d="M12 2a7 7 0 0 0-7 7c0 5.25 7 13 7 13s7-7.75 7-13a7 7 0 0 0-7-7zm0 9.5A2.5 2.5 0 1 1 12 6.5a2.5 2.5 0 0 1 0 5z"/>',
};
const icon = (name) => `<svg viewBox="0 0 24 24" aria-hidden="true">${ICONS[name]}</svg>`;

function showProfile(p, experiences) {
    const location = [p.city, p.country].filter(Boolean).join(', ');
    const values = { ...p, full_name: fullName(p), short_name: shortName(p) };

    // Fill every element that has data-bind="column_name".
    document.querySelectorAll('[data-bind]').forEach((el) => {
        if (values[el.dataset.bind]) el.textContent = values[el.dataset.bind];
    });
    document.title = `${shortName(p)} | Portfolio`;
    $('.brand-mark').textContent = initials(`${p.first_name} ${p.last_name}`);

    // If the photo can't be loaded, go back to img/profile.jpg.
    const avatar = $('#avatar');
    avatar.alt = fullName(p);
    avatar.onerror = () => { avatar.onerror = null; avatar.src = 'img/profile.jpg'; };
    if (safeUrl(p.avatar_url)) avatar.src = p.avatar_url;

    if (safeUrl(p.resume_url)) {
        $('#resumeBtn').href = p.resume_url;
        $('#resumeBtn').classList.remove('hidden');
    }

    const school = experiences.find((e) => e.type === 'education');
    const facts = [
        ['Studying', school && `${school.title} at ${school.organization}`],
        ['Based in', location],
    ].filter(([, text]) => text);
    $('#facts').innerHTML = facts.map(([name, text]) => `<div><dt>${name}</dt><dd>${esc(text)}</dd></div>`).join('');

    // [name, link, text to show]. Anything left empty in the CMS is skipped.
    const links = [
        ['E-mail', p.email && 'mailto:' + p.email, p.email],
        ['Phone', p.phone && 'tel:' + p.phone.replace(/[^\d+]/g, ''), p.phone],
        ['GitHub', safeUrl(p.github_url), p.github_url.replace(/^https?:\/\/(www\.)?/, '')],
        ['LinkedIn', safeUrl(p.linkedin_url), 'Connect with me'],
        ['Facebook', safeUrl(p.facebook_url), 'Message me'],
    ].filter(([, link]) => link);

    $('#heroSocials').innerHTML = links.filter(([name]) => name !== 'Phone')
        .map(([name, link]) => `<a href="${esc(link)}" target="_blank" rel="noopener" aria-label="${name}" title="${name}">${icon(name)}</a>`)
        .join('');

    $('#contactList').innerHTML = links
        .map(([name, link, text]) => `<li>${icon(name)}<a href="${esc(link)}" target="_blank" rel="noopener">${esc(text)}</a>${name === 'E-mail' ? '<button type="button" id="copyEmail">Copy</button>' : ''}</li>`)
        .join('')
        + (location ? `<li>${icon('Location')}${esc(location)}</li>` : '');

    if (p.email) {
        $('#copyEmail').onclick = async (e) => {
            await navigator.clipboard.writeText(p.email);
            e.target.textContent = 'Copied';
        };
    }
}

// ---------- Tech stack ----------

// A skill used in your projects is a button: clicking it shows those projects.
function skillHtml(skill) {
    const name = skill.name.toLowerCase();
    const used = projects.filter((p) => p.tech_stack.toLowerCase().split(',').some((t) => t.trim() === name)).length;
    const content = `${skillIcon(skill)}${esc(skill.name)}`;
    return used
        ? `<button class="tech" data-tech="${esc(skill.name)}" title="Show projects that use ${esc(skill.name)}">${content} <small>${used}</small></button>`
        : `<span class="tech">${content}</span>`;
}

function showSkills(skills) {
    $('#stackList').innerHTML = groupSkills(skills).map(([name, items]) => `
        <div class="stack-row">
            <h3>${esc(name)}</h3>
            <div class="stack-items">
                ${items.map(skillHtml).join('')}
            </div>
        </div>`).join('') || '<p class="empty">No skills yet. Add some in the CMS.</p>';

    $('#stackList').onclick = (e) => {
        const button = e.target.closest('[data-tech]');
        if (!button) return;
        $('#projectSearch').value = button.dataset.tech;
        search = button.dataset.tech.toLowerCase();
        category = 'All';
        showFilters();
        showProjects();
        $('#projects').scrollIntoView();
    };
}

// ---------- Projects ----------

function showFilters() {
    const names = ['All', ...new Set(projects.map((p) => p.category))];
    const count = (name) => projects.filter((p) => name === 'All' || p.category === name).length;
    $('#filters').innerHTML = names
        .map((name) => `<button class="filter" aria-pressed="${name === category}" data-name="${esc(name)}">${esc(name)}<span>${count(name)}</span></button>`)
        .join('');

    $('#filters').onclick = (e) => {
        const button = e.target.closest('[data-name]');
        if (!button) return;
        category = button.dataset.name;
        showFilters();
        showProjects();
    };
    $('#projectSearch').oninput = (e) => {
        search = e.target.value.trim().toLowerCase();
        showProjects();
    };
}

function showProjects() {
    const list = projects.filter((p) => {
        const text = `${p.title} ${p.summary} ${p.tech_stack} ${p.category}`.toLowerCase();
        return (category === 'All' || p.category === category) && text.includes(search);
    });

    // On the full list, the first featured project moves to the top and is shown large.
    const showAll = category === 'All' && !search;
    const top = showAll && list.find((p) => p.is_featured);
    if (top) list.unshift(...list.splice(list.indexOf(top), 1));

    shown = list;
    $('#resultText').textContent = showAll ? '' : `Showing ${list.length} of ${projects.length}`;
    const grid = $('#projectGrid');
    grid.classList.toggle('has-top', Boolean(top));
    grid.innerHTML = list.map(projectCard).join('') || '<p class="empty">No projects match. Try another word or category.</p>';
    grid.onclick = (e) => {
        const card = e.target.closest('.project');
        if (card) openProject(projects.find((p) => p.id === Number(card.dataset.id)));
    };
}

function openProject(p) {
    $('#modalCover').innerHTML = coverHtml(p);
    $('#modalTitle').textContent = p.title;
    $('#modalDetails').textContent = [p.category, p.role, p.year].filter(Boolean).join(', ');
    $('#modalText').textContent = p.description || p.summary;
    $('#modalTags').innerHTML = tagsHtml(p.tech_stack);
    $('#modalLinks').innerHTML =
        (safeUrl(p.demo_url) ? `<a class="btn btn-primary" href="${esc(p.demo_url)}" target="_blank" rel="noopener">Open live demo</a>` : '')
        + (safeUrl(p.github_url) ? `<a class="btn" href="${esc(p.github_url)}" target="_blank" rel="noopener">View source code</a>` : '');

    // Previous / Next go through the projects that are showing.
    const step = (by) => openProject(shown[(shown.indexOf(p) + by + shown.length) % shown.length]);
    $('#modalPrevious').onclick = () => step(-1);
    $('#modalNext').onclick = () => step(1);
    $('.modal-nav').classList.toggle('hidden', shown.length < 2);

    const modal = $('#projectModal');
    modal.onkeydown = (e) => {
        if (e.key === 'ArrowLeft') step(-1);
        if (e.key === 'ArrowRight') step(1);
    };
    if (!modal.open) modal.showModal();
    modal.scrollTop = 0;
    modal.onclick = (e) => { if (e.target === modal) modal.close(); };   // click outside to close
}

// ---------- Education and experience ----------

function showTimeline(entries) {
    $('#timeline').innerHTML = entries.map((e) => `
        <li>
            <h3>${esc(e.title)}</h3>
            <p class="timeline-place">${esc([e.organization, years(e)].filter(Boolean).join(', '))}</p>
            <p class="muted">${esc(e.description)}</p>
        </li>`).join('');
    $('#journey').classList.toggle('hidden', entries.length === 0);
}

// ---------- Contact form: POST api/contact.php ----------

function setupContactForm() {
    const form = $('#contactForm');
    const status = $('#contactStatus');
    const button = $('button', form);

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        button.disabled = true;
        status.className = 'form-status full';
        status.textContent = 'Sending…';

        try {
            const res = await fetch('api/contact.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(Object.fromEntries(new FormData(form))),
            });
            const json = await res.json();
            status.textContent = json.message;
            status.classList.add(json.success ? 'ok' : 'err');
            if (json.success) form.reset();
        } catch {
            status.textContent = "Your message wasn't sent. Check your connection and try again.";
            status.classList.add('err');
        }
        button.disabled = false;
    });
}

// ---------- Menu ----------

function setupMenu() {
    const links = $('#navLinks');
    const toggle = $('#navToggle');
    const setOpen = (open) => {
        links.classList.toggle('open', open);
        toggle.setAttribute('aria-expanded', open);
    };
    toggle.onclick = () => setOpen(!links.classList.contains('open'));
    links.onclick = () => setOpen(false);

    // Highlight the section you're looking at.
    const watcher = new IntersectionObserver((sections) => {
        sections.filter((s) => s.isIntersecting).forEach((s) => {
            links.querySelectorAll('a').forEach((a) => a.classList.toggle('active', a.getAttribute('href') === '#' + s.target.id));
        });
    }, { rootMargin: '-45% 0px -50% 0px' });
    document.querySelectorAll('main section').forEach((section) => watcher.observe(section));
}
