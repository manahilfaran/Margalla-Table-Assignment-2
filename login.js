const $ = id => document.getElementById(id);
let csrf = "";

async function request(method, body, url) {
  const res = await fetch(url, {
    method,
    headers: { "Content-Type": "application/json", "X-CSRF-Token": csrf },
    body: body ? JSON.stringify(body) : undefined
  });
  const data = await res.json().catch(() => ({}));
  if (!res.ok) throw new Error(data.error || "Request failed (" + res.status + ")");
  return data;
}

// If the person is already logged in, skip this page. Otherwise get a CSRF token.
(async () => {
  if (new URLSearchParams(location.search).has("expired")) {
    $("lMsg").textContent = "Your session ended. Please log in again.";
  }
  try {
    const s = await request("GET", undefined, "api/session.php");
    csrf = s.csrf;
    if (s.loggedIn) location.replace("index.html");
    else $("lUser").focus();
  } catch (err) {
    $("lMsg").textContent = "Could not reach the server: " + err.message;
  }
})();

$("loginForm").addEventListener("submit", async e => {
  e.preventDefault();
  const username = $("lUser").value.trim(), password = $("lPass").value;
  if (!username || !password) { $("lMsg").textContent = "Enter a username and a password."; return; }
  $("lBtn").disabled = true;
  $("lMsg").textContent = "Signing in…";
  try {
    await request("POST", { username, password }, "api/login.php");
    location.replace("index.html");
  } catch (err) {
    $("lMsg").textContent = err.message;
    $("lBtn").disabled = false;
  }
});