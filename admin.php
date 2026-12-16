<?php
// CMS: log in, then edit the portfolio. Saving and deleting go through the API (see javascript/admin.js).

require __DIR__ . '/db.php';
require __DIR__ . '/session.php';

$error  = '';
$notice = '';
$action = $_POST['action'] ?? '';

// Log out
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: admin.php');
    exit;
}

// Log in
if ($action === 'login') {
    $stmt = $db->prepare('SELECT * FROM admins WHERE username = ?');
    $stmt->execute([trim($_POST['username'] ?? '')]);
    $admin = $stmt->fetch();

    if ($admin && password_verify($_POST['password'] ?? '', $admin['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['admin_id'] = $admin['id'];
        $_SESSION['must_change_password'] = $admin['must_change_password'];
        header('Location: admin.php');
        exit;
    }
    sleep(1);   // slows down password guessing
    $error = 'Wrong username or password.';
}

$loggedIn = !empty($_SESSION['admin_id']);

// Change password
if ($action === 'password' && $loggedIn) {
    $current = $_POST['current_password'] ?? '';
    $new     = $_POST['new_password'] ?? '';

    $stmt = $db->prepare('SELECT password_hash FROM admins WHERE id = ?');
    $stmt->execute([$_SESSION['admin_id']]);

    if (!password_verify($current, (string) $stmt->fetchColumn())) {
        $error = 'Your current password is wrong.';
    } elseif (strlen($new) < 8) {
        $error = 'The new password must be at least 8 characters.';
    } elseif ($new === $current) {
        $error = 'The new password must be different from the current one.';
    } elseif ($new !== ($_POST['repeat_password'] ?? '')) {
        $error = 'The new passwords do not match.';
    } else {
        $stmt = $db->prepare('UPDATE admins SET password_hash = ?, must_change_password = 0 WHERE id = ?');
        $stmt->execute([password_hash($new, PASSWORD_DEFAULT), $_SESSION['admin_id']]);
        $_SESSION['must_change_password'] = 0;
        $notice = 'Password changed.';
    }
}

// The editor stays locked until the default password is changed.
$unlocked = $loggedIn && empty($_SESSION['must_change_password']);

// On your own computer, show the default login until you change it.
$isLocal  = preg_match('/^(localhost|127\.0\.0\.1)(:\d+)?$/', $_SERVER['HTTP_HOST'] ?? '');
$showHint = !$loggedIn && $isLocal && $db->query('SELECT must_change_password FROM admins LIMIT 1')->fetchColumn();

// Menu: section id => [name, icon]
$menu = [
    'overview'    => ['Overview',   'M4 4h7v7H4zM13 4h7v7h-7zM4 13h7v7H4zM13 13h7v7h-7z'],
    'profile'     => ['Profile',    'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM4 21c0-4 3.6-6 8-6s8 2 8 6'],
    'projects'    => ['Projects',   'M3 6a2 2 0 0 1 2-2h4l2 3h8a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z'],
    'skills'      => ['Tech stack', 'm8 7-5 5 5 5m8-10 5 5-5 5'],
    'experiences' => ['Journey',    'M5 21V4h13l-3 4.5 3 4.5H5'],
    'messages'    => ['Messages',   'M3 6h18v12H3zm0 1 9 6 9-6'],
    'settings'    => ['Settings',   'M4 7h9m5 0h2M4 17h2m5 0h9M15.5 4.5v5m-7 5v5'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title>Portfolio CMS</title>
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'><rect width='32' height='32' rx='7' fill='%231f6b45'/><text x='16' y='21.5' text-anchor='middle' font-family='Arial' font-weight='700' font-size='15' fill='%23ffffff'>JN</text></svg>">
    <link rel="stylesheet" href="css/style.css?v=7">
    <script>
        // Use the light or dark choice from last time.
        try { document.documentElement.dataset.theme = localStorage.getItem('theme') || 'light'; } catch {}
    </script>
</head>

<?php if (!$unlocked): ?>
<!-- ============ SIGN IN, OR SET A NEW PASSWORD ============ -->
<body class="login-page">
    <main class="panel login-card">
        <?php if (!$loggedIn): ?>
            <h1>Edit your portfolio</h1>
            <p class="muted">This page is only for the owner. Visitors can go to <a href="index.php">the portfolio</a>.</p>
            <?php if ($error): ?><p class="alert" role="alert"><?= $error ?></p><?php endif; ?>
            <?php if ($showHint): ?><p class="hint">First time here? Sign in with <b>admin</b> and <b>admin123</b>. You'll choose your own password next.</p><?php endif; ?>
            <form method="post" class="fields">
                <input type="hidden" name="action" value="login">
                <label class="full">Username<input name="username" required autofocus autocomplete="username"></label>
                <label class="full">Password<input name="password" type="password" required autocomplete="current-password"></label>
                <label class="check full"><input type="checkbox" onclick="this.form.password.type = this.checked ? 'text' : 'password'"> Show password</label>
                <button class="btn btn-primary full">Sign in</button>
            </form>
        <?php else: ?>
            <h1>Choose your own password</h1>
            <p class="muted">You're still using the default one. Change it to open the CMS, or <a href="admin.php?logout">sign out</a>.</p>
            <?php if ($error): ?><p class="alert" role="alert"><?= $error ?></p><?php endif; ?>
            <form method="post" class="fields">
                <input type="hidden" name="action" value="password">
                <label class="full">Current password<input name="current_password" type="password" required autocomplete="current-password"></label>
                <label class="full">New password (at least 8 characters)<input name="new_password" type="password" minlength="8" required autocomplete="new-password"></label>
                <label class="full">Repeat new password<input name="repeat_password" type="password" minlength="8" required autocomplete="new-password"></label>
                <button class="btn btn-primary full">Save password</button>
            </form>
        <?php endif; ?>
    </main>
</body>

<?php else: ?>
<!-- ============ THE CMS ============ -->
<body class="cms">
    <aside class="sidebar">
        <a href="#overview" class="brand"><span class="brand-mark">JN</span>Portfolio CMS</a>
        <nav>
            <?php foreach ($menu as $id => [$name, $icon]): ?>
            <a href="#<?= $id ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="<?= $icon ?>"/></svg><?= $name ?><?php if ($id === 'messages'): ?> <span class="count hidden" id="unread"></span><?php endif; ?></a>
            <?php endforeach; ?>
        </nav>
        <div class="sidebar-foot">
            <button type="button" data-theme-toggle><span class="when-light">Dark mode</span><span class="when-dark">Light mode</span></button>
            <a href="index.php" target="_blank">Open my site</a>
            <a href="admin.php?logout">Sign out</a>
        </div>
    </aside>

    <main class="workspace">

        <!-- Overview -->
        <section id="overview">
            <header><h1>Overview</h1><button class="btn btn-primary" data-action="add" data-table="projects">Add project</button></header>
            <div class="totals" id="totals"></div>
            <div class="overview-grid">
                <div class="panel checklist" id="checklist"></div>
                <div class="panel"><h2>Latest messages</h2><div id="latest"></div></div>
            </div>
        </section>

        <!-- Profile -->
        <section id="profile">
            <header><h1>Profile</h1></header>
            <div class="with-preview">
                <form id="profileForm">
                    <fieldset class="panel fields">
                        <legend>Top of the page</legend>
                        <label>First name *<input name="first_name" maxlength="80" required></label>
                        <label>Middle name<input name="middle_name" maxlength="80"></label>
                        <label>Last name *<input name="last_name" maxlength="80" required></label>
                        <label>Suffix<input name="suffix" maxlength="10" placeholder="Jr., III"></label>
                        <label class="full">Headline<input name="headline" maxlength="160"></label>
                        <label class="full">Intro sentence<textarea name="tagline" rows="2" maxlength="255"></textarea></label>
                        <label class="full">Status<input name="availability" maxlength="80" placeholder="Open to internships"></label>
                        <label>City<input name="city" maxlength="80"></label>
                        <label>Country<input name="country" maxlength="80"></label>
                        <div class="full picture">
                        <span class="label">Photo</span>
                        <div class="picture-box"></div>
                        <div class="picture-tools">
                            <p>Drop a picture here, paste a screenshot with Ctrl + V, or choose a file.</p>
                            <div>
                                <label class="btn">Choose picture<input type="file" class="sr-only" accept="image/jpeg,image/png,image/webp,image/gif"></label>
                                <button class="btn" type="button" data-remove-picture>Remove</button>
                            </div>
                            <label><span class="sr-only">Photo file or link</span><input name="avatar_url" maxlength="255" placeholder="img/profile.jpg or a link"></label>
                        </div>
                    </div>
                    </fieldset>
                    <fieldset class="panel fields">
                        <legend>About me</legend>
                        <label class="full"><span class="sr-only">About me</span><textarea name="about" rows="7" maxlength="5000"></textarea></label>
                    </fieldset>
                    <fieldset class="panel fields">
                        <legend>Contact details and links</legend>
                        <p class="muted full">Anything you leave empty is hidden on your site.</p>
                        <label>E-mail<input name="email" type="email" maxlength="160"></label>
                        <label>Phone<input name="phone" maxlength="40"></label>
                        <label>GitHub<input name="github_url" type="url" maxlength="255" placeholder="https://github.com/…"></label>
                        <label>LinkedIn<input name="linkedin_url" type="url" maxlength="255" placeholder="https://linkedin.com/in/…"></label>
                        <label>Facebook<input name="facebook_url" type="url" maxlength="255" placeholder="https://facebook.com/…"></label>
                        <label>Résumé link<input name="resume_url" maxlength="255" placeholder="https://drive.google.com/…"></label>
                    </fieldset>
                    <div class="save-bar hidden" id="saveBar">
                        <p class="form-status" role="status"></p>
                        <button class="btn" type="button" data-action="undoProfile">Undo changes</button>
                        <button class="btn btn-primary">Save profile</button>
                    </div>
                </form>
                <aside class="preview"><h2>What visitors see</h2><div class="panel" id="profilePreview"></div></aside>
            </div>
        </section>

        <!-- Projects -->
        <section id="projects">
            <header>
                <div><h1>Projects</h1><p class="muted">The first starred project is shown large on your site. Drag the dots or use the arrows to change the order.</p></div>
                <div class="header-tools">
                    <label class="search"><span class="sr-only">Find a project</span><input type="search" id="projectFind" placeholder="Find a project"></label>
                    <button class="btn btn-primary" data-action="add" data-table="projects">Add project</button>
                </div>
            </header>
            <ul class="panel rows" id="projectRows"></ul>
        </section>

        <!-- Tech stack -->
        <section id="skills">
            <header>
                <div><h1>Tech stack</h1><p class="muted">Click a skill to edit it.</p></div>
                <button class="btn btn-primary" data-action="add" data-table="skills">Add skill</button>
            </header>
            <div class="panel" id="skillGroups"></div>
        </section>

        <!-- Journey -->
        <section id="experiences">
            <header>
                <div><h1>Journey</h1><p class="muted">Your education, work, organizations and awards.</p></div>
                <button class="btn btn-primary" data-action="add" data-table="experiences">Add entry</button>
            </header>
            <ul class="panel rows" id="journeyRows"></ul>
        </section>

        <!-- Messages -->
        <section id="messages">
            <header>
                <div><h1>Messages</h1><p class="muted">Sent from the contact form on your site.</p></div>
                <label class="check"><input type="checkbox" id="unreadOnly"> Unread only</label>
            </header>
            <div id="inbox"></div>
        </section>

        <!-- Settings -->
        <section id="settings">
            <header><h1>Settings</h1></header>
            <div class="columns">
                <form method="post" action="admin.php#settings" class="panel fields">
                    <h2 class="full">Change password</h2>
                    <input type="hidden" name="action" value="password">
                    <?php if ($error): ?><p class="alert full" role="alert"><?= $error ?></p><?php endif; ?>
                    <?php if ($notice): ?><p class="form-status ok full" role="status"><?= $notice ?></p><?php endif; ?>
                    <label class="full">Current password<input name="current_password" type="password" required autocomplete="current-password"></label>
                    <label class="full">New password (at least 8 characters)<input name="new_password" type="password" minlength="8" required autocomplete="new-password"></label>
                    <label class="full">Repeat new password<input name="repeat_password" type="password" minlength="8" required autocomplete="new-password"></label>
                    <button class="btn btn-primary">Change password</button>
                </form>
                <div class="panel fields">
                    <h2 class="full">Connect Postman</h2>
                    <p class="muted full">Import <code>postman_collection.json</code>, open its Variables tab and paste these two values.</p>
                    <label class="full">base_url<input id="baseUrl" readonly></label>
                    <button class="btn" type="button" data-action="copy" data-input="baseUrl">Copy base_url</button>
                    <label class="full">api_key<input id="apiKey" type="password" readonly autocomplete="off" value="<?= htmlspecialchars(API_KEY) ?>"></label>
                    <button class="btn" type="button" data-action="copy" data-input="apiKey">Copy api_key</button>
                    <p class="muted full">Anyone with this key can edit your site, so keep it private.</p>
                </div>
            </div>
        </section>
    </main>

    <!-- ============ ADD / EDIT POP-UPS: each input is named after its database column ============ -->
    <dialog class="modal wide" id="projects-form">
        <form>
            <h2 class="modal-title"></h2>
            <div class="with-preview">
                <div class="fields">
                    <label class="full">Title *<input name="title" maxlength="150" required></label>
                    <label class="full">Category *<input name="category" maxlength="80" list="projectCategories" required></label>
                    <div class="full chips">
                        <label for="techInput">Tech stack</label>
                        <div class="chips-box">
                            <span id="techChips"></span>
                            <input id="techInput" maxlength="60" list="techNames" placeholder="Type one, then press Enter" autocomplete="off">
                        </div>
                        <input type="hidden" name="tech_stack">
                    </div>
                    <label class="full">Short summary<input name="summary" maxlength="255" placeholder="One sentence for the card"></label>
                    <label class="full">Full description<textarea name="description" rows="5" maxlength="5000" placeholder="Shown when someone opens the project"></textarea></label>
                    <div class="full picture">
                        <span class="label">Cover picture</span>
                        <div class="picture-box"></div>
                        <div class="picture-tools">
                            <p>Drop a picture here, paste a screenshot with Ctrl + V, or choose a file.</p>
                            <div>
                                <label class="btn">Choose picture<input type="file" class="sr-only" accept="image/jpeg,image/png,image/webp,image/gif"></label>
                                <button class="btn" type="button" data-remove-picture>Remove</button>
                            </div>
                            <label><span class="sr-only">Cover picture file or link</span><input name="image_url" maxlength="255" placeholder="or type img/my-project.png"></label>
                        </div>
                    </div>
                    <label>Your role<input name="role" maxlength="120" placeholder="Solo developer"></label>
                    <label>Year<input name="year" maxlength="20"></label>
                    <label>Source code link<input name="github_url" type="url" maxlength="255" placeholder="https://github.com/…"></label>
                    <label>Live demo link<input name="demo_url" type="url" maxlength="255" placeholder="https://…"></label>
                    <label class="check full"><input name="is_featured" type="checkbox"> Star this project</label>
                </div>
                <aside class="preview"><h3>On your site</h3><div id="projectPreview"></div></aside>
            </div>
            <footer class="modal-foot">
                <p class="form-status" role="status"></p>
                <button class="btn" type="button" data-cancel>Cancel</button>
                <button class="btn btn-primary">Save project</button>
            </footer>
        </form>
        <datalist id="projectCategories"></datalist>
        <datalist id="techNames"></datalist>
    </dialog>

    <dialog class="modal" id="skills-form">
        <form>
            <h2 class="modal-title"></h2>
            <div class="fields">
                <label>Name *<input name="name" maxlength="80" required placeholder="Docker"></label>
                <label>Group *<input name="category" maxlength="80" list="skillCategories" required></label>
                <label>Logo name<input name="icon" maxlength="60" placeholder="Same as the name"></label>
                <label>Position in its group<input name="sort_order" type="number" min="0" value="0"></label>
                <p class="full muted">Preview: <span id="skillPreview"></span><br>If the logo is missing, find its name on <a href="https://devicon.dev" target="_blank" rel="noopener">devicon.dev</a>.</p>
            </div>
            <footer class="modal-foot">
                <p class="form-status" role="status"></p>
                <button class="btn" type="button" data-cancel>Cancel</button>
                <button class="btn btn-primary">Save skill</button>
            </footer>
        </form>
        <datalist id="skillCategories"></datalist>
    </dialog>

    <dialog class="modal" id="experiences-form">
        <form>
            <h2 class="modal-title"></h2>
            <div class="fields">
                <label class="full">Degree, role or award *<input name="title" maxlength="150" required></label>
                <label class="full">School, company or organization *<input name="organization" maxlength="150" required></label>
                <label class="full">Type
                    <select name="type"><option>education</option><option>experience</option><option>organization</option><option>award</option></select>
                </label>
                <label>Start year<input name="start_year" type="number" min="1950" max="2100" placeholder="2023"></label>
                <label>End year<input name="end_year" type="number" min="1950" max="2100" placeholder="2026"></label>
                <label class="check full"><input name="is_current" type="checkbox"> Still ongoing</label>
                <label class="full">Description<textarea name="description" rows="4" maxlength="5000"></textarea></label>
            </div>
            <footer class="modal-foot">
                <p class="form-status" role="status"></p>
                <button class="btn" type="button" data-cancel>Cancel</button>
                <button class="btn btn-primary">Save entry</button>
            </footer>
        </form>
    </dialog>

    <dialog class="modal small" id="confirmBox">
        <form method="dialog">
            <h2 class="modal-title"></h2>
            <p class="muted"></p>
            <footer class="modal-foot">
                <button class="btn" value="no">Cancel</button>
                <button class="btn btn-danger" value="yes"></button>
            </footer>
        </form>
    </dialog>

    <div class="toast" id="toast" role="status"></div>
    <script src="javascript/helpers.js?v=7"></script>
    <script src="javascript/admin.js?v=7"></script>
</body>
<?php endif; ?>
</html>
