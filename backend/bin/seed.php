<?php

declare(strict_types=1);

/**
 * Seed do banco: cria usuário admin, analista, cliente + categorias.
 *
 * Uso:
 *   php bin/seed.php
 *   php bin/seed.php admin@helpdesk.local Admin@12345
 */

use App\ApplicationBase\Database\PdoDatabase;

require __DIR__ . '/../vendor/autoload.php';

$config = require __DIR__ . '/../config/app.php';
$db = new PdoDatabase($config['database']);

$adminEmail = $argv[1] ?? 'admin@helpdesk.local';
$adminPass  = $argv[2] ?? 'Admin@12345';

echo "== Help Desk - Seed ==\n";

// ---------------------------------------------------------------- Admin
$existing = $db->fetchOne('SELECT id FROM users WHERE email = :email', ['email' => $adminEmail]);
if ($existing === null) {
    $db->insert('users', [
        'name'          => 'Administrador',
        'email'         => $adminEmail,
        'password_hash' => password_hash($adminPass, PASSWORD_DEFAULT),
        'role'          => 'admin',
        'is_active'     => 1,
    ]);
    echo "Admin criado: {$adminEmail}\n";
} else {
    echo "Admin já existe: {$adminEmail}\n";
}

// ------------------------------------------------------------- Analista
$analystEmail = $argv[3] ?? 'analista@helpdesk.local';
$analystPass  = $argv[4] ?? 'Analista@12345';

$existing = $db->fetchOne('SELECT id FROM users WHERE email = :email', ['email' => $analystEmail]);
if ($existing === null) {
    $db->insert('users', [
        'name'          => 'Analista de Suporte',
        'email'         => $analystEmail,
        'password_hash' => password_hash($analystPass, PASSWORD_DEFAULT),
        'role'          => 'analyst',
        'is_active'     => 1,
    ]);
    echo "Analista criado: {$analystEmail}\n";
}

// -------------------------------------------------------------- Cliente
$customerEmail = $argv[5] ?? 'cliente@helpdesk.local';
$customerPass  = $argv[6] ?? 'Cliente@12345';

$existing = $db->fetchOne('SELECT id FROM users WHERE email = :email', ['email' => $customerEmail]);
if ($existing === null) {
    $customerUserId = $db->insert('users', [
        'name'          => 'Cliente Exemplo',
        'email'         => $customerEmail,
        'password_hash' => password_hash($customerPass, PASSWORD_DEFAULT),
        'role'          => 'customer',
        'is_active'     => 1,
    ]);

    $customer = $db->fetchOne('SELECT id FROM customers WHERE email = :email', ['email' => $customerEmail]);
    if ($customer === null) {
        $db->insert('customers', [
            'user_id'   => $customerUserId,
            'name'      => 'Cliente Exemplo',
            'email'     => $customerEmail,
            'document'  => '39053344705', // CPF válido (dígitos verificadores corretos)
            'phone'     => '(11) 99999-0000',
            'is_active' => 1,
        ]);
    }
    echo "Cliente criado: {$customerEmail}\n";
}

// ----------------------------------------------------------- Categorias
$categories = [
    ['name' => 'Infraestrutura', 'description' => 'Problemas de rede, servidores e equipamentos', 'parent_id' => null],
    ['name' => 'Hardware', 'description' => 'Computadores, impressoras e periféricos', 'parent_id' => null],
    ['name' => 'Software', 'description' => 'Sistemas e aplicações internas', 'parent_id' => null],
    ['name' => 'Acesso e Contas', 'description' => 'Criação de usuários, senhas e permissões', 'parent_id' => null],
];

foreach ($categories as $category) {
    $exists = $db->fetchOne('SELECT id FROM categories WHERE name = :name', ['name' => $category['name']]);
    if ($exists === null) {
        $db->insert('categories', $category);
        echo "Categoria criada: {$category['name']}\n";
    }
}

echo "== Seed concluído ==\n";
