# Margalla Table: Menu and Allergen Manager

Assignment 2 (PHP and Fetch application), Web Development, 2026.

- **Student:** Manahil Faran
- **Assigned idea:** 27

- **Repository:** https://github.com/manahilfaran/Margalla-Table-Assignment-2

Restaurant staff log in, manage their own menu (add, edit, delete, mark reviewed), and use a guest lookup to see which dishes are safe for an allergy. This extends my Assignment 1 browser-only app with a PHP server, a SQLite database, sessions and CSRF protection.

![Menu page](screenshots/01-menu.png)

## Requirements

PHP 8.5 with these extensions enabled: `pdo_sqlite`, `sqlite3`. The `mbstring` extension is optional, because `api/dishes.php` has a fallback for `mb_strlen` and `mb_strtolower`.

No MySQL, Node.js or other packages are needed. The database is a single SQLite file.

Check your PHP:

```
php -v
php -m
```

If an extension is missing (Windows): find your `php.ini` with `php --ini`, remove the `;` from the `extension=pdo_sqlite` and `extension=sqlite3` lines, save, and open a new terminal.

## Run the app

From the project root:

```
php database/seed.php
php -S localhost:8000
```

1. `seed.php` creates `data/app.sqlite`, builds the tables, and inserts 2 users and 8 dishes. It prints `Seeded 2 users and 8 dishes.` Run it again at any time to reset the data.
2. The second command starts PHP's built-in server. Keep that terminal open.
3. Open http://localhost:8000/login.html and log in.

## Demo accounts

These are made-up accounts created only by the seed script. No real credentials are in this repository.

| Username | Password | What it shows |
|---|---|---|
| `manager` | `Manager#2026` | Owns the 8 sample dishes |
| `chef` | `Chef#2026` | Starts with an empty menu, to show that each user only sees their own data |

Only password hashes (`password_hash()`) are stored in the database.

![Login page](screenshots/02-login.png)

## Features

**Accounts and sessions**
- Login and logout with PHP sessions. The session ID is regenerated on login.
- The dishes endpoint requires a login. Without one it returns 401, and `index.html` redirects to `login.html`.

**Menu management (full CRUD)**
- **Create:** the Add dish form (name, price, category, allergens, traces, ingredients, note).
- **Read:** the table lists only your own dishes, with search, filters and sorting.
- **Update:** Edit a dish, or press Mark reviewed to refresh its timestamp.
- **Delete:** remove a dish after confirming.
- Dishes not updated for over 30 days are flagged as "Needs review".

**Guest allergy lookup**
- Tick what a guest avoids, and the dishes are sorted into "Can offer", "Ask the chef first (traces)" and "Do not offer".

**Interface**
- Fetch with async/await and no page reloads, with loading, success, empty and error messages.
- Overview statistics, recent changes, CSV export, responsive layout and dark mode.

![Add dish form](screenshots/03-add-dish.png)

## JSON API

All responses are JSON. Write requests also need the header `X-CSRF-Token`.

| Method | Endpoint | Purpose | Main errors |
|---|---|---|---|
| GET | `api/session.php` | Who is logged in, plus a CSRF token | 405 |
| POST | `api/login.php` | Log in (`username`, `password`) | 400, 401, 403, 422 |
| POST | `api/logout.php` | Log out | 403 |
| GET | `api/dishes.php` | List your dishes | 401 |
| POST | `api/dishes.php` | Create a dish | 400, 401, 403, 409, 422 |
| PUT | `api/dishes.php` | Update a dish (needs `id`) | 400, 401, 403, 404, 409, 422 |
| DELETE | `api/dishes.php` | Delete a dish (body `{"id": N}`) | 401, 403, 404 |

## Security measures

- **Prepared statements:** every query that includes user input uses PDO placeholders.
- **Server-side validation:** name length, whole-number price from 1 to 10000, category from a fixed list, allergens from a fixed list, at least one ingredient, note length, and unique dish names per user. Browser validation is only a convenience. The database adds its own rules (`CHECK` on price, `UNIQUE (user_id, name)`).
- **Output encoding:** an `esc()` function escapes user-controlled text before it goes into HTML.
- **Session ownership:** dishes are read, updated and deleted with `WHERE id = :id AND user_id = :uid`, so one user cannot touch another user's data (the API returns 404).
- **CSRF protection:** a per-session token is checked with `hash_equals()` on login, logout and every create, update and delete.
- **Login:** the same message is shown for a wrong username and a wrong password.
- **Session cookie:** `HttpOnly` and `SameSite=Lax`.
- **Browser storage:** not used.

**Known limitation:** the app is run with `php -S localhost:8000` from the project root, so files such as `data/app.sqlite` are reachable by URL on that development server. A real deployment would put the database and `src/` outside the web root. This project is meant to be run locally.

## Project structure

```
project/
├── README.md
├── TESTS.md                test cases with expected and actual results
├── design.md               Assignment 1 design note
├── .gitignore
├── index.html              menu page (requires login)
├── login.html              login page
├── script.js               Fetch calls, rendering, menu logic
├── login.js                login form logic
├── style.css
├── api/
│   ├── session.php
│   ├── login.php
│   ├── logout.php
│   └── dishes.php          JSON endpoint with CRUD
├── src/
│   ├── db.php              PDO connection to SQLite
│   └── auth.php            sessions, CSRF and JSON helpers
├── database/
│   ├── schema.sql          users and dishes tables
│   └── seed.php            creates tables, inserts 2 users and 8 dishes
├── data/                   app.sqlite is created here (not committed)
├── images/                 login page background photo
├── screenshots/
└── tests/
```

`data/app.sqlite` is generated by the seed script and is not committed.

## Where to find things (for changes)

| To change... | Look in |
|---|---|
| Sample dishes and demo users | `database/seed.php`, then re-run the seed |
| Categories | `CATEGORIES` in `api/dishes.php` and the category options in `index.html` |
| Allergen list | `ALLERGENS` in `api/dishes.php` and in `script.js` |
| Price range | `CHECK` in `database/schema.sql`, `clean_dish()` in `api/dishes.php`, and the price input in `index.html` |
| "Needs review" age | `STALE` at the top of `script.js` |
| Validation rules | `clean_dish()` in `api/dishes.php` |
| Login and session behaviour | `src/auth.php`, `api/login.php` |
| Look and feel | `style.css` (login page background is at the bottom) |

## Testing

Seven test cases (wrong password, missing input, successful update, duplicate name, not logged in, missing CSRF token, another user's dish) with steps, expected results, actual results and screenshots are in [TESTS.md](TESTS.md).

## Credits and reused assets

- **Fonts:** system fonts only (Iowan Old Style / Palatino / Georgia and Segoe UI). Nothing is downloaded.
- **Login background photo** (`images/restaurant.jpeg`): from Vecteezy (vecteezy.com), used under the Vecteezy free licence. 
- **PHP and SQLite:** used through PHP's built-in PDO driver. No third-party libraries or frameworks.
- **Sample data:** all dishes and accounts are invented.


## Deployment note

The app needs PHP, so it cannot run on static hosts such as GitHub Pages. It is run locally with the steps in "Run the app", and can be demonstrated in class.