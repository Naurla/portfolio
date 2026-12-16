<?php
// GET     api/projects.php         all projects
// GET     api/projects.php?id=1    one project
// POST    api/projects.php         add a project       (admin)
// PUT     api/projects.php?id=1    edit a project      (admin)
// DELETE  api/projects.php?id=1    delete a project    (admin)

require __DIR__ . '/api_helper.php';

function project_fields($data)
{
    return [
        'title'       => required_field($data, 'title', 150),
        'category'    => required_field($data, 'category', 80),
        'summary'     => text_field($data, 'summary', 255),
        'description' => text_field($data, 'description', 5000),
        'role'        => text_field($data, 'role', 120),
        'year'        => text_field($data, 'year', 20),
        'image_url'   => link_field($data, 'image_url'),
        'github_url'  => link_field($data, 'github_url'),
        'demo_url'    => link_field($data, 'demo_url'),
        'is_featured' => (int) !empty($data['is_featured']),
        'sort_order'  => (int) ($data['sort_order'] ?? 0),
    ];
}

// Turns "PHP, MySQL" or ["PHP", "MySQL"] into a clean list without repeats.
function tech_list($data)
{
    $tech = $data['tech_stack'] ?? [];
    $tech = is_array($tech) ? $tech : explode(',', (string) $tech);
    $list = [];
    foreach ($tech as $name) {
        $name = text_field(['tech_stack' => $name], 'tech_stack', 60);
        if ($name !== '') {
            $list[strtolower($name)] ??= $name;   // keeps the first spelling
        }
    }
    return array_values($list);
}

// Saves one row per technology.
function save_tech($projectId, $tech)
{
    global $db;
    $db->prepare('DELETE FROM project_tech WHERE project_id = ?')->execute([$projectId]);
    $stmt = $db->prepare('INSERT INTO project_tech (project_id, name) VALUES (?, ?)');
    foreach ($tech as $name) {
        $stmt->execute([$projectId, $name]);
    }
}

switch ($_SERVER['REQUEST_METHOD']) {
    case 'GET':
        if (isset($_GET['id'])) {
            send_success('Project found.', get_row('projects'));
        }
        $projects = $db->query(PROJECTS_SQL . ' ORDER BY sort_order, id DESC')->fetchAll();
        send_success(count($projects) . ' projects found.', $projects);

    case 'POST':
        require_admin();
        $input = get_input();
        $project = project_fields($input);
        $tech = tech_list($input);

        $stmt = $db->prepare('INSERT INTO projects
            (title, category, summary, description, role, year, image_url, github_url, demo_url, is_featured, sort_order)
            VALUES
            (:title, :category, :summary, :description, :role, :year, :image_url, :github_url, :demo_url, :is_featured, :sort_order)');
        $stmt->execute($project);

        $_GET['id'] = $db->lastInsertId();
        save_tech($_GET['id'], $tech);
        send_success('Project added.', get_row('projects'), 201);

    case 'PUT':
        require_admin();
        $old = get_row('projects');
        $input = array_merge($old, get_input());   // fields not sent keep their old value
        $project = project_fields($input);
        $tech = tech_list($input);
        $project['id'] = $old['id'];

        $stmt = $db->prepare('UPDATE projects SET
            title = :title, category = :category, summary = :summary, description = :description,
            role = :role, year = :year, image_url = :image_url,
            github_url = :github_url, demo_url = :demo_url, is_featured = :is_featured, sort_order = :sort_order
            WHERE id = :id');
        $stmt->execute($project);
        save_tech($old['id'], $tech);
        send_success('Project updated.', get_row('projects'));

    case 'DELETE':
        require_admin();
        $project = get_row('projects');
        $db->prepare('DELETE FROM projects WHERE id = ?')->execute([$project['id']]);
        send_success('Project deleted.', ['id' => $project['id']]);

    default:
        send_error('Method not allowed.', 405);
}
