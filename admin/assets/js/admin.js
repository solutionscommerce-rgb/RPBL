/* RP Beyond Limits — Admin CMS JS */
(function () {
  // Sidebar toggle (mobile)
  document.addEventListener("DOMContentLoaded", function () {
    var t = document.querySelector(".cms-menu-toggle");
    var s = document.getElementById("cms-side-nav");
    if (t && s) {
      t.addEventListener("click", function () {
        var open = s.classList.toggle("open");
        t.setAttribute("aria-expanded", String(open));
      });
    }
    // Auto-close on resize to desktop
    window.addEventListener("resize", function () {
      if (window.innerWidth > 900 && s) s.classList.remove("open");
    });

    // CSRF injection for all fetch() calls to admin endpoints
    var origFetch = window.fetch;
    window.fetch = function (url, opts) {
      opts = opts || {};
      if (typeof url === "string" && url.indexOf("/admin/") !== -1 && (!opts.headers || !opts.headers["X-CSRF-Token"])) {
        opts.headers = opts.headers || {};
        opts.headers["X-CSRF-Token"] = window.CSRF_TOKEN || "";
      }
      return origFetch.call(this, url, opts);
    };

    // AJAX confirm/publish/archive buttons via data-action
    document.addEventListener("click", function (e) {
      var btn = e.target.closest("[data-action]");
      if (!btn) return;
      e.preventDefault();
      var action = btn.dataset.action;
      var url = btn.dataset.url;
      var confirmMsg = btn.dataset.confirm;
      if (confirmMsg && !window.confirm(confirmMsg)) return;
      var fd = new FormData();
      fd.append("csrf", window.CSRF_TOKEN);
      fetch(url, { method: "POST", body: fd, headers: { "X-CSRF-Token": window.CSRF_TOKEN } })
        .then(function (r) { return r.json(); })
        .then(function (data) {
          if (data.redirect) { window.location.href = data.redirect; return; }
          if (data.ok) {
            if (btn.dataset.reload) window.location.reload();
            else if (btn.dataset.hide) { var el = document.getElementById(btn.dataset.hide); if (el) el.style.display = "none"; }
            if (window.flashMsg) window.flashMsg(data.message || "Saved", "success");
          } else {
            window.alert(data.message || "Action failed");
          }
        })
        .catch(function () { window.alert("Network error. Please try again."); });
    });
  });

  window.flashMsg = function (text, type) {
    var f = document.createElement("div");
    f.className = "alert alert-" + (type || "info");
    f.textContent = text;
    var main = document.getElementById("main");
    if (main) main.insertBefore(f, main.firstChild);
    window.scrollTo({ top: 0, behavior: "smooth" });
  };
})();
