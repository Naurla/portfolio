<?php
// GET  api/profile.php    your name, photo, about text and contact details
// PUT  api/profile.php    edit them (admin)

require __DIR__ . '/api_helper.php';

$_GET['id'] = 1;   // there is only one profile

switch ($_SERVER['REQUEST_METHOD']) {
    case 'GET':
        send_success('Profile found.', get_row('profile'));

    case 'PUT':
        require_admin();
        $data = array_merge(get_row('profile'), get_input());   // fields not sent keep their old value

        $stmt = $db->prepare('UPDATE profile SET
            first_name = :first_name, middle_name = :middle_name, last_name = :last_name, suffix = :suffix, headline = :headline, tagline = :tagline, about = :about,
            availability = :availability, city = :city, country = :country, email = :email, phone = :phone,
            avatar_url = :avatar_url, resume_url = :resume_url, github_url = :github_url,
            linkedin_url = :linkedin_url, facebook_url = :facebook_url
            WHERE id = 1');
        $stmt->execute([
            'first_name'   => required_field($data, 'first_name', 80),
            'middle_name'  => text_field($data, 'middle_name', 80),
            'last_name'    => required_field($data, 'last_name', 80),
            'suffix'       => text_field($data, 'suffix', 10),
            'headline'     => text_field($data, 'headline', 160),
            'tagline'      => text_field($data, 'tagline', 255),
            'about'        => text_field($data, 'about', 5000),
            'availability' => text_field($data, 'availability', 80),
            'city'         => text_field($data, 'city', 80),
            'country'      => text_field($data, 'country', 80),
            'email'        => email_field($data, 'email'),
            'phone'        => text_field($data, 'phone', 40),
            'avatar_url'   => link_field($data, 'avatar_url'),
            'resume_url'   => link_field($data, 'resume_url'),
            'github_url'   => link_field($data, 'github_url'),
            'linkedin_url' => link_field($data, 'linkedin_url'),
            'facebook_url' => link_field($data, 'facebook_url'),
        ]);
        send_success('Profile updated.', get_row('profile'));

    default:
        send_error('Method not allowed.', 405);
}
