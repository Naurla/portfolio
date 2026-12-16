<?php
// GET     api/skills.php         all skills
// GET     api/skills.php?id=1    one skill
// POST    api/skills.php         add a skill       (admin)
// PUT     api/skills.php?id=1    edit a skill      (admin)
// DELETE  api/skills.php?id=1    delete a skill    (admin)

require __DIR__ . '/api_helper.php';

function skill_fields($data)
{
    return [
        'name'       => required_field($data, 'name', 80),
        'category'   => required_field($data, 'category', 80),
        'icon'       => text_field($data, 'icon', 60),
        'sort_order' => (int) ($data['sort_order'] ?? 0),
    ];
}

switch ($_SERVER['REQUEST_METHOD']) {
    case 'GET':
        if (isset($_GET['id'])) {
            send_success('Skill found.', get_row('skills'));
        }
        $skills = $db->query('SELECT * FROM skills ORDER BY category, sort_order, id')->fetchAll();
        send_success(count($skills) . ' skills found.', $skills);

    case 'POST':
        require_admin();
        $skill = skill_fields(get_input());

        $stmt = $db->prepare('INSERT INTO skills (name, category, icon, sort_order)
            VALUES (:name, :category, :icon, :sort_order)');
        $stmt->execute($skill);

        $_GET['id'] = $db->lastInsertId();
        send_success('Skill added.', get_row('skills'), 201);

    case 'PUT':
        require_admin();
        $old = get_row('skills');
        $skill = skill_fields(array_merge($old, get_input()));   // fields not sent keep their old value
        $skill['id'] = $old['id'];

        $stmt = $db->prepare('UPDATE skills SET
            name = :name, category = :category, icon = :icon, sort_order = :sort_order
            WHERE id = :id');
        $stmt->execute($skill);
        send_success('Skill updated.', get_row('skills'));

    case 'DELETE':
        require_admin();
        $skill = get_row('skills');
        $db->prepare('DELETE FROM skills WHERE id = ?')->execute([$skill['id']]);
        send_success('Skill deleted.', ['id' => $skill['id']]);

    default:
        send_error('Method not allowed.', 405);
}
