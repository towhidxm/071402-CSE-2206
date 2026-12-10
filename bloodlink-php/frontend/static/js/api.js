function appBase() {
  return window.APP_BASE || "";
}

/** WAMP-safe: /api/foo -> /bloodlink-php/api/index.php/foo (no Apache rewrite needed). */
function apiUrl(path) {
  if (!path.startsWith("/")) path = "/" + path;
  if (path.startsWith("/api/") || path === "/api") {
    return appBase() + path.replace(/^\/api/, "/api/index.php");
  }
  return appBase() + path;
}

let bloodlinkCsrfTokenPromise = null;
async function secureFetch(url, options = {}) {
  const method = String(options.method || "GET").toUpperCase();
  const headers = new Headers(options.headers || {});
  if (!["GET", "HEAD", "OPTIONS"].includes(method)) {
    if (!bloodlinkCsrfTokenPromise) {
      bloodlinkCsrfTokenPromise = fetch(apiUrl("/api/auth/csrf"), { credentials: "same-origin" })
        .then((response) => response.json())
        .then((data) => data.csrf_token);
    }
    headers.set("X-CSRF-Token", await bloodlinkCsrfTokenPromise);
  }
  return fetch(url, { ...options, headers, credentials: "same-origin" });
}
