<?php
// GET     api/experiences.php         all entries (education, work, organizations, awards)
// GET     api/experiences.php?id=1    one entry
// POST    api/experiences.php         add an entry       (admin)
// PUT     api/experiences.php?id=1    edit an entry      (admin)
// DELETE  api/experiences.php?id=1    delete an entry    (admin)

require __DIR__ . '/api_helper.php';

function experience_fields($data)
{
    $start   = year_field($data, 'start_year');
    $current = (int) !empty($data['is_current']);
    $end     = $current ? null : year_field($data, 'end_year');   // still ongoing means no end year
    if ($start && $end && $end < $start) {
        send_error("'end_year' can't be before 'start_year'.", 422);
    }
    return [
        'title'        => required_field($data, 'title', 150),
        'organization' => required_field($data, 'organization', 150),
        'type'         => text_field($data, 'type', 30) ?: 'experience',
        'start_year'   => $start,
        'end_year'     => $end,
        'is_current'   => $current,
        'description'  => text_field($data, 'description', 5000),
        'sort_order'   => (int) ($data['sort_order'] ?? 0),
    ];
}

switch ($_SERVER['REQUEST_METHOD']) {
    case 'GET':
        if (isset($_GET['id'])) {
            send_success('Entry found.', get_row('experiences'));
        }
        $entries = $db->query('SELECT * FROM experiences ORDER BY sort_order, id DESC')->fetchAll();
        send_success(count($entries) . ' entries found.', $entries);

    case 'POST':
        require_admin();
        $entry = experience_fields(get_input());

        $stmt = $db->prepare('INSERT INTO experiences (title, organization, type, start_year, end_year, is_current, description, sort_order)
            VALUES (:title, :organization, :type, :start_year, :end_year, :is_current, :description, :sort_order)');
        $stmt->execute($entry);

        $_GET['id'] = $db->lastInsertId();
        send_success('Entry added.', get_row('experiences'), 201);

    case 'PUT':
        require_admin();
        $old = get_row('experiences');
        $entry = experience_fields(array_merge($old, get_input()));   // fields not sent keep their old value
        $entry['id'] = $old['id'];

        $stmt = $db->prepare('UPDATE experiences SET
            title = :title, organization = :organization, type = :type,
            start_year = :start_year, end_year = :end_year, is_current = :is_current, description = :description, sort_order = :sort_order
            WHERE id = :id');
        $stmt->execute($entry);
        send_success('Entry updated.', get_row('experiences'));

    case 'DELETE':
        require_admin();
        $entry = get_row('experiences');
        $db->prepare('DELETE FROM experiences WHERE id = ?')->execute([$entry['id']]);
        send_success('Entry deleted.', ['id' => $entry['id']]);

    default:
        send_error('Method not allowed.', 405);
}
