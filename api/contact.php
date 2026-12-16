<?php
// POST    api/contact.php         send a message (the public contact form)
// GET     api/contact.php         read the messages               (admin)
// PUT     api/contact.php?id=1    mark as read: {"is_read": 1}    (admin)
// DELETE  api/contact.php?id=1    delete a message                (admin)

require __DIR__ . '/api_helper.php';

switch ($_SERVER['REQUEST_METHOD']) {
    case 'POST':
        $data = get_input();

        // Spam checks: a hidden field that only bots fill in, and a 30-second wait.
        if (!empty($data['website'])) {
            send_success('Message sent. Thank you!');
        }
        if (!is_admin() && time() - ($_SESSION['last_message'] ?? 0) < 30) {
            send_error('Please wait 30 seconds before sending another message.', 429);
        }

        $message = [
            'first_name' => required_field($data, 'first_name', 80),
            'last_name'  => required_field($data, 'last_name', 80),
            'email'      => email_field($data, 'email') ?: required_field($data, 'email', 160),
            'subject'    => text_field($data, 'subject', 160),
            'message'    => required_field($data, 'message', 5000),
        ];
        $stmt = $db->prepare('INSERT INTO messages (first_name, last_name, email, subject, message)
            VALUES (:first_name, :last_name, :email, :subject, :message)');
        $stmt->execute($message);

        $_SESSION['last_message'] = time();
        send_success("Message sent. Thank you, I'll get back to you soon!", ['id' => (int) $db->lastInsertId()], 201);

    case 'GET':
        require_admin();
        $messages = $db->query('SELECT * FROM messages ORDER BY id DESC')->fetchAll();
        send_success(count($messages) . ' messages found.', $messages);

    case 'PUT':
        require_admin();
        $message = get_row('messages');
        $isRead = (int) !empty(get_input()['is_read']);
        $db->prepare('UPDATE messages SET is_read = ? WHERE id = ?')->execute([$isRead, $message['id']]);
        send_success('Message updated.', get_row('messages'));

    case 'DELETE':
        require_admin();
        $message = get_row('messages');
        $db->prepare('DELETE FROM messages WHERE id = ?')->execute([$message['id']]);
        send_success('Message deleted.', ['id' => $message['id']]);

    default:
        send_error('Method not allowed.', 405);
}
