<?php
// GET  api/portfolio.php    everything the public page needs, in one request

require __DIR__ . '/api_helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    send_error('Method not allowed.', 405);
}

$_GET['id'] = 1;

send_success('Portfolio loaded.', [
    'profile'     => get_row('profile'),
    'skills'      => $db->query('SELECT * FROM skills ORDER BY sort_order, id')->fetchAll(),
    'projects'    => $db->query(PROJECTS_SQL . ' ORDER BY sort_order, id DESC')->fetchAll(),
    'experiences' => $db->query('SELECT * FROM experiences ORDER BY sort_order, id DESC')->fetchAll(),
]);
