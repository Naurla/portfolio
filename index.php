<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jose Nolan Iglesia | Portfolio</title>
    <meta name="description" content="Portfolio of Jose Nolan Gamaliel B. Iglesia, Computer Science student and full-stack web developer from Zamboanga City.">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'><rect width='32' height='32' rx='7' fill='%231f6b45'/><text x='16' y='21.5' text-anchor='middle' font-family='Arial' font-weight='700' font-size='15' fill='%23ffffff'>JN</text></svg>">
    <link rel="stylesheet" href="css/style.css?v=7">
    <script>
        // Use the light or dark choice from last time.
        try { document.documentElement.dataset.theme = localStorage.getItem('theme') || 'light'; } catch {}
    </script>
</head>
<body>

<header class="nav">
    <div class="container nav-inner">
        <a href="#home" class="brand"><span class="brand-mark">JN</span><span data-bind="short_name">Jose Nolan</span></a>
        <nav class="nav-links" id="navLinks">
            <a href="#about">About</a>
            <a href="#stack">Tech stack</a>
            <a href="#projects">Projects</a>
            <a href="#journey">Journey</a>
            <a href="#contact">Contact</a>
            <a href="admin.php" class="nav-cms">CMS</a>
        </nav>
        <button class="theme-toggle" data-theme-toggle aria-label="Switch between light and dark" title="Light or dark"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18zm0 2.2v13.6a6.8 6.8 0 0 1 0-13.6z"/></svg></button>
        <button class="nav-toggle" id="navToggle" aria-label="Menu" aria-expanded="false"><span></span><span></span><span></span></button>
    </div>
</header>

<main>
    <section class="hero" id="home">
        <div class="container hero-grid">
            <div class="hero-text">
                <h1>Hi, I'm <span data-bind="short_name">Jose Nolan</span>.</h1>
                <p class="headline" data-bind="headline">Computer Science Student &amp; Full-Stack Developer</p>
                <p class="lead" data-bind="tagline">I build practical web systems with PHP, MySQL and JavaScript.</p>
                <p class="status"><span class="dot"></span><span data-bind="availability">Open to opportunities</span></p>
                <div class="hero-actions">
                    <a href="#projects" class="btn btn-primary">See my projects</a>
                    <a href="#contact" class="btn">Contact me</a>
                    <a href="#" class="btn hidden" id="resumeBtn" target="_blank" rel="noopener">Open résumé</a>
                </div>
                <div class="socials" id="heroSocials"></div>
            </div>
            <div class="photo"><img id="avatar" src="img/profile.jpg" alt="" width="460" height="460"></div>
        </div>
    </section>

    <section class="section" id="about">
        <div class="container split">
            <h2>About me</h2>
            <div>
                <p class="about-text" data-bind="about"></p>
                <dl class="facts" id="facts"></dl>
            </div>
        </div>
    </section>

    <section class="section" id="stack">
        <div class="container split">
            <h2>Tech stack</h2>
            <div id="stackList"><div class="loading"></div></div>
        </div>
    </section>

    <section class="section" id="projects">
        <div class="container">
            <div class="section-head">
                <h2>Projects</h2>
                <label class="search"><span class="sr-only">Search projects</span><input type="search" id="projectSearch" placeholder="Search by name or tech"></label>
            </div>
            <div class="filters"><div id="filters"></div><span id="resultText" role="status"></span></div>
            <div class="project-grid" id="projectGrid"><div class="loading tall"></div></div>
        </div>
    </section>

    <section class="section" id="journey">
        <div class="container split">
            <h2>Education and experience</h2>
            <ol class="timeline" id="timeline"></ol>
        </div>
    </section>

    <section class="section" id="contact">
        <div class="container contact-grid">
            <div>
                <h2>Let's build something</h2>
                <p class="muted">Have an internship, a project or a question? Send me a message and I'll reply by e-mail.</p>
                <ul class="contact-list" id="contactList"></ul>
            </div>
            <form class="panel fields" id="contactForm">
                <label>First name<input name="first_name" required maxlength="80" autocomplete="given-name"></label>
                <label>Last name<input name="last_name" required maxlength="80" autocomplete="family-name"></label>
                <label class="full">E-mail<input name="email" type="email" required maxlength="160" autocomplete="email"></label>
                <label class="full">Subject<input name="subject" maxlength="160"></label>
                <label class="full">Message<textarea name="message" rows="6" required maxlength="5000"></textarea></label>
                <label class="sr-only" aria-hidden="true">Leave this empty<input name="website" tabindex="-1" autocomplete="off"></label>
                <button class="btn btn-primary">Send message</button>
                <p class="form-status full" id="contactStatus" role="status"></p>
            </form>
        </div>
    </section>
</main>

<footer class="footer">
    <div class="container footer-inner">
        <p>© <span id="year"></span> <span data-bind="full_name">Jose Nolan Gamaliel B. Iglesia</span></p>
        <p>Built with plain PHP, MySQL and JavaScript. <a href="api/portfolio.php">REST API</a></p>
        <p><a href="#home">Back to top</a></p>
    </div>
</footer>

<!-- Project details pop-up -->
<dialog class="modal" id="projectModal" aria-labelledby="modalTitle">
    <form method="dialog"><button class="modal-x" aria-label="Close">×</button></form>
    <div class="cover" id="modalCover"></div>
    <div class="modal-body">
        <h3 id="modalTitle"></h3>
        <p class="project-details" id="modalDetails"></p>
        <p class="modal-text" id="modalText"></p>
        <div class="tags" id="modalTags"></div>
        <div class="modal-links" id="modalLinks"></div>
    </div>
    <div class="modal-nav">
        <button class="btn" id="modalPrevious">Previous project</button>
        <button class="btn" id="modalNext">Next project</button>
    </div>
</dialog>

<script src="javascript/helpers.js?v=7"></script>
<script src="javascript/main.js?v=7"></script>
</body>
</html>
