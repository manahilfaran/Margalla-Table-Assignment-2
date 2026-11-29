# Test cases

Run manually in the browser  with PHP 8.5 on Windows. Run
 `php database/seed.php` before starting.


| # | Test | Steps | Expected | Actual | Pass |
|---|---|---|---|---|---|
| 1 | Wrong password | Log in as `manager` with a wrong password | "Wrong username or password.", no login | Red message shown, stayed on login page | Passed |
| 2 | Missing input | Add dish with no ingredients, click Save | "Add at least one ingredient.", nothing saved | Message "Add at least one ingredient." shown, dish not added | Passed |
| 3 | Successful update | Edit Chana Masala, change the price, save | New price shows in the table, status says saved | Price changed to Rs 750, status said "Chana Masala saved. Timestamp updated." | Passed |
| 4 | Duplicate name | Add a dish named like an existing dish | "A dish with this name already exists.", nothing added | Message "A dish with this name already exists." shown, dish not added | Passed |
| 5 | Not logged in | In a private window open `http://localhost:8000/api/dishes.php` | Status 401, `{"error":"Please log in."}` | Page showed {"error":"Please log in."} | Passed |
| 6 | Missing CSRF token | Logged in, run command A in the DevTools Console | Status 403 | Console printed 403 | Passed |
| 7 | Another user's dish | Logged in as `chef`, run command B | Status 404, manager's dish is not deleted | Console printed 404, Chicken Karahi still in manager's menu | Passed |

Command A:

```js
fetch("api/dishes.php",{method:"POST",headers:{"Content-Type":"application/json"},body:JSON.stringify({name:"Hack",price:100})}).then(r=>r.status).then(console.log)
```

Command B (as `chef`):

```js
fetch("api/dishes.php",{method:"DELETE",headers:{"Content-Type":"application/json","X-CSRF-Token":csrf},body:JSON.stringify({id:1})}).then(r=>r.status).then(console.log)
```

## Screenshots

| Test | Screenshot |
|---|---|
| 1 | ![](screenshots/test1-wrong-password.png) |
| 2 | ![](screenshots/test2-missing-ingredients.png) |
| 3 | ![](screenshots/test3-update.png) |
| 4 | ![](screenshots/test4-duplicate.png) |
| 5 | ![](screenshots/test5-unauthorized.png) |
| 6 | ![](screenshots/test6-csrf.png) |
| 7 | ![](screenshots/test7-ownership.png) |