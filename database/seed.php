<?php
declare(strict_types=1);
require __DIR__ . '/../src/db.php';

if (PHP_SAPI !== 'cli') {
    exit('Run this from the command line.');
}

$pdo = db();
$pdo->exec(file_get_contents(__DIR__ . '/schema.sql'));

$ago = fn(int $days): string => gmdate('c', time() - $days * 86400);

// Demo users (sample data only)
$addUser = $pdo->prepare('INSERT INTO users (username, password_hash) VALUES (:u, :p)');
foreach (['manager' => 'Manager#2026', 'chef' => 'Chef#2026'] as $user => $pass) {
    $addUser->execute([':u' => $user, ':p' => password_hash($pass, PASSWORD_DEFAULT)]);
}

// name, price, category, allergens, traces, ingredients, note, days since update
$dishes = [
    ['Chicken Karahi', 1450, 'Mains', ['dairy'], ['nuts'], ['chicken','tomato','ginger','yogurt'], 'Wok is shared with the almond korma.', 3],
    ['Palak Paneer', 950, 'Mains', ['dairy'], [], ['spinach','paneer','cream','garlic'], '', 10],
    ['Chana Masala', 700, 'Mains', [], [], ['chickpeas','onion','tomato','coriander'], '', 5],
    ['Prawn Biryani', 1750, 'Rice', ['shellfish'], ['fish'], ['rice','prawns','onion','saffron'], 'Fried onions share a fryer with fish.', 45],
    ['Almond Kheer', 550, 'Desserts', ['nuts','dairy'], [], ['rice','milk','almond','cardamom'], '', 2],
    ['Garlic Naan', 250, 'Breads', ['gluten','dairy','egg'], ['sesame'], ['flour','butter','egg','garlic'], 'Tandoor is also used for sesame bread.', 8],
    ['Sesame Tikka Wrap', 900, 'Wraps', ['gluten','sesame'], [], ['chicken','flatbread','sesame','mint'], '', 60],
    ['Grilled Fish & Rice', 1600, 'Rice', ['fish'], ['shellfish'], ['fish','lemon','rice','herbs'], 'Grill is shared with prawns.', 1],
];

$add = $pdo->prepare(
    'INSERT INTO dishes (user_id, name, price, cat, allergens, traces, ingredients, note, updated)
     VALUES (1, :name, :price, :cat, :allergens, :traces, :ingredients, :note, :updated)'
);
foreach ($dishes as [$name, $price, $cat, $all, $tr, $ing, $note, $days]) {
    $add->execute([
        ':name' => $name, ':price' => $price, ':cat' => $cat,
        ':allergens' => json_encode($all), ':traces' => json_encode($tr),
        ':ingredients' => json_encode($ing), ':note' => $note,
        ':updated' => $ago($days),
    ]);
}

echo "Seeded 2 users and " . count($dishes) . " dishes.\n";