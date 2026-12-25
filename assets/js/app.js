/* ============================================================
   RP Beyond Limits - Core JS
   Modules:
     - a11y (theme/text-size/contrast with localStorage)
     - api (fetch wrapper for /api/* endpoints)
     - menu (mobile menu toggle)
     - search (directory search + render)
     - directory (list rendering)
     - trials (clinical trials list + detail)
     - analytics (event beacon)
     - sw (service worker registration)
   ============================================================ */
(function (global) {
  "use strict";

  // -------------------------------------------------- Live toast & copy helper
  const UIFeedback = (function () {
    let toastEl = null;
    let hideTimer = null;
    function ensureToast() {
      if (toastEl && document.body.contains(toastEl)) return toastEl;
      toastEl = document.createElement("div");
      toastEl.id = "rpbl-toast-live";
      toastEl.className = "toast-live";
      toastEl.setAttribute("role", "status");
      toastEl.setAttribute("aria-live", "polite");
      toastEl.setAttribute("aria-atomic", "true");
      document.body.appendChild(toastEl);
      return toastEl;
    }
    function announce(msg) {
      if (!msg) return;
      const el = ensureToast();
      el.textContent = msg;
      el.classList.add("is-visible");
      clearTimeout(hideTimer);
      hideTimer = setTimeout(function () {
        el.classList.remove("is-visible");
      }, 4500);
    }
    async function copyText(text, successMsg) {
      if (!text) return false;
      try {
        if (navigator.clipboard && navigator.clipboard.writeText) {
          await navigator.clipboard.writeText(text);
          announce(successMsg || ("Copied: " + text));
          return true;
        }
      } catch (e) {}
      try {
        const ta = document.createElement("textarea");
        ta.value = text;
        ta.setAttribute("readonly", "");
        ta.style.cssText = "position:fixed;top:-9999px;left:-9999px";
        document.body.appendChild(ta);
        ta.select();
        const ok = document.execCommand("copy");
        ta.remove();
        if (ok) {
          announce(successMsg || ("Copied: " + text));
          return true;
        }
      } catch (e2) {}
      announce("Could not copy automatically. Value: " + text);
      return false;
    }
    function initGlobalContactHandlers() {
      document.addEventListener("click", function (e) {
        const copyBtn = e.target.closest("[data-copy-value]");
        if (copyBtn) {
          e.preventDefault();
          const val = copyBtn.getAttribute("data-copy-value") || "";
          const label = copyBtn.getAttribute("data-copy-label") || "Copied";
          copyText(val, label + ": " + val).then(function (ok) {
            if (ok) {
              const orig = copyBtn.dataset.origText || copyBtn.textContent;
              copyBtn.dataset.origText = orig;
              copyBtn.textContent = "Copied ✓";
              setTimeout(function () { copyBtn.textContent = orig; }, 2200);
            }
          });
          return;
        }
        const saveBtn = e.target.closest("button[data-save]");
        if (saveBtn) {
          e.preventDefault();
          const id = saveBtn.getAttribute("data-save");
          const title = saveBtn.getAttribute("data-save-title") || "Saved resource";
          const url = saveBtn.getAttribute("data-save-url") || "/discover/";
          let list = [];
          try { list = JSON.parse(localStorage.getItem("rpbbl.saved") || "[]"); } catch (err) {}
          const idx = list.findIndex(function (x) { return String(x.id) === String(id); });
          if (idx >= 0) {
            list.splice(idx, 1);
            saveBtn.textContent = "Save";
            saveBtn.setAttribute("aria-pressed", "false");
            announce("Removed '" + title + "' from saved resources on this device.");
          } else {
            list.unshift({ id: id, title: title, url: url, savedAt: Date.now() });
            saveBtn.textContent = "Saved ✓";
            saveBtn.setAttribute("aria-pressed", "true");
            announce("Saved '" + title + "' to My Profile on this device.");
          }
          try { localStorage.setItem("rpbbl.saved", JSON.stringify(list)); } catch (err) {}
          return;
        }
        const mailLink = e.target.closest('a[href^="mailto:"]');
        if (mailLink) {
          announce("Opening your email app. Nothing has been sent yet. If no mail app opens, use Copy email.");
          return;
        }
        const telLink = e.target.closest('a[href^="tel:"]');
        if (telLink) {
          announce("Opening your phone dialler. No call has been placed yet. If no dialler opens, use Copy number.");
        }
      });
    }
    return { announce, copyText, initGlobalContactHandlers };
  })();

  // -------------------------------------------------- A11Y settings
  const A11Y = (function () {
    const KEY = "rpbbl.a11y";
    const defaults = { theme: "light", textSize: "normal", contrast: "normal", invert: "off", motion: "normal" };
    const textSizeCycle = ["normal", "large", "xlarge", "xxlarge"];
    let s;

    function load() {
      try { s = Object.assign({}, defaults, JSON.parse(localStorage.getItem(KEY) || "{}")); }
      catch (e) { s = Object.assign({}, defaults); }
      return s;
    }
    function save() { try { localStorage.setItem(KEY, JSON.stringify(s)); } catch (e) {} }
    function apply() {
      const root = document.documentElement;
      root.setAttribute("data-theme", s.theme);
      root.setAttribute("data-text-size", s.textSize);
      root.setAttribute("data-contrast", s.contrast);
      root.setAttribute("data-invert", s.invert || "off");
      root.setAttribute("data-motion", s.motion || "normal");

      // Update all toggle buttons cleanly without destroying pill icon+label children
      const sizeFullLabels = { normal: "Text Size", large: "Text: Large", xlarge: "Text: XL", xxlarge: "Text: XXL" };
      const sizeShortLabels = { normal: "Text +", large: "Text L", xlarge: "Text XL", xxlarge: "Text XXL" };
      const buttons = document.querySelectorAll("[data-a11y-toggle]");
      buttons.forEach(function (b) {
        const group = b.dataset.a11yToggle;
        const val = b.dataset.a11yValue;
        const isActive = (group === "textSize" && b.tagName === "BUTTON")
          ? (s.textSize !== "normal")
          : (s[group] === val);
        b.setAttribute("aria-pressed", String(isActive));
        b.classList.toggle("is-active", isActive);
        if (group === "textSize" && b.tagName === "BUTTON") {
          b.setAttribute("aria-label", "Text size: " + s.textSize + " (tap to cycle Normal, Large, Extra Large, Very Large)");
          b.setAttribute("title", "Text size: " + s.textSize + " (tap to cycle)");
          const fullEl = b.querySelector(".a11y-label-full");
          const shortEl = b.querySelector(".a11y-label-short");
          if (fullEl) fullEl.textContent = sizeFullLabels[s.textSize] || "Text Size";
          if (shortEl) shortEl.textContent = sizeShortLabels[s.textSize] || "Text +";
          if (!fullEl && !shortEl) {
            const labels = { normal: "A", large: "A+", xlarge: "A++", xxlarge: "A+++" };
            b.textContent = labels[s.textSize] || "A";
          }
        }
      });

      // Only swap raw icon/symbol on legacy compact icon-btns that lack .a11y-label-full
      const themeBtn = document.querySelector('button.icon-btn[data-a11y-toggle="theme"]');
      if (themeBtn) {
        const isDark = s.theme === "dark";
        themeBtn.setAttribute("aria-pressed", String(isDark));
        themeBtn.setAttribute("aria-label", isDark ? "Switch to light mode" : "Switch to dark mode");
        themeBtn.setAttribute("title", isDark ? "Switch to light mode" : "Switch to dark mode");
        themeBtn.classList.toggle("is-active", isDark);
        const moonIcon = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>';
        const sunIcon = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/></svg>';
        themeBtn.innerHTML = isDark ? sunIcon : moonIcon;
      }

      syncHeaderOffset();
    }
    let headerObserver = null;
    function syncHeaderOffset() {
      const hdr = document.querySelector(".site-header");
      if (hdr && hdr.offsetHeight > 0) {
        document.documentElement.style.setProperty("--header-total-h", hdr.offsetHeight + "px");
      }
      if (hdr && !headerObserver && typeof ResizeObserver === "function") {
        headerObserver = new ResizeObserver(function () {
          if (hdr.offsetHeight > 0) {
            document.documentElement.style.setProperty("--header-total-h", hdr.offsetHeight + "px");
          }
        });
        headerObserver.observe(hdr);
      }
    }
    window.addEventListener("resize", syncHeaderOffset);
    window.addEventListener("load", syncHeaderOffset);
    function set(group, val) {
      s[group] = val;
      save(); apply();
      UIFeedback.announce("Display preference updated: " + group + " set to " + val + ".");
    }
    function reset() {
      s = Object.assign({}, defaults);
      save(); apply();
      UIFeedback.announce("Display preferences reset to defaults.");
    }
    function toggle(group) {
      if (group === "theme") {
        s.theme = (s.theme === "dark") ? "light" : "dark";
      } else if (group === "textSize") {
        const idx = textSizeCycle.indexOf(s.textSize);
        const nextIdx = (idx + 1) % textSizeCycle.length;
        s.textSize = textSizeCycle[nextIdx];
      } else if (group === "contrast") {
        s.contrast = (s.contrast === "high") ? "normal" : "high";
      } else if (group === "invert") {
        s.invert = (s.invert === "smart") ? "off" : "smart";
      } else if (group === "motion") {
        s.motion = (s.motion === "reduce") ? "normal" : "reduce";
      }
      save(); apply();
      UIFeedback.announce("Display preference updated: " + group + " set to " + s[group] + ".");
    }
    function init() {
      load();
      if (!localStorage.getItem(KEY) && window.matchMedia
          && window.matchMedia("(prefers-color-scheme: dark)").matches) {
        s.theme = "dark";
      }
      if (!localStorage.getItem(KEY) && window.matchMedia
          && window.matchMedia("(prefers-reduced-motion: reduce)").matches) {
        s.motion = "reduce";
      }
      apply();
      document.querySelectorAll("[data-a11y-toggle]").forEach(function (b) {
        const isRadioInput = b.type === "radio";
        const isNamedButton = b.tagName === "BUTTON" && b.hasAttribute("name");
        b.addEventListener("click", function () {
          const group = b.dataset.a11yToggle;
          const val = b.dataset.a11yValue;
          if (isRadioInput) {
            set(group, val);
          } else if (group === "textSize") {
            toggle("textSize");
          } else if (isNamedButton) {
            if (s[group] === val) set(group, defaults[group]);
            else set(group, val);
          } else {
            toggle(group);
          }
        });
      });

      // Keyboard shortcuts: D = dark mode, T = text size, C = high contrast, I = smart inversion
      document.addEventListener("keydown", function (e) {
        if (e.target.tagName === "INPUT" || e.target.tagName === "TEXTAREA" || e.target.tagName === "SELECT" || e.target.isContentEditable) return;
        if (e.metaKey || e.ctrlKey || e.altKey) return;
        if (e.key === "d" || e.key === "D") { toggle("theme"); e.preventDefault(); }
        else if (e.key === "t" || e.key === "T") { toggle("textSize"); e.preventDefault(); }
        else if (e.key === "c" || e.key === "C") { toggle("contrast"); e.preventDefault(); }
        else if (e.key === "i" || e.key === "I") { toggle("invert"); e.preventDefault(); }
      });
    }
    return { init, apply, set, toggle, reset, get state() { return s; } };
  })();

  // -------------------------------------------------- API wrapper
  const API = (function () {
    const base = "/api";
    async function get(path, params) {
      const url = new URL(base + path, window.location.origin);
      if (params) Object.keys(params).forEach(function (k) {
        if (params[k] !== undefined && params[k] !== null && params[k] !== "")
          url.searchParams.set(k, params[k]);
      });
      const res = await fetch(url.toString(), { headers: { "Accept": "application/json" } });
      // For 503/db_not_ready responses the PHP returns a JSON body with {error: 'db_not_ready'}.
      // Return that JSON directly so callers can detect it and fall back to static data.
      // Only throw for genuine network/server failures where no JSON body is available.
      if (!res.ok) {
        let body = null;
        try { body = await res.json(); } catch (e) {}
        if (body && body.error) {
          // Known API error (db_not_ready, db_not_configured, not_found, etc.) - return for caller to handle
          return body;
        }
        const err = new Error("HTTP " + res.status);
        err.status = res.status;
        err.body = body;
        throw err;
      }
      return res.json();
    }
    async function post(path, body) {
      const res = await fetch(base + path, {
        method: "POST",
        headers: { "Content-Type": "application/json", "Accept": "application/json" },
        body: JSON.stringify(body || {})
      });
      if (!res.ok) {
        const err = new Error("HTTP " + res.status);
        err.status = res.status;
        try { err.body = await res.json(); } catch (e) {}
        throw err;
      }
      return res.json();
    }
    return { get, post };
  })();

  // -------------------------------------------------- Mobile menu
  const Menu = (function () {
    function init() {
      const toggle = document.querySelector(".menu-toggle");
      const menu = document.querySelector(".mobile-menu");
      if (!toggle || !menu) return;
      toggle.addEventListener("click", function () {
        const open = !menu.classList.contains("open");
        if (open) {
          menu.removeAttribute("hidden"); // hidden attr overrides CSS display - must remove it
          requestAnimationFrame(function () { menu.classList.add("open"); });
        } else {
          menu.classList.remove("open");
          // Restore hidden after the CSS transition completes
          setTimeout(function () { if (!menu.classList.contains("open")) menu.setAttribute("hidden", ""); }, 300);
        }
        toggle.setAttribute("aria-expanded", String(open));
      });
      // Close on resize to desktop
      window.addEventListener("resize", function () {
        if (window.innerWidth >= 900) {
          menu.classList.remove("open");
          menu.setAttribute("hidden", "");
          toggle.setAttribute("aria-expanded", "false");
        }
      });
    }
    return { init };
  })();

  // -------------------------------------------------- Analytics beacon
  const Analytics = (function () {
    let sessionKey = (function () {
      try {
        let k = sessionStorage.getItem("rpbbl.session");
        if (!k) {
          k = "s_" + Date.now().toString(36) + "_" + Math.random().toString(36).slice(2, 10);
          sessionStorage.setItem("rpbbl.session", k);
        }
        return k;
      } catch (e) { return "s_anon"; }
    })();
    function beacon(type, value, meta) {
      // Fire-and-forget; never block UI
      try {
        const body = { event_type: type, event_value: value, session_key: sessionKey, meta: meta || {} };
        if (navigator.sendBeacon) {
          navigator.sendBeacon("/api/analytics", JSON.stringify(body));
        } else {
          fetch("/api/analytics", {
            method: "POST", headers: { "Content-Type": "application/json" },
            body: JSON.stringify(body), keepalive: true
          });
        }
      } catch (e) {}
    }
    function init() {
      // Auto-track page views
      beacon("page_view", window.location.pathname);
      // Track outbound clicks on directory cards
      document.addEventListener("click", function (e) {
        const a = e.target.closest("a[data-event]");
        if (a) beacon("outbound_click", a.dataset.event, { href: a.href });
      });
    }
    return { init, beacon, sessionKey };
  })();

  // -------------------------------------------------- Escape HTML
  function escapeHtml(s) {
    if (s === undefined || s === null) return "";
    return String(s)
      .replace(/&/g, "&amp;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;")
      .replace(/"/g, "&quot;")
      .replace(/'/g, "&#39;");
  }

  function safeUrl(u) {
    if (!u) return "";
    const raw = String(u).trim();
    if (!raw) return "";
    if (raw.startsWith("/") && !raw.startsWith("//")) return raw;
    try {
      const parsed = new URL(raw);
      if (parsed.protocol === "https:" || parsed.protocol === "http:") {
        return parsed.href;
      }
    } catch (e) {}
    return "";
  }

  // -------------------------------------------------- Helpers for rendering
  function qs(name, def) {
    const u = new URL(window.location.href);
    return u.searchParams.get(name) || def || "";
  }
  function setQs(updates) {
    const u = new URL(window.location.href);
    Object.keys(updates).forEach(function (k) {
      if (updates[k] === "" || updates[k] === null || updates[k] === undefined)
        u.searchParams.delete(k);
      else u.searchParams.set(k, updates[k]);
    });
    window.history.pushState({}, "", u.toString());
  }

  // -------------------------------------------------- Static data fallback
  // Used when /api/* returns db_not_ready - lets the directory work
  // out-of-the-box even before the database is set up.
  const StaticData = (function () {
    let cache = {};
    async function fetchJson(path) {
      if (cache[path]) return cache[path];
      let r = null;
      const cleanPath = path.replace(/^\//, "");
      const candidates = [
        path,
        cleanPath,
        "../" + cleanPath,
        "../../" + cleanPath,
        "./" + cleanPath
      ];
      for (let i = 0; i < candidates.length; i++) {
        try {
          const res = await fetch(candidates[i], { headers: { "Accept": "application/json" } });
          if (res && res.ok) { r = res; break; }
        } catch (e) {}
      }
      if (!r || !r.ok) throw new Error("HTTP " + (r ? r.status : "Failed"));
      const text = await r.text();
      const data = JSON.parse(text);
      cache[path] = data;
      return data;
    }
    async function directory() {
      const items = (await fetchJson("/assets/data/directory.json")).items || [];
      // Pre-compute lowercase search haystack once in memory for <5ms instant filtering
      for (let i = 0; i < items.length; i++) {
        const r = items[i];
        if (r._haystack === undefined) {
          const specText = Array.isArray(r.named_specialists)
            ? r.named_specialists.map(function (s) { return (s.name || "") + " " + (s.clinic || ""); }).join(" ")
            : "";
          r._haystack = (
            (r.organization_name || "") + " " +
            (r.organization_name_normalized || "") + " " +
            (r.parent_organization || "") + " " +
            (r.branch_location || "") + " " +
            (r.city || "") + " " +
            (r.country || "") + " " +
            (r.country_normalized || "") + " " +
            (r.state_province || "") + " " +
            (r.provider_group || "") + " " +
            (r.source_category || "") + " " +
            (r.provider_type || "") + " " +
            (r.maps_category || "") + " " +
            (r.rp_relevance || "") + " " +
            (r.services || "") + " " +
            (r.accessibility || "") + " " +
            (r.service_area || "") + " " +
            (r.public_address || "") + " " +
            specText
          ).toLowerCase();
        }
      }
      return items;
    }
    async function trials() { return (await fetchJson("/assets/data/trials.json")).items || []; }
    async function videos() { return (await fetchJson("/assets/data/videos.json")).items || []; }
    async function trialSites() {
      const all = await fetchJson("/assets/data/trial_sites.json");
      return all.items || [];
    }
    async function trialSitesByNct(nct) {
      const data = await fetchJson("/assets/data/trial_details.json");
      return (data.items && data.items[nct]) || [];
    }
    async function filters() { return fetchJson("/assets/data/filters.json"); }
    async function stats() { return fetchJson("/assets/data/stats.json"); }

    // Verified major city coordinates (only used for approximate city-centre straight-line distance)
    const CITY_COORDS = {
      "london": [51.5074, -0.1278], "manchester": [53.4808, -2.2426], "birmingham": [52.4862, -1.8904],
      "edinburgh": [55.9533, -3.1883], "glasgow": [55.8642, -4.2518], "oxford": [51.7520, -1.2577],
      "new york": [40.7128, -74.0060], "boston": [42.3601, -71.0589], "los angeles": [34.0522, -118.2437],
      "chicago": [41.8781, -87.6298], "philadelphia": [39.9526, -75.1652], "baltimore": [39.2904, -76.6122],
      "miami": [25.7617, -80.1918], "houston": [29.7604, -95.3698], "san francisco": [37.7749, -122.4194],
      "washington": [38.9072, -77.0369], "seattle": [47.6062, -122.3321], "atlanta": [33.7490, -84.3880],
      "toronto": [43.6532, -79.3832], "montreal": [45.5017, -73.5673], "vancouver": [49.2827, -123.1207],
      "ottawa": [45.4215, -75.6972], "calgary": [51.0447, -114.0719],
      "paris": [48.8566, 2.3522], "lyon": [45.7640, 4.8357], "marseille": [43.2965, 5.3698],
      "berlin": [52.5200, 13.4050], "munich": [48.1351, 11.5820], "tubingen": [48.5216, 9.0576], "hamburg": [53.5511, 9.9937],
      "madrid": [40.4168, -3.7038], "barcelona": [41.3874, 2.1686], "rome": [41.9028, 12.4964], "milan": [45.4642, 9.1900],
      "amsterdam": [52.3676, 4.9041], "rotterdam": [51.9244, 4.4777], "brussels": [50.8503, 4.3517],
      "zurich": [47.3769, 8.5417], "geneva": [46.2044, 6.1432], "vienna": [48.2082, 16.3738],
      "dublin": [53.3498, -6.2603], "stockholm": [59.3293, 18.0686], "oslo": [59.9139, 10.7522],
      "copenhagen": [55.6761, 12.5683], "helsinki": [60.1699, 24.9384], "lisbon": [38.7223, -9.1393],
      "sydney": [-33.8688, 151.2093], "melbourne": [-37.8136, 144.9631], "brisbane": [-27.4698, 153.0251],
      "perth": [-31.9505, 115.8605], "auckland": [-36.8485, 174.7633],
      "dubai": [25.2048, 55.2708], "abu dhabi": [24.4539, 54.3773], "riyadh": [24.7136, 46.6753],
      "doha": [25.2854, 51.5310], "cairo": [30.0444, 31.2357], "casablanca": [33.5731, -7.5898],
      "rabat": [34.0209, -6.8416], "tunis": [36.8065, 10.1815], "algiers": [36.7538, 3.0588],
      "istanbul": [41.0082, 28.9784], "ankara": [39.9334, 32.8597],
      "karachi": [24.8607, 67.0011], "lahore": [31.5204, 74.3587], "islamabad": [33.6844, 73.0479],
      "delhi": [28.6139, 77.2090], "new delhi": [28.6139, 77.2090], "mumbai": [19.0760, 72.8777],
      "bengaluru": [12.9716, 77.5946], "bangalore": [12.9716, 77.5946], "chennai": [13.0827, 80.2707],
      "hyderabad": [17.3850, 78.4867], "singapore": [1.3521, 103.8198], "kuala lumpur": [3.1390, 101.6869],
      "tokyo": [35.6762, 139.6503], "osaka": [34.6937, 135.5023], "seoul": [37.5665, 126.9780],
      "beijing": [39.9042, 116.4074], "shanghai": [31.2304, 121.4737], "hong kong": [22.3193, 114.1694],
      "johannesburg": [-26.2041, 28.0473], "cape town": [-33.9249, 18.4241], "nairobi": [-1.2921, 36.8219],
      "lagos": [6.5244, 3.3792], "sao paulo": [-23.5505, -46.6333], "rio de janeiro": [-22.9068, -43.1729],
      "mexico city": [19.4326, -99.1332], "buenos aires": [-34.6037, -58.3816], "bogota": [4.7110, -74.0721]
    };

    function haversineKm(c1, c2) {
      const toRad = function (d) { return d * Math.PI / 180; };
      const R = 6371;
      const dLat = toRad(c2[0] - c1[0]);
      const dLon = toRad(c2[1] - c1[1]);
      const a = Math.sin(dLat / 2) * Math.sin(dLat / 2) +
        Math.cos(toRad(c1[0])) * Math.cos(toRad(c2[0])) *
        Math.sin(dLon / 2) * Math.sin(dLon / 2);
      return Math.round(2 * R * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a)));
    }

    function classifyScope(r) {
      const area = ((r.service_area || "") + " " + (r.city || "") + " " + (r.country || "") + " " + (r.region || "")).toLowerCase();
      if (area.includes("online") || area.includes("virtual") || area.includes("telehealth") || area.includes("remote")) {
        return { kind: "online", label: "Online / Remote service" };
      }
      if (area.includes("international") || area.includes("global") || area.includes("worldwide") || (!r.city && (r.region === "International" || area.includes("national") || area.includes("nationwide") || area.includes("countrywide")))) {
        return { kind: "online", label: "National / Online / Global" };
      }
      if (!r.city) {
        return { kind: "online", label: "National / Regional service" };
      }
      return { kind: "local", label: "Local / In-person" };
    }

    function classifyExpertise(r) {
      const blob = ((r.rp_relevance || "") + " " + (r.evidence_notes || "") + " " + (r.services || "")).toLowerCase();
      const isClinical = (r.provider_group || "").toLowerCase().includes("clinical") ||
        (r.source_category || "").toLowerCase().includes("clinic") ||
        (r.source_category || "").toLowerCase().includes("hospital") ||
        (r.source_category || "").toLowerCase().includes("ophthalm");
      if (!isClinical) return null;
      const hasIrpEvidence = blob.includes("inherited retinal") || blob.includes("retinitis pigmentosa") || blob.includes("ird") || blob.includes("ocular genetics") || blob.includes("rpe65");
      if (hasIrpEvidence && r.verification_source) {
        return { verified: true, label: "RP / IRD evidence noted - confirm specialist availability" };
      }
      return { verified: false, label: "General eye / retina clinic - confirm RP/IRD expertise directly" };
    }

    // Country abbreviation & alias map (fixes B7: "USA", "UK", etc.)
    const COUNTRY_ALIASES = {
      "usa": "united states", "us": "united states", "u.s.": "united states", "u.s.a.": "united states", "america": "united states",
      "uk": "united kingdom", "u.k.": "united kingdom", "gb": "united kingdom", "britain": "united kingdom", "great britain": "united kingdom", "england": "united kingdom",
      "uae": "united arab emirates", "u.a.e.": "united arab emirates",
      "nz": "new zealand", "ksa": "saudi arabia", "aus": "australia", "can": "canada", "pk": "pakistan", "pak": "pakistan", "ind": "india"
    };

    function getDirectionsUrl(r) {
      if (r.google_maps_url) return r.google_maps_url;
      const addr = (r.public_address || "").replace(/\s+/g, " ").trim();
      if (!addr) return "";
      // Do not offer driving directions to a PO Box only
      if (/^p\.?\s*o\.?\s*box\b/i.test(addr)) return "";
      const query = [addr, r.postcode || "", r.country || ""].filter(Boolean).join(", ");
      return "https://www.google.com/maps/search/?api=1&query=" + encodeURIComponent(query);
    }

    // Client-side search/filter/pagination on the static directory dataset
    function searchDirectory(allItems, opts) {
      const q = (opts.q || "").trim().toLowerCase();
      const country = opts.country || "";
      const city = opts.city || "";
      const category = opts.category || "";
      const region = opts.region || "";
      const group = opts.group || "";
      const page = Math.max(1, parseInt(opts.page || "1", 10));
      const perPage = Math.min(60, Math.max(1, parseInt(opts.per_page || "12", 10)));

      const countryLower = country.trim().toLowerCase();
      const cityLower = city.trim().toLowerCase();
      const categoryLower = category.trim().toLowerCase();
      const groupLower = group.trim().toLowerCase();
      const verifiedOnly = !!opts.verifiedOnly;

      let filtered = allItems.filter(function (r) {
        if (verifiedOnly && !r.rp_specialist_verified) return false;
        if (countryLower) {
          const c1 = (r.country || "").toLowerCase();
          const c2 = (r.country_normalized || "").toLowerCase();
          if (c1 !== countryLower && c2 !== countryLower) return false;
        }
        if (cityLower) {
          const rc = (r.city || "").trim().toLowerCase();
          if (rc !== cityLower) return false;
        }
        if (categoryLower) {
          const cat1 = (r.source_category || "").toLowerCase();
          const cat2 = (r.provider_group || "").toLowerCase();
          const cat3 = (r.provider_type || "").toLowerCase();
          const cat4 = (r.maps_category || "").toLowerCase();
          if (cat1 !== categoryLower && cat2 !== categoryLower && cat3 !== categoryLower && cat4 !== categoryLower) return false;
        }
        if (region && r.region !== region) return false;
        if (groupLower) {
          const pg = (r.provider_group || "").toLowerCase();
          if (pg !== groupLower) return false;
        }
        if (q) {
          // Multi-word search using pre-indexed _haystack + country aliases
          const haystack = r._haystack || "";
          const words = q.split(/\s+/).filter(Boolean);
          for (let i = 0; i < words.length; i++) {
            const w = words[i];
            const clean = w.replace(/^[.,;:!?()]+|[.,;:!?()]+$/g, "");
            const alias = COUNTRY_ALIASES[w] || COUNTRY_ALIASES[clean];
            if (alias) {
              const c1 = (r.country || "").toLowerCase();
              const c2 = (r.country_normalized || "").toLowerCase();
              if (c1 !== alias && c2 !== alias && haystack.indexOf(alias) === -1 && haystack.indexOf(w) === -1) return false;
            } else if (haystack.indexOf(w) === -1) {
              return false;
            }
          }
        }
        return true;
      });

      // Rank: recommended (Flagship IRD > Verified RP Trial Sites > others) or user sort
      const sort = opts.sort || "recommended";
      function priorityScore(r) {
        if (r.record_origin === "verified_ird_centre" && Array.isArray(r.named_specialists) && r.named_specialists.length > 0) return -1;
        if (r.record_origin === "verified_ird_centre") return 0;
        if (r.rp_specialist_verified) return 1;
        if ((r.provider_group || "").toLowerCase().includes("clinical")) return 2;
        return 3;
      }
      if (q) {
        filtered.sort(function (a, b) {
          const aName = (a.organization_name_normalized || a.organization_name || "").toLowerCase();
          const bName = (b.organization_name_normalized || b.organization_name || "").toLowerCase();
          const aStarts = aName.indexOf(q) === 0 ? 0 : 1;
          const bStarts = bName.indexOf(q) === 0 ? 0 : 1;
          if (aStarts !== bStarts) return aStarts - bStarts;
          const pa = priorityScore(a), pb = priorityScore(b);
          if (pa !== pb) return pa - pb;
          return aName.localeCompare(bName);
        });
      } else if (sort === "recommended") {
        filtered.sort(function (a, b) {
          const pa = priorityScore(a), pb = priorityScore(b);
          if (pa !== pb) return pa - pb;
          return (a.organization_name || "").localeCompare(b.organization_name || "");
        });
      } else if (sort === "country") {
        filtered.sort(function (a, b) {
          return (a.country || "").localeCompare(b.country || "");
        });
      } else if (sort === "category") {
        filtered.sort(function (a, b) {
          return (a.source_category || "").localeCompare(b.source_category || "");
        });
      } else {
        filtered.sort(function (a, b) {
          return (a.organization_name || "").localeCompare(b.organization_name || "");
        });
      }

      const total = filtered.length;
      const offset = (page - 1) * perPage;
      const items = filtered.slice(offset, offset + perPage);
      return {
        items: items,
        total: total,
        page: page,
        per_page: perPage,
        pages: total > 0 ? Math.ceil(total / perPage) : 0
      };
    }

    function findNearestAlternatives(allItems, opts) {
      const countryLower = (opts.country || "").trim().toLowerCase();
      const cityLower = (opts.city || "").trim().toLowerCase();
      const originCoords = cityLower ? CITY_COORDS[cityLower] : null;
      const candidates = [];

      allItems.forEach(function (r) {
        const rc = (r.country || "").toLowerCase();
        const rcn = (r.country_normalized || "").toLowerCase();
        const rCity = (r.city || "").trim().toLowerCase();
        const sameCountry = countryLower && (rc === countryLower || rcn === countryLower);
        const scope = classifyScope(r);
        let distKm = null;
        if (originCoords && rCity && CITY_COORDS[rCity] && rCity !== cityLower) {
          distKm = haversineKm(originCoords, CITY_COORDS[rCity]);
        }
        if (sameCountry) {
          candidates.push({ item: r, distKm: distKm, tier: distKm !== null ? 1 : 2, scope: scope });
        } else if (scope.kind === "online" && (r.region === "International" || (r.country || "").toLowerCase() === "international" || (r.country || "").toLowerCase() === "global")) {
          candidates.push({ item: r, distKm: null, tier: 3, scope: scope });
        } else if (originCoords && distKm !== null && distKm <= 1500) {
          candidates.push({ item: r, distKm: distKm, tier: 2, scope: scope });
        }
      });

      candidates.sort(function (a, b) {
        if (a.tier !== b.tier) return a.tier - b.tier;
        if (a.distKm !== null && b.distKm !== null) return a.distKm - b.distKm;
        return (a.item.organization_name || "").localeCompare(b.item.organization_name || "");
      });

      return candidates.slice(0, 6);
    }
    function searchTrials(allItems, opts) {
      const q = (opts.q || "").trim().toLowerCase();
      const status = opts.status || "";
      const page = Math.max(1, parseInt(opts.page || "1", 10));
      const perPage = Math.min(60, Math.max(1, parseInt(opts.per_page || "12", 10)));
      let filtered = allItems.filter(function (t) {
        if (status && t.overall_status !== status) return false;
        if (q) {
          const haystack = (
            t.nct_id + " " + t.study_title + " " + t.lead_sponsor + " " +
            t.conditions + " " + t.interventions
          ).toLowerCase();
          const words = q.split(/\s+/).filter(Boolean);
          for (let i = 0; i < words.length; i++) {
            if (haystack.indexOf(words[i]) === -1) return false;
          }
        }
        return true;
      });
      // Recruiting first, then by NCT ID
      filtered.sort(function (a, b) {
        if (a.overall_status === "RECRUITING" && b.overall_status !== "RECRUITING") return -1;
        if (b.overall_status === "RECRUITING" && a.overall_status !== "RECRUITING") return 1;
        return (a.nct_id || "").localeCompare(b.nct_id || "");
      });
      const total = filtered.length;
      const offset = (page - 1) * perPage;
      const items = filtered.slice(offset, offset + perPage);
      return {
        items: items, total: total, page: page, per_page: perPage,
        pages: total > 0 ? Math.ceil(total / perPage) : 0
      };
    }
    function findResource(allItems, slug) {
      return allItems.find(function (r) { return r.slug === slug || r.record_id === slug; });
    }
    function findTrial(allItems, nct) {
      return allItems.find(function (t) { return t.nct_id === nct; });
    }
    return {
      directory, trials, trialSites, trialSitesByNct, filters, stats, videos,
      searchDirectory, searchTrials, findResource, findTrial,
      classifyScope, classifyExpertise, findNearestAlternatives, getDirectionsUrl
    };
  })();

  // -------------------------------------------------- Directory list page
  const Directory = (function () {
    const LAST_KEY = "rpbbl.discover.lastSearch";
    let state = { q: "", country: "", city: "", category: "", region: "", group: "", verifiedOnly: false, sort: "recommended", page: 1, perPage: 12 };
    let allDirectoryCache = null;

    function persistState() {
      try {
        sessionStorage.setItem(LAST_KEY, JSON.stringify({
          q: state.q, country: state.country, city: state.city,
          category: state.category, region: state.region, group: state.group,
          verifiedOnly: state.verifiedOnly, sort: state.sort
        }));
      } catch (e) {}
    }

    function initState() {
      const hasQs = window.location.search.length > 1;
      let saved = {};
      if (!hasQs) {
        try { saved = JSON.parse(sessionStorage.getItem(LAST_KEY) || "{}"); } catch (e) {}
      }
      state.q = qs("q", saved.q || "");
      state.country = qs("country", saved.country || "");
      state.city = qs("city", saved.city || "");
      state.category = qs("category", saved.category || "");
      state.region = qs("region", saved.region || "");
      state.group = qs("group", saved.group || "");
      state.verifiedOnly = qs("verified", saved.verifiedOnly ? "1" : "") === "1";
      state.sort = qs("sort", saved.sort || "recommended");
      state.page = parseInt(qs("page", "1"), 10) || 1;
      state.perPage = parseInt(qs("per_page", "12"), 10) || 12;
      syncFilterUI();
      updateActiveFilterCount();
    }

    function populateCitySelects(countryName) {
      const selects = [
        document.getElementById("filter-city"),
        document.getElementById("sidebar-city"),
        document.getElementById("drawer-city")
      ].filter(Boolean);
      if (!selects.length) return;
      if (!allDirectoryCache) return;

      const cLower = (countryName || "").trim().toLowerCase();
      const cityCounts = {};
      allDirectoryCache.forEach(function (r) {
        if (cLower) {
          const r1 = (r.country || "").toLowerCase();
          const r2 = (r.country_normalized || "").toLowerCase();
          if (r1 !== cLower && r2 !== cLower) return;
        }
        const city = (r.city || "").trim();
        if (city) cityCounts[city] = (cityCounts[city] || 0) + 1;
      });
      const cities = Object.keys(cityCounts).sort(function (a, b) { return a.localeCompare(b); });
      const optsHtml = '<option value="">All cities</option>' + cities.map(function (c) {
        return `<option value="${escapeHtml(c)}">${escapeHtml(c)} (${cityCounts[c]})</option>`;
      }).join("");
      selects.forEach(function (sel) {
        sel.innerHTML = optsHtml;
        if (state.city && cities.indexOf(state.city) !== -1) sel.value = state.city;
        else sel.value = "";
      });
    }

    // Sync all filter controls (inline form, sidebar, drawer) to current state
    function syncFilterUI() {
      const map = {
        "search-input": state.q,
        "filter-country": state.country, "filter-city": state.city, "filter-category": state.category,
        "filter-region": state.region, "filter-group": state.group,
        "sidebar-country": state.country, "sidebar-city": state.city, "sidebar-category": state.category,
        "sidebar-region": state.region, "sidebar-group": state.group,
        "sidebar-per-page": String(state.perPage),
        "drawer-country": state.country, "drawer-city": state.city, "drawer-category": state.category,
        "drawer-region": state.region, "drawer-group": state.group,
        "drawer-per-page": String(state.perPage),
        "sort-select": state.sort
      };
      Object.keys(map).forEach(function (id) {
        const el = document.getElementById(id);
        if (el) el.value = map[id];
      });
    }
    function updateActiveFilterCount() {
      let n = 0;
      if (state.country) n++;
      if (state.city) n++;
      if (state.category) n++;
      if (state.region) n++;
      if (state.group) n++;
      const badge = document.getElementById("active-filter-count");
      if (badge) { badge.textContent = String(n); badge.style.display = n ? "inline-block" : "none"; }
      const mobileBadge = document.getElementById("mobile-filter-badge");
      if (mobileBadge) { mobileBadge.textContent = String(n); mobileBadge.style.display = n ? "inline-block" : "none"; }
    }
    // Render active-filter pill row and wire remove buttons
    function updateFilterPills() {
      const row = document.getElementById("active-filter-pills");
      if (!row) return;
      const labelNames = { country: "Country", city: "City", category: "Service", region: "Region", group: "Provider type" };
      const active = Object.keys(labelNames).filter(function (k) { return !!state[k]; });
      row.innerHTML = active.map(function (key) {
        return '<span class="filter-pill">' + escapeHtml(labelNames[key]) + ': ' + escapeHtml(state[key]) +
          '<button type="button" aria-label="Remove ' + escapeHtml(labelNames[key]) + ' filter" data-remove-filter="' + key + '">×</button></span>';
      }).join("");
      row.querySelectorAll("[data-remove-filter]").forEach(function (btn) {
        btn.addEventListener("click", function () {
          const key = btn.getAttribute("data-remove-filter");
          state[key] = "";
          if (key === "country") state.city = "";
          state.page = 1;
          const upd = { page: "" }; upd[key] = "";
          if (key === "country") upd.city = "";
          setQs(upd); persistState(); populateCitySelects(state.country); syncFilterUI(); updateActiveFilterCount(); updateFilterPills(); load();
        });
      });
    }
    function isSaved(id) {
      try {
        const list = JSON.parse(localStorage.getItem("rpbbl.saved") || "[]");
        return list.some(function (x) { return String(x.id) === String(id); });
      } catch (e) { return false; }
    }
    function buildCard(r, distanceLabel) {
      const detailUrl = `/discover/resource/?slug=${encodeURIComponent(r.slug)}`;
      const actions = [];
      const webUrl = safeUrl(r.website);
      if (webUrl) actions.push(`<a class="action-btn" href="${escapeHtml(webUrl)}" target="_blank" rel="noopener noreferrer nofollow" data-event="website_click">Website</a>`);
      if (r.public_phone) {
        const phoneNum = r.public_phone_normalized || r.public_phone;
        actions.push(`<span class="contact-pair"><a class="action-btn" href="tel:${escapeHtml(phoneNum)}" data-event="phone_click">Call</a><button class="copy-btn" type="button" data-copy-value="${escapeHtml(r.public_phone)}" data-copy-label="Copied phone number" aria-label="Copy phone number for ${escapeHtml(r.organization_name)}">Copy number</button></span>`);
      }
      if (r.public_email) {
        actions.push(`<span class="contact-pair"><a class="action-btn" href="mailto:${escapeHtml(r.public_email)}" data-event="email_click">Email</a><button class="copy-btn" type="button" data-copy-value="${escapeHtml(r.public_email)}" data-copy-label="Copied email address" aria-label="Copy email address for ${escapeHtml(r.organization_name)}">Copy email</button></span>`);
      }
      const waUrl = safeUrl(r.public_whatsapp);
      if (waUrl) actions.push(`<a class="action-btn" href="${escapeHtml(waUrl)}" target="_blank" rel="noopener noreferrer" data-event="whatsapp_click">WhatsApp</a>`);
      const mapsUrl = StaticData.getDirectionsUrl(r);
      if (mapsUrl) actions.push(`<a class="action-btn" href="${escapeHtml(mapsUrl)}" target="_blank" rel="noopener" data-event="maps_click">Directions</a>`);
      const saved = isSaved(r.id);
      actions.push(`<button class="action-btn" type="button" data-save="${r.id}" data-save-title="${escapeHtml(r.organization_name)}" data-save-url="${detailUrl}" aria-pressed="${saved ? "true" : "false"}" data-event="save_click">${saved ? "Saved ✓" : "Save"}</button>`);

      const services = r.services ? `<div class="card-services">${escapeHtml(r.services)}</div>` : "";
      const locationBits = [r.city, r.country].filter(Boolean).map(escapeHtml).join(", ");
      const scope = StaticData.classifyScope(r);
      const expertise = StaticData.classifyExpertise(r);
      const categoryChip = r.source_category ? `<span class="card-chip chip-cat">${escapeHtml(r.source_category)}</span>` : "";
      const providerGroup = r.provider_group ? `<span class="card-chip chip-group">${escapeHtml(r.provider_group)}</span>` : "";
      const locationChip = `<span class="card-chip chip-loc">${locationBits || "Global"}</span>`;
      const verifiedChip = r.rp_specialist_verified ? `<span class="scope-badge scope-verified-rp">✓ Verified RP / IRD Centre</span>` : "";
      const scopeChip = `<span class="scope-badge scope-${scope.kind}">${escapeHtml(scope.label)}</span>`;
      const distChip = distanceLabel ? `<span class="scope-badge scope-verify">${escapeHtml(distanceLabel)}</span>` : "";
      const expertiseNote = (!r.rp_specialist_verified && expertise) ? `<p class="card-meta" style="margin:2px 0;font-size:0.84rem"><strong>Note:</strong> ${escapeHtml(expertise.label)}</p>` : "";
      const namedLine = (Array.isArray(r.named_specialists) && r.named_specialists.length > 0)
        ? `<p class="card-meta" style="margin:4px 0;font-size:0.9rem"><strong>RP Specialist${r.named_specialists.length > 1 ? "s" : ""}:</strong> ${r.named_specialists.map(function (s) { return escapeHtml(s.name); }).join(" · ")}</p>`
        : "";

      return `
        <article class="directory-card" data-entry-id="${r.id}">
          <div class="card-top">
            <a class="org-name" href="${detailUrl}">${escapeHtml(r.organization_name)}</a>
          </div>
          <div class="card-chips">${verifiedChip}${scopeChip}${locationChip}${distChip}${categoryChip}${providerGroup}</div>
          ${namedLine}
          ${expertiseNote}
          ${services}
          <div class="card-actions">${actions.join("")}</div>
        </article>`;
    }
    function render(data, allItems) {
      const grid = document.getElementById("directory-grid");
      const countEl = document.getElementById("result-count");
      if (!grid) return;
      if (!data.items || data.items.length === 0) {
        const alts = allItems ? StaticData.findNearestAlternatives(allItems, state) : [];
        let altHtml = "";
        if (alts.length > 0) {
          altHtml = `<div class="alternatives-box">
            <h3 style="margin-top:0">Nearest relevant alternatives</h3>
            <p style="color:var(--text-muted);font-size:0.95rem">No exact local listing matched your current filter. Below are the closest same-country, nearby, or national/online RP services. Approximate distances are straight-line estimates between verified city centres where available.</p>
            <div class="card-grid" style="margin-top:var(--sp-3)">${alts.map(function (a) {
              const distLabel = a.distKm !== null
                ? ("Approx. " + a.distKm + " km (" + Math.round(a.distKm * 0.621) + " mi) from " + state.city)
                : (a.scope.kind === "online" ? "National / Online alternative" : "Same country - distance not verified");
              return buildCard(a.item, distLabel);
            }).join("")}</div>
          </div>`;
        }
        grid.innerHTML = `<div class="state" style="grid-column:1/-1"><div class="icon">🔍</div><h3>No matching resources found</h3>
          <p>Check your spelling, try searching by country name (for example, <strong>United States</strong>, <strong>United Kingdom</strong>, or <strong>Pakistan</strong>), choose <strong>All cities</strong>, or clear active filters to browse all listings.</p>
          <div style="display:flex;flex-wrap:wrap;gap:var(--sp-2);justify-content:center;margin-top:var(--sp-3)">
            ${state.city ? `<button class="btn btn-primary" type="button" id="try-all-cities-btn">Show all cities in ${escapeHtml(state.country || "selected region")}</button>` : ""}
            <button class="btn btn-primary" type="button" id="empty-clear-all-btn">Clear all filters</button>
            <button class="btn btn-secondary" type="button" onclick="document.getElementById('search-input').focus()">Edit search</button>
          </div>
          ${altHtml}
        </div>`;
        const allCitiesBtn = document.getElementById("try-all-cities-btn");
        if (allCitiesBtn) {
          allCitiesBtn.addEventListener("click", function () {
            state.city = ""; state.page = 1;
            setQs({ city: "", page: "" }); persistState(); syncFilterUI(); updateActiveFilterCount(); load();
          });
        }
        const clearAllBtn = document.getElementById("empty-clear-all-btn");
        if (clearAllBtn) {
          clearAllBtn.addEventListener("click", function () {
            state.q = ""; state.country = ""; state.city = ""; state.category = ""; state.region = ""; state.group = ""; state.page = 1;
            setQs({ q: "", country: "", city: "", category: "", region: "", group: "", page: "" });
            persistState(); populateCitySelects(""); syncFilterUI(); updateActiveFilterCount(); load();
          });
        }
      } else {
        grid.innerHTML = data.items.map(function (r) { return buildCard(r, ""); }).join("");
      }
      if (countEl) {
        const locDesc = [state.city, state.country].filter(Boolean).join(", ");
        const txt = data.total === 0 ? "No exact local resources found" :
          data.total === 1 ? "1 resource found" + (locDesc ? " in " + locDesc : "") :
          `${data.total} resources found` + (locDesc ? ` in ${locDesc}` : "");
        countEl.textContent = txt;
      }
      if (grid) grid.setAttribute("aria-busy", "false");
      renderPagination(data);
      updateFilterPills();
    }
    function renderPagination(data) {
      const pg = document.getElementById("pagination");
      if (!pg) return;
      const total = data.total || 0;
      const perPage = data.per_page || state.perPage;
      const pages = Math.ceil(total / perPage);
      if (pages <= 1) { pg.innerHTML = ""; return; }
      let html = "";
      const buildHref = function (p) {
        const u = new URL(window.location.href);
        u.searchParams.set("page", String(p));
        return u.toString();
      };
      if (state.page > 1) html += `<a href="${buildHref(state.page - 1)}" rel="prev">‹ Prev</a>`;
      for (let i = 1; i <= pages; i++) {
        if (i === state.page) html += `<span class="current" aria-current="page">${i}</span>`;
        else if (Math.abs(i - state.page) <= 2 || i === 1 || i === pages) {
          html += `<a href="${buildHref(i)}">${i}</a>`;
        } else if (Math.abs(i - state.page) === 3) {
          html += `<span>…</span>`;
        }
      }
      if (state.page < pages) html += `<a href="${buildHref(state.page + 1)}" rel="next">Next ›</a>`;
      pg.innerHTML = html;
    }
    function showLoading() {
      const grid = document.getElementById("directory-grid");
      if (grid) {
        grid.innerHTML = `<div class="state"><div class="spinner"></div><h3>Loading resources…</h3></div>`;
        grid.setAttribute("aria-busy", "true");
      }
    }
    function syncQuickFilters() {
      document.querySelectorAll("#quick-filter-bar [data-qf]").forEach(function (btn) {
        const qf = btn.getAttribute("data-qf");
        let active = false;
        if (qf === "all") active = !state.verifiedOnly && !state.group;
        else if (qf === "rp_verified") active = state.verifiedOnly;
        else active = !state.verifiedOnly && state.group === qf;
        btn.classList.toggle("is-active", active);
        btn.setAttribute("aria-pressed", String(active));
      });
    }
    async function load() {
      persistState();
      syncQuickFilters();
      const params = {
        q: state.q, country: state.country, city: state.city, category: state.category,
        region: state.region, group: state.group, verifiedOnly: state.verifiedOnly,
        sort: state.sort, page: state.page, per_page: state.perPage
      };
      // Instant static-first in-memory search (eliminates 404 API round-trip latency)
      if (!allDirectoryCache) {
        showLoading();
        try {
          allDirectoryCache = await StaticData.directory();
          populateCitySelects(state.country);
        } catch (err) {
          showError();
          return;
        }
      }
      render(StaticData.searchDirectory(allDirectoryCache, params), allDirectoryCache);
      hideStaticDataNotice();
    }
    function showError() {
      const grid = document.getElementById("directory-grid");
      if (!grid) return;
      grid.innerHTML = `<div class="state">
        <div class="icon">📡</div>
        <h3>Temporarily unavailable</h3>
        <p>We're having trouble loading the directory right now. Please try again in a moment.</p>
        <p style="font-size:0.9rem;margin-top:var(--sp-2)">Or browse by category:
          <a href="/discover/?category=rehabilitation" style="color:var(--gold-500)">Rehabilitation</a> ·
          <a href="/discover/?category=patient-organisations" style="color:var(--gold-500)">Patient orgs</a> ·
          <a href="/discover/?category=clinical-services" style="color:var(--gold-500)">Clinical services</a>
        </p>
        <button class="btn btn-primary" style="margin-top:var(--sp-4)" onclick="location.reload()">Try again</button>
      </div>`;
    }
    function showStaticDataNotice() {
      const n = document.getElementById("static-data-notice");
      if (n) { n.removeAttribute("hidden"); n.hidden = false; }
    }
    function hideStaticDataNotice() {
      const n = document.getElementById("static-data-notice");
      if (n) n.hidden = true;
    }
    function onSubmit(e) {
      e.preventDefault();
      const form = e.target;
      state.q = (form.q ? form.q.value || "" : "").trim();
      const prevCountry = state.country;
      state.country = form.country ? form.country.value : "";
      state.city = (state.country !== prevCountry) ? "" : (form.city ? form.city.value : "");
      state.category = form.category ? form.category.value : "";
      state.region = form.region ? form.region.value : "";
      state.group = form.group ? form.group.value : "";
      state.page = 1;
      setQs({ q: state.q, country: state.country, city: state.city, category: state.category,
               region: state.region, group: state.group, page: "" });
      populateCitySelects(state.country);
      syncFilterUI();
      updateActiveFilterCount();
      load();
    }
    function onPop() {
      initState();
      populateCitySelects(state.country);
      load();
    }
    function init() {
      const form = document.getElementById("search-form");
      if (!form) return;
      initState();
      form.addEventListener("submit", onSubmit);
      window.addEventListener("popstate", onPop);

      // ---- Inline & Sidebar filter selects ----
      ["filter-country", "filter-city", "filter-category", "filter-region", "filter-group",
       "sidebar-country", "sidebar-city", "sidebar-category", "sidebar-region", "sidebar-group"].forEach(function (id) {
        const el = document.getElementById(id);
        if (!el) return;
        const key = id.replace("sidebar-", "").replace("filter-", "");
        el.addEventListener("change", function () {
          state[key] = el.value;
          if (key === "country") {
            state.city = "";
            populateCitySelects(state.country);
          }
          state.page = 1;
          const upd = { page: "" }; upd[key] = el.value;
          if (key === "country") upd.city = "";
          setQs(upd); syncFilterUI(); updateActiveFilterCount(); load();
        });
      });
      const drawerCountry = document.getElementById("drawer-country");
      if (drawerCountry) drawerCountry.addEventListener("change", function () {
        populateCitySelects(drawerCountry.value);
      });
      const spp = document.getElementById("sidebar-per-page");
      if (spp) spp.addEventListener("change", function () {
        state.perPage = parseInt(spp.value, 10) || 12; state.page = 1;
        setQs({ per_page: String(state.perPage), page: "" }); syncFilterUI(); load();
      });
      const sidebarClear = document.getElementById("sidebar-clear-btn");
      if (sidebarClear) sidebarClear.addEventListener("click", function () {
        state.country = ""; state.city = ""; state.category = ""; state.region = ""; state.group = ""; state.page = 1;
        setQs({ country: "", city: "", category: "", region: "", group: "", page: "" });
        populateCitySelects(""); syncFilterUI(); updateActiveFilterCount(); load();
      });

      // ---- Mobile filter drawer ----
      const mobileBtn = document.getElementById("mobile-filter-btn");
      const drawerOverlay = document.getElementById("filter-drawer-overlay");
      const drawer = document.getElementById("filter-drawer");
      function openDrawer() {
        if (!drawer) return;
        drawer.hidden = false;
        requestAnimationFrame(function () { drawer.classList.add("open"); });
        if (drawerOverlay) { drawerOverlay.classList.add("open"); drawerOverlay.removeAttribute("aria-hidden"); }
        if (mobileBtn) mobileBtn.setAttribute("aria-expanded", "true");
      }
      function closeDrawer() {
        if (!drawer) return;
        drawer.classList.remove("open");
        setTimeout(function () { drawer.hidden = true; }, 300);
        if (drawerOverlay) { drawerOverlay.classList.remove("open"); drawerOverlay.setAttribute("aria-hidden", "true"); }
        if (mobileBtn) mobileBtn.setAttribute("aria-expanded", "false");
      }
      if (mobileBtn) mobileBtn.addEventListener("click", openDrawer);
      if (drawerOverlay) drawerOverlay.addEventListener("click", closeDrawer);
      document.addEventListener("keydown", function (e) {
        if (e.key === "Escape" && drawer && drawer.classList.contains("open")) closeDrawer();
      });
      const drawerApply = document.getElementById("drawer-apply-btn");
      if (drawerApply) drawerApply.addEventListener("click", function () {
        const dc = document.getElementById("drawer-country");
        const dcity = document.getElementById("drawer-city");
        const dcat = document.getElementById("drawer-category");
        const dr = document.getElementById("drawer-region");
        const dg = document.getElementById("drawer-group");
        const dpp = document.getElementById("drawer-per-page");
        if (dc) state.country = dc.value;
        if (dcity) state.city = dcity.value;
        if (dcat) state.category = dcat.value;
        if (dr) state.region = dr.value;
        if (dg) state.group = dg.value;
        if (dpp) state.perPage = parseInt(dpp.value, 10) || 12;
        state.page = 1;
        setQs({ country: state.country, city: state.city, category: state.category, region: state.region,
                group: state.group, per_page: String(state.perPage), page: "" });
        syncFilterUI(); updateActiveFilterCount(); closeDrawer(); load();
      });
      const drawerClear = document.getElementById("drawer-clear-btn");
      if (drawerClear) drawerClear.addEventListener("click", function () {
        state.country = ""; state.city = ""; state.category = ""; state.region = ""; state.group = ""; state.page = 1;
        setQs({ country: "", city: "", category: "", region: "", group: "", page: "" });
        populateCitySelects(""); syncFilterUI(); updateActiveFilterCount(); closeDrawer(); load();
      });

      // ---- Sort control ----
      const sortSel = document.getElementById("sort-select");
      if (sortSel) sortSel.addEventListener("change", function () {
        state.sort = sortSel.value; state.page = 1;
        setQs({ sort: state.sort, page: "" }); load();
      });

      // ---- View toggle (grid / list) ----
      const gridBtn = document.getElementById("view-grid-btn");
      const listBtn = document.getElementById("view-list-btn");
      const gridEl = document.getElementById("directory-grid");
      if (gridBtn && listBtn && gridEl) {
        // Restore saved preference
        try {
          if (localStorage.getItem("rpbbl.view") === "list") {
            gridEl.classList.add("view-list");
            listBtn.classList.add("active"); listBtn.setAttribute("aria-pressed", "true");
            gridBtn.classList.remove("active"); gridBtn.setAttribute("aria-pressed", "false");
          }
        } catch (e) {}
        gridBtn.addEventListener("click", function () {
          gridEl.classList.remove("view-list");
          gridBtn.classList.add("active"); gridBtn.setAttribute("aria-pressed", "true");
          listBtn.classList.remove("active"); listBtn.setAttribute("aria-pressed", "false");
          try { localStorage.setItem("rpbbl.view", "grid"); } catch (e) {}
        });
        listBtn.addEventListener("click", function () {
          gridEl.classList.add("view-list");
          listBtn.classList.add("active"); listBtn.setAttribute("aria-pressed", "true");
          gridBtn.classList.remove("active"); gridBtn.setAttribute("aria-pressed", "false");
          try { localStorage.setItem("rpbbl.view", "list"); } catch (e) {}
        });
      }

      // ---- Legacy inline clear-filters button (kept for compat) ----
      const clearBtn = document.getElementById("clear-filters");
      if (clearBtn) clearBtn.addEventListener("click", function () {
        state.country = ""; state.category = ""; state.region = ""; state.group = ""; state.page = 1;
        setQs({ country: "", category: "", region: "", group: "", page: "" });
        syncFilterUI(); updateActiveFilterCount(); load();
      });

      // ---- One-tap quick filter pills ----
      document.querySelectorAll("#quick-filter-bar [data-qf]").forEach(function (btn) {
        btn.addEventListener("click", function () {
          const qf = btn.getAttribute("data-qf");
          if (qf === "all") {
            state.verifiedOnly = false;
            state.group = "";
          } else if (qf === "rp_verified") {
            state.verifiedOnly = true;
            state.group = "";
          } else {
            state.verifiedOnly = false;
            state.group = qf;
          }
          state.page = 1;
          setQs({ verified: state.verifiedOnly ? "1" : "", group: state.group, page: "" });
          syncFilterUI(); updateActiveFilterCount(); load();
        });
      });

      // ---- Live search (fast 100ms debounce on pre-indexed data) ----
      const qInput = document.getElementById("search-input");
      if (qInput) {
        let t;
        qInput.addEventListener("input", function () {
          clearTimeout(t);
          t = setTimeout(function () {
            state.q = qInput.value.trim(); state.page = 1;
            setQs({ q: state.q, page: "" }); load();
          }, 100);
        });
      }

      load();
    }
    return { init, buildCard };
  })();

  // -------------------------------------------------- Resource detail page
  const ResourceDetail = (function () {
    async function load(slug) {
      const el = document.getElementById("resource-detail");
      if (!el) return;
      el.innerHTML = `<div class="state"><div class="spinner"></div><h3>Loading resource…</h3></div>`;
      try {
        const r = await API.get("/resource/" + encodeURIComponent(slug));
        if (r.error) {
          const isDbNotReady = r.error === 'db_not_ready' || r.error === 'db_not_configured' || r.error === 'db_connection_failed';
          if (isDbNotReady) {
            // Fall back to static data
            const allItems = await StaticData.directory();
            const item = StaticData.findResource(allItems, slug);
            if (item) {
              Analytics.beacon("resource_view", String(item.id), { slug: item.slug });
              document.title = item.organization_name + " | RP Beyond Limits";
              render(item, el);
              // Show static data notice
              const notice = document.createElement("div");
              notice.className = "alert alert-info";
              notice.style.cssText = "font-size:0.85rem;padding:0.5rem 1rem;margin-bottom:var(--sp-3)";
              notice.innerHTML = "<strong>ℹ️ Note:</strong> Showing from bundled static data. Live updates require database setup - visit <a href=\"/diagnostic.php\">diagnostic page</a>.";
              el.insertBefore(notice, el.firstChild);
              return;
            }
            el.innerHTML = `<div class="state"><div class="icon">🔍</div><h3>Resource not found</h3>
              <p>This resource may have been archived or removed.</p>
              <a class="btn btn-primary" href="/discover/">Back to directory</a></div>`;
          } else if (r.error === 'not_found') {
            el.innerHTML = `<div class="state"><div class="icon">🔍</div><h3>Resource not found</h3>
              <p>This resource may have been archived or removed.</p>
              <a class="btn btn-primary" href="/discover/">Back to directory</a></div>`;
          } else {
            el.innerHTML = `<div class="state"><div class="icon">!</div><h3>Couldn't load resource</h3>
              <p>${escapeHtml(r.message || "Please try again.")}</p>
              <button class="btn btn-primary" onclick="location.reload()">Retry</button></div>`;
          }
          return;
        }
        Analytics.beacon("resource_view", String(r.id), { slug: r.slug });
        document.title = r.organization_name + " | RP Beyond Limits";
        render(r, el);
      } catch (err) {
        // Network error - try static fallback
        try {
          const allItems = await StaticData.directory();
          const item = StaticData.findResource(allItems, slug);
          if (item) {
            document.title = item.organization_name + " | RP Beyond Limits";
            render(item, el);
            return;
          }
        } catch (e2) {}
        el.innerHTML = `<div class="state"><div class="icon">!</div><h3>Couldn't load resource</h3>
          <p>Please try again.</p>
          <button class="btn btn-primary" onclick="location.reload()">Retry</button></div>`;
      }
    }
    function render(r, el) {
      const contacts = [];
      if (r.public_phone) {
        const phoneNum = r.public_phone_normalized || r.public_phone;
        contacts.push(`<li><span class="label">Phone</span><div class="contact-pair"><a class="btn btn-primary btn-sm" href="tel:${escapeHtml(phoneNum)}" data-event="phone_click">Call ${escapeHtml(r.public_phone)}</a><button class="copy-btn" type="button" data-copy-value="${escapeHtml(r.public_phone)}" data-copy-label="Copied phone number">Copy number</button></div></li>`);
      }
      if (r.public_email) {
        contacts.push(`<li><span class="label">Email</span><div class="contact-pair"><a class="btn btn-primary btn-sm" href="mailto:${escapeHtml(r.public_email)}" data-event="email_click">Email ${escapeHtml(r.public_email)}</a><button class="copy-btn" type="button" data-copy-value="${escapeHtml(r.public_email)}" data-copy-label="Copied email address">Copy email</button></div></li>`);
      }
      const waUrl = safeUrl(r.public_whatsapp);
      if (waUrl) contacts.push(`<li><span class="label">WhatsApp</span><a href="${escapeHtml(waUrl)}" target="_blank" rel="noopener noreferrer" data-event="whatsapp_click">Open WhatsApp</a></li>`);
      const webUrl = safeUrl(r.website);
      if (webUrl) contacts.push(`<li><span class="label">Website</span><a href="${escapeHtml(webUrl)}" target="_blank" rel="noopener noreferrer nofollow" data-event="website_click">${escapeHtml(webUrl)}</a></li>`);
      const apptUrl = safeUrl(r.appointment_url);
      if (apptUrl) contacts.push(`<li><span class="label">Appointments</span><a href="${escapeHtml(apptUrl)}" target="_blank" rel="noopener noreferrer" data-event="appointment_click">Book or enquire directly with clinic ↗</a></li>`);
      const mapsUrl = StaticData.getDirectionsUrl(r);
      if (mapsUrl) contacts.push(`<li><span class="label">Directions</span><a href="${escapeHtml(mapsUrl)}" target="_blank" rel="noopener" data-event="maps_click">Open in Google Maps ↗</a></li>`);
      if (r.public_address) contacts.push(`<li><span class="label">Address</span>${escapeHtml(r.public_address)}${r.postcode ? " " + escapeHtml(r.postcode) : ""}</li>`);
      if (r.hours) contacts.push(`<li><span class="label">Hours</span>${escapeHtml(r.hours)}</li>`);

      const scope = StaticData.classifyScope(r);
      const expertise = StaticData.classifyExpertise(r);
      const specialists = Array.isArray(r.named_specialists) ? r.named_specialists : [];
      const specialistsHtml = specialists.length
        ? `<section><h2>Verified RP / IRD Specialists</h2><ul style="padding-left:1.25rem">${specialists.map(function (sp) {
            const srcUrl = safeUrl(sp.source);
            return `<li style="margin-bottom:var(--sp-2)"><strong>${escapeHtml(sp.name)}</strong>${sp.clinic ? " - " + escapeHtml(sp.clinic) : ""}${sp.contact ? " (" + escapeHtml(sp.contact) + ")" : ""}${srcUrl ? ` · <a href="${escapeHtml(srcUrl)}" target="_blank" rel="noopener noreferrer">Source</a>` : ""}${sp.last_checked ? " · Checked " + escapeHtml(sp.last_checked) : ""}</li>`;
          }).join("")}</ul></section>`
        : `<section class="alert alert-info"><strong>Named RP / IRD Specialist:</strong> No individually verified RP/IRD specialist is listed on this record yet. Please use the clinic enquiry contact details to ask for an inherited retinal disease (IRD) / RP specialist.</section>`;

      el.innerHTML = `
        <nav aria-label="Breadcrumb" class="mb-4">
          <a href="/discover/">← Back to directory (your search choices are preserved)</a>
        </nav>
        <div class="detail-grid">
          <article class="detail-main">
            <h1>${escapeHtml(r.organization_name)}</h1>
            <p class="meta-row" style="color:var(--text-muted);font-size:1rem;">
              ${[r.parent_organization, r.branch_location].filter(Boolean).map(escapeHtml).join(" · ")}
            </p>
            <div class="meta-row mb-4">
              <span class="scope-badge scope-${scope.kind}">${escapeHtml(scope.label)}</span>
              ${r.source_category ? `<span class="chip">${escapeHtml(r.source_category)}</span>` : ""}
              ${r.provider_group ? `<span class="chip">${escapeHtml(r.provider_group)}</span>` : ""}
              ${r.provider_type ? `<span class="chip">${escapeHtml(r.provider_type)}</span>` : ""}
              <span class="chip">${escapeHtml([r.city, r.country].filter(Boolean).join(", ") || "Global")}</span>
            </div>
            ${expertise ? `<section class="alert alert-warning"><strong>Expertise scope:</strong> ${escapeHtml(expertise.label)}</section>` : ""}
            ${specialistsHtml}
            ${r.services ? `<section><h2>Services</h2><p>${escapeHtml(r.services)}</p></section>` : ""}
            ${r.rp_relevance ? `<section><h2>RP relevance</h2><p>${escapeHtml(r.rp_relevance)}</p></section>` : ""}
            ${r.accessibility ? `<section><h2>Accessibility</h2><p>${escapeHtml(r.accessibility)}</p></section>` : ""}
            ${r.service_area ? `<section><h2>Service area</h2><p>${escapeHtml(r.service_area)}</p></section>` : ""}
            ${r.evidence_notes ? `<section class="alert alert-info"><strong>Evidence &amp; source notes:</strong> ${escapeHtml(r.evidence_notes)}${safeUrl(r.primary_source_url) ? ` · <a href="${escapeHtml(safeUrl(r.primary_source_url))}" target="_blank" rel="noopener noreferrer">Official source ↗</a>` : ""}</section>` : ""}
            <section class="alert alert-warning">
              <strong>Disclaimer:</strong> Listing is informational only and does not imply endorsement, verified RP expertise, or treatment recommendation. Opening an email or phone link does not complete contact - you choose whether to send or call.
            </section>
          </article>
          <aside class="detail-aside">
            <div class="contact-card">
              <h3>Clinic Enquiry &amp; Contact</h3>
              <p class="card-meta" style="margin-top:0">If your device cannot open an email app or dialler, use the Copy button.</p>
              <ul class="contact-list">
                ${contacts.length ? contacts.join("") : '<li><span class="label">No public contact details available</span></li>'}
              </ul>
              ${r.checked_date ? `<p class="card-meta" style="margin-top:var(--sp-3)">Last checked: ${escapeHtml(r.checked_date)}</p>` : ""}
            </div>
          </aside>
        </div>`;
    }
    return { load };
  })();

  // -------------------------------------------------- Featured videos (Learn page)
  const FeaturedVideos = (function () {
    let shortsData = [];

    function renderVideos(data) {
      if (!data) return;
      const items = data.items || [];
      const playlists = data.playlists || [];
      const liveSessions = data.live_sessions || [];

      // Helper: remove a previously injected "explore" sibling div
      function clearExploreBtnAfter(el) {
        const sib = el && el.nextElementSibling;
        if (sib && sib.dataset.exploreBtn) sib.remove();
      }

      // Helper: inject "explore" button div after el (idempotent - uses data attr)
      function injectExploreBtn(el, href) {
        clearExploreBtnAfter(el);
        const div = document.createElement("div");
        div.dataset.exploreBtn = "1";
        div.style.cssText = "text-align:center;margin-top:var(--sp-4)";
        div.innerHTML = `<a href="${escapeHtml(href)}" target="_blank" rel="noopener" class="btn btn-secondary">Explore more on YouTube →</a>`;
        el.insertAdjacentElement("afterend", div);
      }

      // Render Uploads
      const uploadsEl = document.getElementById("featured-videos");
      if (uploadsEl) {
        if (items.length > 0) {
          uploadsEl.innerHTML = items.slice(0, 6).map(v => renderCard(v)).join("");
          const header = document.getElementById("longs-header");
          if (header) header.style.display = "flex";
          injectExploreBtn(uploadsEl, "https://www.youtube.com/@RPBeyondLimits/videos");
        } else {
          uploadsEl.innerHTML = `<div class="state" style="grid-column:1/-1"><h3>No recent uploads found</h3></div>`;
        }
      }

      // Render Playlists
      const plEl = document.getElementById("playlists-container");
      if (plEl) {
        if (playlists.length > 0) {
          plEl.style.display = "grid";
          const INITIAL_COUNT = 6;
          plEl.innerHTML = playlists.map((pl, idx) => {
            const isHidden = idx >= INITIAL_COUNT;
            return renderPlaylistCard(pl, isHidden);
          }).join("");

          const header = document.getElementById("playlists-header");
          if (header) {
            header.style.display = "flex";
            const h2 = header.querySelector("h2");
            if (h2) h2.textContent = `Playlists (${playlists.length})`;
          }

          // Inject controls container
          clearExploreBtnAfter(plEl);
          const controlsDiv = document.createElement("div");
          controlsDiv.dataset.exploreBtn = "1";
          controlsDiv.style.cssText = "display:flex;flex-wrap:wrap;justify-content:center;align-items:center;gap:var(--sp-3);margin-top:var(--sp-4)";

          let btnHtml = "";
          if (playlists.length > INITIAL_COUNT) {
            btnHtml += `<button type="button" class="btn btn-primary" id="toggle-playlists-btn" style="cursor:pointer">Show all ${playlists.length} playlists ↓</button>`;
          }
          btnHtml += `<a href="https://www.youtube.com/@RPBeyondLimits/playlists" target="_blank" rel="noopener" class="btn btn-secondary">Explore channel on YouTube →</a>`;
          controlsDiv.innerHTML = btnHtml;
          plEl.insertAdjacentElement("afterend", controlsDiv);

          const toggleBtn = document.getElementById("toggle-playlists-btn");
          if (toggleBtn) {
            let expanded = false;
            toggleBtn.addEventListener("click", function() {
              expanded = !expanded;
              const extraCards = plEl.querySelectorAll(".playlist-extra-card");
              extraCards.forEach(c => {
                c.style.display = expanded ? "flex" : "none";
              });
              toggleBtn.textContent = expanded 
                ? "Show fewer playlists ↑" 
                : `Show all ${playlists.length} playlists ↓`;
            });
          }
        }
      }

      // Render Live Sessions
      const liveEl = document.getElementById("live-container");
      if (liveEl) {
        if (liveSessions.length > 0) {
          liveEl.style.display = "grid";
          liveEl.innerHTML = liveSessions.slice(0, 3).map(v => renderCard(v)).join("");
          const header = document.getElementById("live-header");
          if (header) header.style.display = "flex";
          injectExploreBtn(liveEl, "https://www.youtube.com/@RPBeyondLimits/streams");
        }
      }

      // Attach click listeners to all .video-play-btn elements
      function bindVideoPlayButtons() {
        document.querySelectorAll(".video-play-btn").forEach(function(btn) {
          if (btn.dataset.listenerAttached) return;
          btn.dataset.listenerAttached = "1";
          btn.addEventListener("click", function(e) {
            if (e.target.closest("a")) return;
            openVideoModal(btn.getAttribute("data-embed"), btn.getAttribute("data-title"), btn.getAttribute("data-yt-url"));
            Analytics.beacon("video_view", btn.getAttribute("data-embed"), { title: btn.getAttribute("data-title") });
          });
          btn.addEventListener("keydown", function(e) {
            if (e.key === "Enter" || e.key === " ") {
              e.preventDefault();
              btn.click();
            }
          });
        });
      }
      bindVideoPlayButtons();

      [uploadsEl, plEl, liveEl].forEach(container => {
        if (!container || container.dataset.delegatedBound) return;
        container.dataset.delegatedBound = "1";
        container.addEventListener("click", function(e) {
          const btn = e.target.closest(".video-play-btn");
          if (!btn || e.target.closest("a")) return;
          openVideoModal(btn.getAttribute("data-embed"), btn.getAttribute("data-title"), btn.getAttribute("data-yt-url"));
          Analytics.beacon("video_view", btn.getAttribute("data-embed"), { title: btn.getAttribute("data-title") });
        });
      });
    }

    function renderCard(v) {
      const thumb = v.thumbnail || `https://i.ytimg.com/vi/${encodeURIComponent(v.youtube_id)}/hqdefault.jpg`;
      const embedUrl = `https://www.youtube-nocookie.com/embed/${encodeURIComponent(v.youtube_id)}`;
      const ytUrl = v.url || `https://www.youtube.com/watch?v=${encodeURIComponent(v.youtube_id)}`;
      const dateStr = v.published_at ? new Date(v.published_at).toLocaleDateString(undefined, { year: 'numeric', month: 'short', day: 'numeric' }) : "";
      return `<div class="card" style="display:flex;flex-direction:column">
        <button type="button" class="video-play-btn" data-embed="${escapeHtml(embedUrl)}" data-title="${escapeHtml(v.title)}" data-yt-url="${escapeHtml(ytUrl)}" style="display:block;position:relative;width:100%;aspect-ratio:16/9;overflow:hidden;border-radius:var(--r-md);background:var(--surface-2);border:none;padding:0;cursor:pointer" aria-label="Play video: ${escapeHtml(v.title)}">
          <img src="${escapeHtml(thumb)}" alt="" loading="lazy" onerror="this.onerror=null;this.src='https://i.ytimg.com/vi/${encodeURIComponent(v.youtube_id)}/hqdefault.jpg'" style="width:100%;height:100%;object-fit:cover;display:block">
          <span style="position:absolute;inset:0;display:flex;align-items:center;justify-content:center;background:rgba(13,20,82,0.45)">
            <svg width="64" height="64" viewBox="0 0 24 24" fill="white" aria-hidden="true" style="filter:drop-shadow(0 2px 4px rgba(0,0,0,0.5))"><path d="M8 5v14l11-7z"/></svg>
          </span>
          ${v.video_type === 'Short' ? `<span style="position:absolute;top:8px;left:8px;background:#e50914;color:#fff;font-size:0.72rem;font-weight:700;padding:2px 6px;border-radius:4px;text-transform:uppercase">Short</span>` : ""}
        </button>
        <h3 style="margin-top:var(--sp-3);font-size:1.1rem;line-height:1.35"><button type="button" class="video-play-btn" data-embed="${escapeHtml(embedUrl)}" data-title="${escapeHtml(v.title)}" data-yt-url="${escapeHtml(ytUrl)}" style="background:none;border:none;padding:0;color:inherit;font:inherit;text-align:left;cursor:pointer;text-decoration:none">${escapeHtml(v.title)}</button></h3>
        ${v.description ? `<p class="card-meta" style="display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden">${escapeHtml(v.description)}</p>` : ""}
        ${dateStr ? `<p class="card-meta" style="font-size:0.85rem">Published ${dateStr}</p>` : ""}
        ${window.VideoLinks ? window.VideoLinks.render(v) : ""}
      </div>`;
    }

    function renderPlaylistCard(pl, isHidden) {
      const ytUrl = `https://www.youtube.com/playlist?list=${encodeURIComponent(pl.playlist_id)}`;
      const thumb = pl.thumbnail || `https://i.ytimg.com/vi/hqdefault.jpg`;
      const countBadge = pl.item_count ? `
        <span style="position:absolute;bottom:8px;right:8px;background:rgba(0,0,0,0.85);color:#fff;font-size:0.75rem;font-weight:600;padding:3px 8px;border-radius:4px;display:inline-flex;align-items:center;gap:4px;backdrop-filter:blur(4px)">
          <svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M4 6h16v2H4zm0 5h16v2H4zm0 5h16v2H4z"/></svg>
          ${pl.item_count} videos
        </span>` : "";

      const extraClass = isHidden ? " playlist-extra-card" : "";
      const displayStyle = isHidden ? "display:none;flex-direction:column" : "display:flex;flex-direction:column";

      return `<a href="${escapeHtml(ytUrl)}" target="_blank" rel="noopener" class="card playlist-card${extraClass}" style="${displayStyle};border-radius:var(--r-md);overflow:hidden;background:var(--surface);text-decoration:none;color:inherit;padding:0" aria-label="Open playlist on YouTube: ${escapeHtml(pl.title)}">
        <div style="display:block;position:relative;width:100%;aspect-ratio:16/9;overflow:hidden;background:var(--surface-2)">
          <img src="${escapeHtml(thumb)}" alt="" loading="lazy" onerror="this.onerror=null;this.src='https://i.ytimg.com/vi/hqdefault.jpg'" style="width:100%;height:100%;object-fit:cover;display:block">
          ${countBadge}
        </div>
        <div style="display:flex;flex-direction:column;flex-grow:1;padding:var(--sp-3)">
          <h3 style="font-size:1.05rem;line-height:1.35;margin:0 0 var(--sp-2);color:inherit">
            ${escapeHtml(pl.title)}
          </h3>
          ${pl.description ? `<p class="card-meta" style="display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;margin:0 0 var(--sp-3);font-size:0.88rem">${escapeHtml(pl.description)}</p>` : ""}
          <div style="margin-top:auto;padding-top:var(--sp-3);border-top:1px solid var(--border-color, rgba(128,128,128,0.15))">
            <span class="btn btn-primary playlist-card-btn" style="width:100%;text-align:center;display:flex;align-items:center;justify-content:center;gap:6px;text-decoration:none;font-weight:600;padding:8px 14px">
              <span>YouTube ↗</span>
            </span>
          </div>
        </div>
      </a>`;
    }

    function openShortsModal(startIndex) {
      if (!shortsData || shortsData.length === 0) return;
      let currentIndex = startIndex;
      
      const modal = document.createElement("div");
      modal.className = "shorts-modal";
      modal.setAttribute("role", "dialog");
      modal.setAttribute("aria-label", "Shorts player");
      
      const closeBtn = document.createElement("button");
      closeBtn.className = "shorts-modal-close";
      closeBtn.innerHTML = "×";
      closeBtn.setAttribute("aria-label", "Close");
      closeBtn.onclick = function() { modal.remove(); document.body.style.overflow = ""; };
      
      const navContainer = document.createElement("div");
      navContainer.className = "shorts-modal-nav";
      
      const upBtn = document.createElement("button");
      upBtn.className = "shorts-nav-btn";
      upBtn.innerHTML = "↑";
      upBtn.setAttribute("aria-label", "Previous short");
      
      const downBtn = document.createElement("button");
      downBtn.className = "shorts-nav-btn";
      downBtn.innerHTML = "↓";
      downBtn.setAttribute("aria-label", "Next short");
      
      navContainer.appendChild(upBtn);
      navContainer.appendChild(downBtn);
      
      const iframeContainer = document.createElement("div");
      iframeContainer.className = "shorts-iframe-container";
      
      const iframe = document.createElement("iframe");
      iframe.setAttribute("allow", "autoplay; encrypted-media");
      iframe.setAttribute("allowfullscreen", "true");
      iframeContainer.appendChild(iframe);
      
      modal.appendChild(closeBtn);
      modal.appendChild(navContainer);
      modal.appendChild(iframeContainer);
      
      document.body.appendChild(modal);
      document.body.style.overflow = "hidden";
      
      function updatePlayer() {
        const video = shortsData[currentIndex];
        iframe.src = `https://www.youtube-nocookie.com/embed/${encodeURIComponent(video.youtube_id)}?autoplay=1&rel=0`;
        upBtn.disabled = currentIndex === 0;
        downBtn.disabled = currentIndex === shortsData.length - 1;
        Analytics.beacon("video_view", iframe.src, { title: video.title });
      }
      
      upBtn.onclick = function() {
        if (currentIndex > 0) { currentIndex--; updatePlayer(); }
      };
      
      downBtn.onclick = function() {
        if (currentIndex < shortsData.length - 1) { currentIndex++; updatePlayer(); }
      };
      
      let touchStartY = 0;
      let touchEndY = 0;
      modal.addEventListener('touchstart', function(e) { touchStartY = e.changedTouches[0].screenY; }, {passive: true});
      modal.addEventListener('touchmove', function(e) { e.preventDefault(); }, {passive: false});
      modal.addEventListener('touchend', function(e) { 
        touchEndY = e.changedTouches[0].screenY; 
        if (touchStartY - touchEndY > 50) { 
           if (currentIndex < shortsData.length - 1) { currentIndex++; updatePlayer(); }
        } else if (touchEndY - touchStartY > 50) { 
           if (currentIndex > 0) { currentIndex--; updatePlayer(); }
        }
      }, {passive: true});
      
      modal.addEventListener('keydown', function(e) {
        if (e.key === "ArrowUp") { upBtn.click(); }
        else if (e.key === "ArrowDown") { downBtn.click(); }
        else if (e.key === "Escape") { closeBtn.click(); }
      });
      
      modal.tabIndex = -1;
      modal.focus();
      updatePlayer();
    }

    function renderPlaylists(playlists) {
      const plContainer = document.getElementById("playlists-container");
      const plHeader = document.getElementById("playlists-header");
      if (!plContainer) return;
      if (!playlists || playlists.length === 0) {
        plContainer.style.display = 'none';
        if (plHeader) plHeader.style.display = 'none';
        return;
      }
      if (plHeader) plHeader.style.display = 'flex';
      plContainer.style.display = 'grid';
      plContainer.innerHTML = playlists.map(function(pl) {
        const thumb = pl.thumbnail || `https://i.ytimg.com/vi/hqdefault.jpg`; // fallback
        const url = `https://www.youtube.com/playlist?list=${encodeURIComponent(pl.playlist_id)}`;
        return `<a class="card" href="${escapeHtml(url)}" target="_blank" rel="noopener" style="text-decoration:none;color:inherit">
          <div style="aspect-ratio:16/9;overflow:hidden;border-radius:var(--r-md);background:var(--surface-2);margin-bottom:var(--sp-3)">
            <img src="${escapeHtml(thumb)}" alt="" loading="lazy" style="width:100%;height:100%;object-fit:cover;display:block">
          </div>
          <h3 style="font-size:1.1rem;line-height:1.35;margin:0 0 var(--sp-2)">${escapeHtml(pl.title)}</h3>
          ${pl.description ? `<p class="card-meta" style="display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;margin:0">${escapeHtml(pl.description)}</p>` : ""}
        </a>`;
      }).join("");
    }

    // Normalise any data shape into { items, playlists, live_sessions }
    function normaliseData(raw) {
      if (!raw) return { items: [], playlists: [], live_sessions: [] };
      // If it's a plain array (static fallback), wrap it
      if (Array.isArray(raw)) return { items: raw, playlists: [], live_sessions: [] };
      return {
        items: raw.items || [],
        playlists: raw.playlists || [],
        live_sessions: raw.live_sessions || [],
      };
    }

    async function load() {
      const longsEl = document.getElementById("featured-videos");
      if (!longsEl) return;
      longsEl.innerHTML = `<div class="state" style="grid-column:1/-1"><div class="spinner"></div><h3>Loading videos…</h3></div>`;
      try {
        const raw = await API.get("/featured_videos");
        const data = normaliseData(raw);
        if (!data.items.length && !data.playlists.length) {
          // API returned nothing useful - try static fallback
          const fallback = await StaticData.videos();
          renderVideos(normaliseData(fallback));
          return;
        }
        renderVideos(data);
      } catch (err) {
        try {
          const fallback = await StaticData.videos();
          renderVideos(normaliseData(fallback));
        } catch (e2) {
          if (longsEl) longsEl.innerHTML = `<div class="state" style="grid-column:1/-1"><div class="icon">!</div><h3>Couldn't load videos</h3>
            <p>Please try again later or visit the channel directly.</p>
            <a class="btn btn-secondary" href="https://www.youtube.com/@RPBeyondLimits" target="_blank" rel="noopener">Open RP Beyond Limits on YouTube →</a></div>`;
        }
      }
    }
    return { load };
  })();

  // -------------------------------------------------- Video modal player
  function openVideoModal(embedUrl, title, ytUrl) {
    if (!embedUrl) return;
    const existing = document.getElementById("video-modal");
    if (existing) existing.remove();
    const modal = document.createElement("div");
    modal.id = "video-modal";
    modal.style.cssText = "position:fixed;inset:0;background:rgba(0,0,0,0.85);z-index:1000;display:flex;align-items:center;justify-content:center;padding:var(--sp-4)";
    modal.setAttribute("role", "dialog");
    modal.setAttribute("aria-modal", "true");
    modal.setAttribute("aria-label", title || "Video player");

    // Ensure proper query separator (? vs &) so playlist URLs don't break
    const sep = embedUrl.includes("?") ? "&" : "?";
    const src = `${embedUrl}${sep}autoplay=1&rel=0`;

    // Derive YouTube link if not provided
    let externalUrl = ytUrl;
    if (!externalUrl) {
      if (embedUrl.includes("videoseries?list=")) {
        const m = embedUrl.match(/list=([^&]+)/);
        if (m) externalUrl = `https://www.youtube.com/playlist?list=${m[1]}`;
      } else {
        const m = embedUrl.match(/embed\/([^?&]+)/);
        if (m) externalUrl = `https://www.youtube.com/watch?v=${m[1]}`;
      }
    }

    modal.innerHTML = `
      <div style="background:#111;color:#fff;border-radius:var(--r-md);overflow:hidden;max-width:92vw;max-height:92vh;width:860px;position:relative;box-shadow:0 12px 36px rgba(0,0,0,0.6);display:flex;flex-direction:column">
        <div style="display:flex;align-items:center;justify-content:space-between;padding:10px 14px;background:#1a1a1a;border-bottom:1px solid rgba(255,255,255,0.1)">
          <h3 style="margin:0;font-size:0.95rem;font-weight:600;color:#fff;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;padding-right:12px">${escapeHtml(title || "Video player")}</h3>
          <div style="display:flex;align-items:center;gap:8px;flex-shrink:0">
            ${externalUrl ? `<a href="${escapeHtml(externalUrl)}" target="_blank" rel="noopener" class="btn btn-sm" style="font-size:0.78rem;padding:4px 10px;background:var(--gold-500, #ffb300);color:#0d1452;border-radius:4px;text-decoration:none;font-weight:700">Open on YouTube ↗</a>` : ""}
            <button type="button" aria-label="Close video" style="background:rgba(255,255,255,0.15);color:#fff;border:0;border-radius:50%;width:30px;height:30px;font-size:1.1rem;cursor:pointer;display:flex;align-items:center;justify-content:center;line-height:1">✕</button>
          </div>
        </div>
        <div style="position:relative;width:100%;aspect-ratio:16/9;background:#000">
          <iframe src="${escapeHtml(src)}" title="${escapeHtml(title || "Video player")}" allow="autoplay; encrypted-media; picture-in-picture" allowfullscreen style="width:100%;height:100%;border:0;display:block"></iframe>
        </div>
      </div>`;
    modal.addEventListener("click", function (e) {
      if (e.target === modal || e.target.closest("button[aria-label='Close video']")) {
        modal.remove();
      }
    });
    document.addEventListener("keydown", function closeOnEsc(e) {
      if (e.key === "Escape") {
        modal.remove();
        document.removeEventListener("keydown", closeOnEsc);
      }
    });
    document.body.appendChild(modal);
    document.body.style.overflow = "hidden";
    // Restore scroll when modal closes
    const observer = new MutationObserver(function () {
      if (!document.body.contains(modal)) {
        document.body.style.overflow = "";
        observer.disconnect();
      }
    });
    observer.observe(document.body, { childList: true });
  }

  // -------------------------------------------------- Filter loader (Discover page)
  const FilterLoader = (function () {
    async function load() {
      const c = document.getElementById("filter-country");
      const cat = document.getElementById("filter-category");
      const countryChips = document.getElementById("country-chips");
      const categoryChips = document.getElementById("category-chips");
      // Also grab sidebar and drawer selects
      const sidebarC = document.getElementById("sidebar-country");
      const sidebarCat = document.getElementById("sidebar-category");
      const drawerC = document.getElementById("drawer-country");
      const drawerCat = document.getElementById("drawer-category");
      if (!c && !cat && !countryChips && !categoryChips && !sidebarC && !sidebarCat) return;
      let data = null;
      try { data = await StaticData.filters(); } catch (e) { return; }
      // Helper: populate a country select, preserving current value
      function fillCountrySelect(el) {
        if (!el || !data.countries) return;
        const current = el.value;
        el.innerHTML = '<option value="">All countries</option>' + data.countries.map(function (r) {
          return `<option value="${escapeHtml(r.name)}">${escapeHtml(r.name)} (${r.n})</option>`;
        }).join("");
        if (current) el.value = current;
      }
      // Helper: populate a category select, preserving current value
      function fillCategorySelect(el) {
        if (!el || !data.categories) return;
        const current = el.value;
        el.innerHTML = '<option value="">All categories</option>' + data.categories.map(function (r) {
          return `<option value="${escapeHtml(r.name)}">${escapeHtml(r.name)} (${r.n})</option>`;
        }).join("");
        if (current) el.value = current;
      }
      // Populate all country + category dropdowns (inline, sidebar, drawer)
      fillCountrySelect(c);
      fillCountrySelect(sidebarC);
      fillCountrySelect(drawerC);
      fillCategorySelect(cat);
      fillCategorySelect(sidebarCat);
      fillCategorySelect(drawerCat);
      // Populate country chips (top 30 by count)
      if (countryChips && data.countries) {
        const top = data.countries.slice().sort(function (a, b) { return b.n - a.n; }).slice(0, 30);
        countryChips.innerHTML = top.map(function (r) {
          return `<a href="/discover/?country=${encodeURIComponent(r.name)}" class="browse-chip browse-chip-country">${escapeHtml(r.name)} <span class="chip-count">${r.n}</span></a>`;
        }).join("");
      }
      // Populate category chips (top 20 by count)
      if (categoryChips && data.categories) {
        const top = data.categories.slice().sort(function (a, b) { return b.n - a.n; }).slice(0, 20);
        categoryChips.innerHTML = top.map(function (r) {
          return `<a href="/discover/?category=${encodeURIComponent(r.name)}" class="browse-chip browse-chip-cat">${escapeHtml(r.name)} <span class="chip-count">${r.n}</span></a>`;
        }).join("");
      }
    }
    return { load };
  })();

  // -------------------------------------------------- Clinical trials list
  const Trials = (function () {
    let state = { q: "", status: "", page: 1 };
    function init() {
      state.q = qs("q", "");
      state.status = qs("status", "");
      state.page = parseInt(qs("page", "1"), 10) || 1;
      const form = document.getElementById("trials-form");
      if (form) form.addEventListener("submit", function (e) {
        e.preventDefault();
        state.q = form.q.value.trim();
        state.status = form.status ? form.status.value : "";
        state.page = 1;
        setQs({ q: state.q, status: state.status, page: "" });
        load();
      });
      // Live search
      const qInput = document.getElementById("trial-search");
      if (qInput) {
        let t;
        qInput.addEventListener("input", function () {
          clearTimeout(t);
          t = setTimeout(function () {
            state.q = qInput.value.trim();
            state.page = 1;
            setQs({ q: state.q, page: "" });
            load();
          }, 350);
        });
      }
      load();
    }
    async function load() {
      const el = document.getElementById("trials-list");
      if (!el) return;
      el.innerHTML = `<div class="state"><div class="spinner"></div><h3>Loading trials…</h3></div>`;
      try {
        const data = await API.get("/trials", {
          q: state.q, status: state.status, page: state.page
        });
        // Any error from the API → fall back to bundled static data
        if (data.error || !data.items) {
          const allItems = await StaticData.trials();
          const result = StaticData.searchTrials(allItems, {
            q: state.q, status: state.status, page: state.page
          });
          renderTrials(result, el);
          showStaticNotice(el);
          return;
        }
        renderTrials(data, el);
      } catch (err) {
        // Network error or non-JSON 500 - fall back to static
        try {
          const allItems = await StaticData.trials();
          const result = StaticData.searchTrials(allItems, {
            q: state.q, status: state.status, page: state.page
          });
          renderTrials(result, el);
          showStaticNotice(el);
        } catch (e2) {
          el.innerHTML = `<div class="state"><div class="icon">!</div><h3>Couldn't load trials</h3>
            <p>Please check your connection and try again.</p>
            <button class="btn btn-primary" onclick="location.reload()">Retry</button></div>`;
        }
      }
    }
    function renderTrials(data, el) {
      if (!data.items || data.items.length === 0) {
        el.innerHTML = `<div class="state"><div class="icon">🔍</div><h3>No trials found</h3>
          <p>Try a different search or status filter.</p></div>`;
      } else {
        el.innerHTML = data.items.map(function (t) {
          const statusBadge = `<span class="badge ${t.overall_status === "RECRUITING" ? "badge-success" : "badge-neutral"} trial-status">${escapeHtml(t.overall_status)}</span>`;
          const detailHref = `/discover/trials/detail/?nct=${encodeURIComponent(t.nct_id)}`;
          let condHtml = "";
          if (t.conditions) {
            if (t.conditions.length > 160) {
              condHtml = `<details style="margin:var(--sp-2) 0"><summary style="cursor:pointer;font-size:0.9rem;color:var(--text-muted)"><strong>Conditions:</strong> ${escapeHtml(t.conditions.slice(0, 160))}… <span style="color:var(--link);text-decoration:underline">Show all</span></summary><p style="margin:var(--sp-2) 0 0;font-size:0.9rem;color:var(--text-muted)">${escapeHtml(t.conditions)}</p></details>`;
            } else {
              condHtml = `<p class="card-meta" style="margin:var(--sp-1) 0"><strong>Conditions:</strong> ${escapeHtml(t.conditions)}</p>`;
            }
          }
          return `<article class="trial-card">
            <h3><a href="${detailHref}">${escapeHtml(t.study_title)}</a>${statusBadge}</h3>
            <p class="meta-row" style="color:var(--text-muted);font-size:0.92rem;">
              ${t.phase ? `<span class="chip">${escapeHtml(t.phase)}</span>` : ""}
              ${t.lead_sponsor ? `<span class="chip">Sponsor: ${escapeHtml(t.lead_sponsor)}</span>` : ""}
              <span class="chip">NCT: ${escapeHtml(t.nct_id)}</span>
            </p>
            ${condHtml}
            ${t.interventions ? `<p style="margin:var(--sp-2) 0">${escapeHtml(t.interventions)}</p>` : ""}
          </article>`;
        }).join("");
      }
      const countEl = document.getElementById("trials-count");
      if (countEl) countEl.textContent = `${data.total || 0} trials found`;
    }
    function showStaticNotice(el) {
      let n = document.getElementById("static-trials-notice");
      if (!n) {
        n = document.createElement("div");
        n.id = "static-trials-notice";
        n.className = "alert alert-info";
        n.style.cssText = "font-size:0.85rem;padding:0.5rem 1rem;margin-bottom:var(--sp-3)";
        if (el.parentNode) el.parentNode.insertBefore(n, el);
      }
      n.innerHTML = "<strong>ℹ️ Using cached data.</strong> Showing the latest verified trial snapshot. Search and status filters work fully."; 
    }
    return { init };
  })();

  // -------------------------------------------------- Service worker
  const SW = (function () {
    function init() {
      if (!("serviceWorker" in navigator)) return;
      window.addEventListener("load", function () {
        navigator.serviceWorker.register("/sw.js").catch(function () {
          // silent fail - non-blocking
        });
      });
    }
    return { init };
  })();

  // -------------------------------------------------- Home Screen App Shortcut / Bookmark
  const AppShortcut = (function () {
    let deferredPrompt = null;
    const APP_URL = window.location.origin + "/";

    window.addEventListener("beforeinstallprompt", function (e) {
      e.preventDefault();
      deferredPrompt = e;
      updateButtons();
    });

    window.addEventListener("appinstalled", function () {
      deferredPrompt = null;
      updateButtons(true);
      UIFeedback.toast("RP Beyond Limits added to your Home Screen!", "success");
    });

    function isStandalone() {
      return (window.matchMedia && window.matchMedia("(display-mode: standalone)").matches)
        || window.navigator.standalone === true;
    }

    function detectPlatform() {
      const ua = navigator.userAgent || "";
      const isIOS = /iPad|iPhone|iPod/.test(ua) || (navigator.platform === "MacIntel" && navigator.maxTouchPoints > 1);
      const isAndroid = /Android/i.test(ua);
      return { isIOS, isAndroid };
    }

    function updateButtons(installed) {
      const done = installed || isStandalone();
      document.querySelectorAll("[data-install-app]").forEach(function (el) {
        if (done) {
          el.setAttribute("data-installed", "true");
        } else if (deferredPrompt) {
          el.setAttribute("data-native-install", "true");
        }
      });
    }

    function closeModal() {
      const backdrop = document.getElementById("rpbl-install-modal");
      if (backdrop) backdrop.remove();
    }

    function openGuideModal() {
      closeModal();
      const { isIOS, isAndroid } = detectPlatform();
      let stepsHtml = "";
      let platformTitle = "Save RP Beyond Limits to Your Home Screen";

      if (isIOS) {
        platformTitle = "Add to iPhone / iPad Home Screen";
        stepsHtml = `
          <ol class="install-steps">
            <li>Tap the <strong>Share</strong> icon (square with an up arrow <strong>⬆</strong>) at the bottom of Safari.</li>
            <li>Scroll down and tap <strong>Add to Home Screen</strong>.</li>
            <li>Tap <strong>Add</strong> in the top-right corner. The <strong>RP Beyond Limits</strong> icon will stay on your Home Screen among your other apps.</li>
          </ol>`;
      } else if (isAndroid) {
        platformTitle = "Add to Android Home Screen";
        stepsHtml = `
          <ol class="install-steps">
            <li>Tap your browser menu (<strong>⋮</strong> in the top-right corner of Chrome, Edge, or Samsung Internet).</li>
            <li>Tap <strong>Add to Home screen</strong> or <strong>Install app</strong>.</li>
            <li>Tap <strong>Install / Add</strong>. The <strong>RP Beyond Limits</strong> icon will stay on your Home Screen among your other apps.</li>
          </ol>`;
      } else {
        platformTitle = "Save RP Beyond Limits as an App Shortcut";
        stepsHtml = `
          <ol class="install-steps">
            <li>In Chrome or Edge, click the <strong>Install app</strong> icon on the right side of the address bar, or open the browser menu and choose <strong>Save and share → Install page as app</strong>.</li>
            <li>Or download the 1-click website bookmark shortcut below to keep on your device or desktop.</li>
          </ol>`;
      }

      const modal = document.createElement("div");
      modal.id = "rpbl-install-modal";
      modal.className = "install-modal-backdrop";
      modal.setAttribute("role", "dialog");
      modal.setAttribute("aria-modal", "true");
      modal.setAttribute("aria-labelledby", "install-modal-title");
      modal.innerHTML = `
        <div class="install-modal-card">
          <div class="install-modal-header">
            <img src="/assets/img/icon-192.png" alt="" width="48" height="48" class="install-modal-icon">
            <div>
              <h2 id="install-modal-title">${escapeHtml(platformTitle)}</h2>
              <p class="card-meta" style="margin:2px 0 0">Opens like a mobile app, with no app store required</p>
            </div>
            <button type="button" class="icon-btn install-modal-close" aria-label="Close dialog">&times;</button>
          </div>
          ${stepsHtml}
          <div class="install-modal-actions">
            <a class="btn btn-primary btn-block" href="/assets/RP-Beyond-Limits-App.html" download="RP-Beyond-Limits-App.html" data-event="bookmark_download">Download Website Bookmark Shortcut</a>
            <button type="button" class="btn btn-secondary btn-block" data-copy-value="${escapeHtml(APP_URL)}" data-copy-label="Copied website link">Copy Website Link</button>
          </div>
          <p class="card-meta" style="margin:12px 0 0;font-size:0.84rem">Tip: Adding to Home Screen via your browser places the RP Beyond Limits icon right alongside your other mobile apps and opens full-screen.</p>
        </div>`;

      modal.addEventListener("click", function (e) {
        if (e.target === modal || e.target.closest(".install-modal-close")) {
          closeModal();
        }
      });
      document.addEventListener("keydown", function onEsc(e) {
        if (e.key === "Escape") {
          closeModal();
          document.removeEventListener("keydown", onEsc);
        }
      });
      document.body.appendChild(modal);
      const closeBtn = modal.querySelector(".install-modal-close");
      if (closeBtn) closeBtn.focus();
    }

    async function trigger(e) {
      if (e) e.preventDefault();
      if (isStandalone()) {
        UIFeedback.toast("RP Beyond Limits is already saved and open from your Home Screen.", "success");
        return;
      }
      if (deferredPrompt) {
        try {
          deferredPrompt.prompt();
          const choice = await deferredPrompt.userChoice;
          deferredPrompt = null;
          if (choice && choice.outcome === "accepted") {
            UIFeedback.toast("Adding RP Beyond Limits to your Home Screen…", "success");
            return;
          }
        } catch (err) {}
      }
      openGuideModal();
    }

    function init() {
      updateButtons();
      document.addEventListener("click", function (e) {
        const btn = e.target.closest("[data-install-app]");
        if (!btn) return;
        trigger(e);
      });
    }

    return { init, trigger, openGuideModal };
  })();

  // Device speech and touch reader are shared across every public page.
  const TTS = {
    init: function () { if (global.RPReadAloud) global.RPReadAloud.init(); },
    startReading: function () { if (global.RPReadAloud) global.RPReadAloud.startReading(); },
    togglePlayPause: function () { if (global.RPReadAloud) global.RPReadAloud.togglePlayPause(); },
    stopSpeech: function () { if (global.RPReadAloud) global.RPReadAloud.stopSpeech(); }
  };

  // -------------------------------------------------- Init on DOM ready
  function init() {
    A11Y.init();
    TTS.init();
    UIFeedback.initGlobalContactHandlers();
    Menu.init();
    Analytics.init();
    SW.init();
    AppShortcut.init();
    // page-specific
    if (document.getElementById("search-form")) {
      Directory.init();
      FilterLoader.load(); // populate country/category dropdowns
    }
    if (document.getElementById("resource-detail")) {
      // Try ?slug= first (set by .htaccess), else fall back to URL path segment
      let slug = new URLSearchParams(window.location.search).get("slug");
      if (!slug) {
        // Path is /discover/resource/SLUG - take last segment
        const parts = window.location.pathname.split("/").filter(Boolean);
        if (parts.length >= 3 && parts[0] === "discover" && parts[1] === "resource") {
          slug = parts[2];
        }
      }
      if (slug) ResourceDetail.load(slug);
    }
    if (document.getElementById("trials-list")) Trials.init();
    if (document.getElementById("trial-detail")) {
      // Trial detail - uses ?nct= or last URL segment
      let nct = new URLSearchParams(window.location.search).get("nct");
      if (!nct) {
        const parts = window.location.pathname.split("/").filter(Boolean);
        const last = parts[parts.length - 1] || "";
        if (/^NCT[a-zA-Z0-9]+$/i.test(last)) {
          nct = last.toUpperCase();
        }
      }
      if (nct) loadTrialDetail(nct);
    }
    if (document.getElementById("featured-videos")) FeaturedVideos.load();
    // Only show the DB-not-ready banner on /admin/* - public site now uses static fallback
    if (window.location.pathname.startsWith("/admin/")) checkDbStatus();
  }

  // -------------------------------------------------- DB status pre-flight check
  // Only shown on /admin/* - public site now uses static JSON fallback
  // so it works even without DB setup. The CMS itself still requires DB.
  function checkDbStatus() {
    try {
      if (sessionStorage.getItem("rpbbl.dbstatus") === "checked") return;
    } catch (e) {}
    fetch("/api/directory?per_page=1", { headers: { "Accept": "application/json" } })
      .then(function (r) { return r.json(); })
      .then(function (data) {
        try { sessionStorage.setItem("rpbbl.dbstatus", "checked"); } catch (e) {}
        if (data && (data.error === "db_not_ready" || data.error === "db_not_configured" || data.error === "db_connection_failed")) {
          showDbStatusBanner(data.message || "The CMS database is not yet configured.");
        }
      })
      .catch(function () {});
  }
  function showDbStatusBanner(message) {
    if (window.location.pathname === "/diagnostic.php") return;
    const banner = document.createElement("div");
    banner.className = "announcement";
    banner.setAttribute("role", "alert");
    banner.style.cssText = "background:#c9a227;color:#1a237e;padding:0.75rem 1rem;text-align:center;font-weight:600;font-size:0.95rem;border-bottom:1px solid rgba(0,0,0,0.15)";
    banner.innerHTML = '<span>⚠️ ' + escapeHtml(message) + '</span> '
      + '<a href="/diagnostic.php" style="color:#0d1452;text-decoration:underline;font-weight:700;margin-left:0.5rem">Run diagnostic →</a>';
    document.body.insertBefore(banner, document.body.firstChild);
  }

  // -------------------------------------------------- Trial detail loader
  async function loadTrialDetail(nct) {
    const el = document.getElementById("trial-detail");
    if (!el) return;
    el.innerHTML = `<div class="state"><div class="spinner"></div><h3>Loading trial…</h3></div>`;
    try {
      const data = await API.get("/trials/" + encodeURIComponent(nct));
      // Any error → fall back to bundled static data
      if (data.error || !data.trial) {
        const allTrials = await StaticData.trials();
        const t = StaticData.findTrial(allTrials, nct);
        if (t) {
          const sites = await StaticData.trialSitesByNct(nct);
          renderTrialDetail(t, sites, el);
          const notice = document.createElement("div");
          notice.className = "alert alert-info";
          notice.style.cssText = "font-size:0.85rem;padding:0.5rem 1rem;margin-bottom:var(--sp-3)";
          notice.innerHTML = "<strong>ℹ️ Using cached data.</strong> Showing the latest verified trial snapshot.";
          el.insertBefore(notice, el.firstChild);
          return;
        }
        el.innerHTML = `<div class="state"><div class="icon">🔍</div><h3>Trial not found</h3>
          <p>This trial may not be in our public listing.</p>
          <a class="btn btn-primary" href="/discover/trials/">Back to trials</a></div>`;
        return;
      }
      const t = data.trial;
      const sites = data.sites || [];
      renderTrialDetail(t, sites, el);
    } catch (err) {
      // Network fallback
      try {
        const allTrials = await StaticData.trials();
        const t = StaticData.findTrial(allTrials, nct);
        if (t) {
          const sites = await StaticData.trialSitesByNct(nct);
          renderTrialDetail(t, sites, el);
          return;
        }
      } catch (e2) {}
      el.innerHTML = `<div class="state"><div class="icon">!</div><h3>Couldn't load trial</h3>
        <p>Please try again.</p>
        <button class="btn btn-primary" onclick="location.reload()">Retry</button></div>`;
    }
  }

  function renderTrialDetail(t, sites, el) {
    Analytics.beacon("trial_view", String(t.nct_id));
    document.title = (t.study_title || t.nct_id) + " | RP Beyond Limits";
    const siteRows = (sites || []).map(function (s) {
      const bits = [s.city, s.country].filter(Boolean).map(escapeHtml).join(", ");
      const contactBits = [];
      if (s.contact_name) contactBits.push(escapeHtml(s.contact_name));
      if (s.contact_email) contactBits.push(`<span class="contact-pair"><a href="mailto:${escapeHtml(s.contact_email)}">${escapeHtml(s.contact_email)}</a><button class="copy-btn" type="button" data-copy-value="${escapeHtml(s.contact_email)}" data-copy-label="Copied email">Copy</button></span>`);
      if (s.contact_phone) contactBits.push(`<span class="contact-pair"><a href="tel:${escapeHtml(s.contact_phone)}">${escapeHtml(s.contact_phone)}</a><button class="copy-btn" type="button" data-copy-value="${escapeHtml(s.contact_phone)}" data-copy-label="Copied phone">Copy</button></span>`);
      return `<tr><td>${escapeHtml(s.facility || "")}</td><td>${bits}</td><td>${escapeHtml(s.site_status || "")}</td><td>${contactBits.join("<br>") || "See registry"}</td></tr>`;
    });
    const centralContacts = [];
    if (t.central_contact) centralContacts.push(`<p style="margin:0 0 var(--sp-2)"><strong>Central contact:</strong> ${escapeHtml(t.central_contact)}</p>`);
    if (t.public_email) centralContacts.push(`<div class="contact-pair mb-2"><a class="btn btn-primary btn-sm" href="mailto:${escapeHtml(t.public_email)}">Email ${escapeHtml(t.public_email)}</a><button class="copy-btn" type="button" data-copy-value="${escapeHtml(t.public_email)}" data-copy-label="Copied trial email">Copy email</button></div>`);
    if (t.public_phone) centralContacts.push(`<div class="contact-pair mb-2"><a class="btn btn-primary btn-sm" href="tel:${escapeHtml(t.public_phone)}">Call ${escapeHtml(t.public_phone)}</a><button class="copy-btn" type="button" data-copy-value="${escapeHtml(t.public_phone)}" data-copy-label="Copied trial phone">Copy number</button></div>`);

    el.innerHTML = `
      <nav aria-label="Breadcrumb" class="mb-4"><a href="/discover/trials/">← Back to Treatments &amp; Clinical Trials</a></nav>
      <h1>${escapeHtml(t.study_title || t.nct_id)}</h1>
      <div class="meta-row mb-4">
        <span class="badge badge-${t.overall_status === 'RECRUITING' ? 'success' : 'neutral'}">${escapeHtml(t.overall_status || "Status not specified")}</span>
        ${t.phase ? `<span class="chip">${escapeHtml(t.phase)}</span>` : '<span class="chip">Phase: Not disclosed</span>'}
        ${t.study_type ? `<span class="chip">${escapeHtml(t.study_type)}</span>` : ""}
        ${t.lead_sponsor ? `<span class="chip">Sponsor: ${escapeHtml(t.lead_sponsor)}</span>` : ""}
        <span class="chip">NCT: ${escapeHtml(t.nct_id)}</span>
      </div>
      ${t.conditions ? `<section class="mb-4"><h2>Relevant gene / condition</h2><p>${escapeHtml(t.conditions)}</p></section>` : ""}
      ${t.interventions ? `<section class="mb-4"><h2>Interventions</h2><p>${escapeHtml(t.interventions)}</p></section>` : ""}
      <section class="mb-4"><h2>Funding &amp; results status</h2><p><strong>Sponsor / Lead organisation:</strong> ${escapeHtml(t.lead_sponsor || "Not disclosed in snapshot")}. <strong>Funding / published results &amp; limitations:</strong> Check the official registry link below for current funding disclosures, interim/final results, and study limitations (unknowns are not assumed).</p></section>
      ${centralContacts.length ? `<section class="mb-4"><h2>Study contact</h2>${centralContacts.join("")}</section>` : ""}
      ${t.eligibility_text ? `<section class="mb-4"><h2>Eligibility criteria (registry text)</h2><pre style="white-space:pre-wrap;background:var(--surface-2);padding:var(--sp-3);border-radius:var(--r-md);font-family:inherit">${escapeHtml(t.eligibility_text)}</pre></section>` : ""}
      ${siteRows.length ? `<section class="mb-4"><h2>Trial locations (${siteRows.length})</h2><div class="table-wrap"><table class="data-table"><thead><tr><th>Facility</th><th>Location</th><th>Status</th><th>Contact</th></tr></thead><tbody>${siteRows.join("")}</tbody></table></div></section>` : ""}
      <section class="alert alert-warning">
        <strong>Important:</strong> This listing is informational only. Trial participation is distinct from approved treatment, does not guarantee benefit, and eligibility is confirmed only by the study team and your clinician.
      </section>
      ${safeUrl(t.registry_url) ? `<p><a class="btn btn-primary" href="${escapeHtml(safeUrl(t.registry_url))}" target="_blank" rel="noopener noreferrer nofollow" data-event="registry_click">Open official ClinicalTrials.gov record →</a></p>` : ""}
      <p class="card-meta">Last verification in snapshot: ${escapeHtml(t.checked_date || t.registry_update || "Date not specified")}</p>
    `;
  }
  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", init);
  } else { init(); }

  // expose for debugging & page scripts
  global.RPBL = { Directory, StaticData, A11Y, TTS, API, Analytics, AppShortcut, safeUrl, announce: UIFeedback.announce, copyText: UIFeedback.copyText };

})(window);
