<?php
declare(strict_types=1);
require __DIR__ . '/../src/db.php';
require __DIR__ . '/../src/auth.php';

const ALLERGENS = ['nuts', 'dairy', 'gluten', 'egg', 'shellfish', 'sesame', 'fish'];
const CATEGORIES = ['Mains', 'Rice', 'Breads', 'Desserts', 'Wraps'];

// Fallbacks so the app also works when the mbstring extension is not enabled
if (!function_exists('mb_strlen')) {
    function mb_strlen(string $s): int { return (int)preg_match_all('/./su', $s); }
}
if (!function_exists('mb_strtolower')) {
    function mb_strtolower(string $s): string { return strtolower($s); }
}

// Only a logged-in user gets past this line; $uid is THEIR id from the session
$uid = require_login();

function row_to_dish(array $r): array
{
    return [
        'id'          => (int)$r['id'],
        'name'        => $r['name'],
        'price'       => (int)$r['price'],
        'cat'         => $r['cat'],
        'allergens'   => json_decode($r['allergens'], true) ?? [],
        'traces'      => json_decode($r['traces'], true) ?? [],
        'ingredients' => json_decode($r['ingredients'], true) ?? [],
        'note'        => $r['note'],
        'updated'     => $r['updated'],
    ];
}

// Fetch one dish, but only if it belongs to this user
function find_dish(int $uid, int $id): ?array
{
    $st = db()->prepare('SELECT * FROM dishes WHERE id = :id AND user_id = :uid');
    $st->execute([':id' => $id, ':uid' => $uid]);
    $row = $st->fetch();
    return $row ?: null;
}

function clean_allergens(mixed $list, string $label): array
{
    if (!is_array($list)) {
        json_out(422, ['error' => "$label must be a list."]);
    }
    $out = [];
    foreach ($list as $a) {
        if (!is_string($a) || !in_array($a, ALLERGENS, true)) {
            json_out(422, ['error' => "$label has an unknown allergen."]);
        }
        $out[$a] = $a;
    }
    return array_values($out);
}

// Validate everything the browser sent. 
function clean_dish(array $in, int $uid, int $id): array
{
    $name = trim((string)($in['name'] ?? ''));
    if (mb_strlen($name) < 2 || mb_strlen($name) > 60) {
        json_out(422, ['error' => 'Dish name must be 2 to 60 characters.']);
    }

    $price = $in['price'] ?? null;
    if (!is_numeric($price) || (float)$price != (int)$price || (int)$price < 1 || (int)$price > 10000) {
        json_out(422, ['error' => 'Price must be a whole number from 1 to 10000.']);
    }

    $cat = (string)($in['cat'] ?? '');
    if (!in_array($cat, CATEGORIES, true)) {
        json_out(422, ['error' => 'Choose a valid category.']);
    }

    $allergens = clean_allergens($in['allergens'] ?? [], 'Contains');
    $traces    = clean_allergens($in['traces'] ?? [], 'Traces');
    $traces    = array_values(array_diff($traces, $allergens));

    $ingredients = $in['ingredients'] ?? [];
    if (!is_array($ingredients)) {
        json_out(422, ['error' => 'Ingredients must be a list.']);
    }
    $ingredients = array_values(array_filter(
        array_map(fn($x) => mb_strtolower(trim((string)$x)), $ingredients),
        fn($x) => $x !== ''
    ));
    if (!$ingredients) {
        json_out(422, ['error' => 'Add at least one ingredient.']);
    }

    $note = trim((string)($in['note'] ?? ''));
    if (mb_strlen($note) > 150) {
        json_out(422, ['error' => 'Cross-contact note must be 150 characters or fewer.']);
    }

    // No two dishes with the same name for the same user
    $st = db()->prepare('SELECT id FROM dishes WHERE user_id = :uid AND lower(name) = lower(:n) AND id != :id');
    $st->execute([':uid' => $uid, ':n' => $name, ':id' => $id]);
    if ($st->fetch()) {
        json_out(409, ['error' => 'A dish with this name already exists.']);
    }

    return [
        ':name'        => $name,
        ':price'       => (int)$price,
        ':cat'         => $cat,
        ':allergens'   => json_encode($allergens),
        ':traces'      => json_encode($traces),
        ':ingredients' => json_encode($ingredients),
        ':note'        => $note,
    ];
}

$method = $_SERVER['REQUEST_METHOD'];

// READ
if ($method === 'GET') {
    $st = db()->prepare('SELECT * FROM dishes WHERE user_id = :uid ORDER BY name');
    $st->execute([':uid' => $uid]);
    json_out(200, ['dishes' => array_map('row_to_dish', $st->fetchAll())]);
}

// Every change below needs a valid CSRF token
if (in_array($method, ['POST', 'PUT', 'DELETE'], true)) {
    require_csrf();
}

// CREATE
if ($method === 'POST') {
    $d = clean_dish(read_json(), $uid, 0);
    $st = db()->prepare(
        'INSERT INTO dishes (user_id, name, price, cat, allergens, traces, ingredients, note, updated)
         VALUES (:uid, :name, :price, :cat, :allergens, :traces, :ingredients, :note, :updated)'
    );
    $st->execute($d + [':uid' => $uid, ':updated' => gmdate('c')]);
    json_out(201, ['dish' => row_to_dish(find_dish($uid, (int)db()->lastInsertId()))]);
}

// UPDATE (also used by "Mark reviewed")
if ($method === 'PUT') {
    $in = read_json();
    $id = (int)($in['id'] ?? 0);
    if ($id < 1 || !find_dish($uid, $id)) {
        json_out(404, ['error' => 'Dish not found.']);
    }
    $d = clean_dish($in, $uid, $id);
    $st = db()->prepare(
        'UPDATE dishes SET name = :name, price = :price, cat = :cat, allergens = :allergens,
                traces = :traces, ingredients = :ingredients, note = :note, updated = :updated
         WHERE id = :id AND user_id = :uid'
    );
    $st->execute($d + [':updated' => gmdate('c'), ':id' => $id, ':uid' => $uid]);
    json_out(200, ['dish' => row_to_dish(find_dish($uid, $id))]);
}

// DELETE
if ($method === 'DELETE') {
    $id = (int)(read_json()['id'] ?? 0);
    if ($id < 1 || !find_dish($uid, $id)) {
        json_out(404, ['error' => 'Dish not found.']);
    }
    $st = db()->prepare('DELETE FROM dishes WHERE id = :id AND user_id = :uid');
    $st->execute([':id' => $id, ':uid' => $uid]);
    json_out(200, ['deleted' => true]);
}

json_out(405, ['error' => 'Method not allowed.']);