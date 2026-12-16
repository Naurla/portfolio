// Small functions used by both the public page (main.js) and the CMS (admin.js).

const $ = (selector, box = document) => box.querySelector(selector);

// The light / dark button. The choice is remembered in the browser.
document.addEventListener('click', (e) => {
    if (!e.target.closest('[data-theme-toggle]')) return;
    const page = document.documentElement;
    page.dataset.theme = page.dataset.theme === 'dark' ? 'light' : 'dark';
    try { localStorage.setItem('theme', page.dataset.theme); } catch {}
});

// Makes text safe to put inside HTML.
function esc(text) {
    const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' };
    return String(text ?? '').replace(/[&<>"']/g, (c) => map[c]);
}

// Allows only web links and local files like img/photo.png.
function safeUrl(url) {
    return /^(https?:\/\/\S+|[\w./?=-]+)$/i.test(url ?? '') ? url : '';
}

// "PHP, MySQL" -> <span class="tag">PHP</span><span class="tag">MySQL</span>
function tagsHtml(techStack) {
    return String(techStack ?? '').split(',').map((t) => t.trim()).filter(Boolean)
        .map((t) => `<span class="tag">${esc(t)}</span>`).join('');
}

// Puts the name parts together, for example "Jose Nolan B. Iglesia Jr."
function fullName(person) {
    return [person.first_name, person.middle_name, person.last_name, person.suffix].filter(Boolean).join(' ');
}

// The name shown at the top: the first two words of the first name.
function shortName(person) {
    return person.first_name.split(' ').slice(0, 2).join(' ');
}

// "2023 to present", "2024 to 2026", "2026" or "Present"
function years(entry) {
    const { start_year: start, end_year: end, is_current: current } = entry;
    if (current) return start ? `${start} to present` : 'Present';
    return start && end && start !== end ? `${start} to ${end}` : String(start || end || '');
}

// "Jose Nolan" -> "JN"
function initials(name) {
    return name.split(' ').slice(0, 2).map((word) => word.charAt(0).toUpperCase()).join('');
}

// ---------- Projects ----------

// The project's picture, or a small app window drawn in CSS.
const COVERS = ['table', 'dashboard alt', 'cards', 'table alt', 'dashboard', 'cards alt'];

function coverHtml(project) {
    return safeUrl(project.image_url)
        ? `<img src="${esc(project.image_url)}" alt="${esc(project.title)} screenshot">`
        : `<div class="screen ${COVERS[(project.id || 0) % 6]}"></div>`;
}

function projectCard(project) {
    const details = [project.role, project.year].filter(Boolean).join(', ');
    return `
        <article class="project" data-id="${project.id || ''}">
            <div class="cover">${coverHtml(project)}</div>
            <div class="project-body">
                <h3><button type="button">${esc(project.title || 'Project title')}</button></h3>
                <p class="project-details">${esc(details || project.category)}</p>
                <p>${esc(project.summary)}</p>
                <div class="tags">${tagsHtml(project.tech_stack)}</div>
                <span class="project-more" aria-hidden="true">View details</span>
            </div>
        </article>`;
}

// ---------- Tech stack ----------

// Returns [['Languages', [skill, skill]], ['Databases', [skill]], ...]
function groupSkills(skills) {
    const groups = {};
    [...skills].sort((a, b) => a.sort_order - b.sort_order || a.id - b.id)
        .forEach((skill) => (groups[skill.category] ??= []).push(skill));
    return Object.entries(groups);
}

// These logos are black, so they're inverted in dark mode.
const DARK_LOGOS = ['github', 'express', 'nextjs', 'vercel', 'apple', 'flask', 'rust', 'socketio', 'threejs', 'markdown', 'unity', 'bash'];

function skillIcon(skill) {
    const name = (skill.icon || skill.name).toLowerCase().replace(/[^a-z0-9]/g, '');
    return `<img class="${DARK_LOGOS.includes(name) ? 'invert' : ''}" alt="" width="22" height="22"
        data-letter="${esc(skill.name.charAt(0).toUpperCase())}"
        src="https://cdn.jsdelivr.net/gh/devicons/devicon@latest/icons/${name}/${name}-original.svg">`;
}

// Some logos only exist as "-plain". If that fails too, show the first letter.
document.addEventListener('error', (e) => {
    const img = e.target;
    if (!img.dataset?.letter) return;
    if (img.src.includes('-original')) {
        img.src = img.src.replace('-original', '-plain');
    } else {
        const letter = document.createElement('span');
        letter.className = 'tech-letter';
        letter.textContent = img.dataset.letter;
        img.replaceWith(letter);
    }
}, true);
