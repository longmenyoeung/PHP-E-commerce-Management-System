<?php

use App\Core\Database;

return function (): void {
    $users = [
        [
            'name' => 'Store Admin',
            'email' => 'admin@example.com',
            'password' => password_hash('admin123', PASSWORD_DEFAULT),
            'role' => 'admin',
            'phone' => '555-0100',
            'address' => '100 Commerce Blvd, Suite 200',
        ],
        [
            'name' => 'Jane Customer',
            'email' => 'customer@example.com',
            'password' => password_hash('customer123', PASSWORD_DEFAULT),
            'role' => 'customer',
            'phone' => '555-0142',
            'address' => '42 Maple Street, Springfield',
        ],
    ];

    foreach ($users as $user) {
        $exists = Database::fetch('SELECT id FROM users WHERE email = ?', [$user['email']]);
        if (!$exists) {
            Database::insert(
                'INSERT INTO users (name, email, password, role, phone, address) VALUES (?, ?, ?, ?, ?, ?)',
                [$user['name'], $user['email'], $user['password'], $user['role'], $user['phone'], $user['address']]
            );
        }
    }
};
