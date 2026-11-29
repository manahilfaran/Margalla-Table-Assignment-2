DROP TABLE IF EXISTS dishes;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
  id            INTEGER PRIMARY KEY AUTOINCREMENT,
  username      TEXT NOT NULL UNIQUE,
  password_hash TEXT NOT NULL
);

CREATE TABLE dishes (
  id          INTEGER PRIMARY KEY AUTOINCREMENT,
  user_id     INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
  name        TEXT NOT NULL,
  price       INTEGER NOT NULL CHECK (price BETWEEN 1 AND 10000),
  cat         TEXT NOT NULL,
  allergens   TEXT NOT NULL DEFAULT '[]',
  traces      TEXT NOT NULL DEFAULT '[]',
  ingredients TEXT NOT NULL DEFAULT '[]',
  note        TEXT NOT NULL DEFAULT '',
  updated     TEXT NOT NULL,
  UNIQUE (user_id, name)
);