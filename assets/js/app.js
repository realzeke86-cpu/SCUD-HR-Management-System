// assets/js/app.js — shared utilities

function normalizeBasePath(path) {
    const value = String(path || '').trim();
    if (!value || value === '/') return '';
    return `/${value.replace(/^\/+|\/+$/g, '')}`;
}

function detectBasePath() {
    const metaBase = document.querySelector('meta[name="app-base"]')?.content;
    if (metaBase !== undefined) {
        return normalizeBasePath(metaBase);
    }

    const parts = window.location.pathname.split('/').filter(Boolean);
    if (parts.length === 0) return '';

    if (parts.length >= 2 && ['pages', 'api'].includes(parts[parts.length - 2])) {
        return normalizeBasePath(parts.slice(0, -2).join('/'));
    }

    return normalizeBasePath(parts.slice(0, -1).join('/'));
}

const BASE = detectBasePath();
const TAB_CTX_KEY = 'scud_tab_ctx';
const TAB_CTX_PARAM = 'ctx';

console.log('[App] app.js loaded. BASE =', BASE);

function appUrl(path = '') {
    const normalizedPath = path
        ? (path.startsWith('/') ? path : `/${path}`)
        : '';
    return `${BASE}${normalizedPath}`;
}

function createTabContextToken() {
    if (window.crypto && typeof window.crypto.randomUUID === 'function') {
        return window.crypto.randomUUID();
    }
    return `ctx_${Math.random().toString(36).slice(2)}${Date.now().toString(36)}`;
}

function getTabContextToken() {
    let token = '';
    try {
        token = sessionStorage.getItem(TAB_CTX_KEY) || '';
    } catch (e) {}
    if (!token) {
        const fromUrl = new URLSearchParams(window.location.search).get(TAB_CTX_PARAM) || '';
        token = fromUrl || createTabContextToken();
        try { sessionStorage.setItem(TAB_CTX_KEY, token); } catch (e) {}
    }
    return token;
}

function withTabContext(pathOrUrl) {
    const url = new URL(pathOrUrl, location.origin);
    url.searchParams.set(TAB_CTX_PARAM, getTabContextToken());
    return url.pathname + url.search + url.hash;
}

function ensureCurrentUrlHasContext() {
    const url = new URL(window.location.href);
    const token = getTabContextToken();
    if (url.searchParams.get(TAB_CTX_PARAM) === token) return;
    url.searchParams.set(TAB_CTX_PARAM, token);
    window.history.replaceState({}, '', url);
}

function isInternalAppLink(href) {
    if (!href || href.startsWith('#') || href.startsWith('javascript:') || href.startsWith('mailto:') || href.startsWith('tel:')) {
        return false;
    }
    const url = new URL(href, location.origin);
    if (url.origin !== location.origin) return false;
    if (BASE === '') return true;
    return url.pathname === BASE || url.pathname.startsWith(`${BASE}/`);
}

function applyContextToLinksAndForms(root = document) {
    root.querySelectorAll('a[href]').forEach(anchor => {
        const href = anchor.getAttribute('href') || '';
        if (!isInternalAppLink(href)) return;
        anchor.setAttribute('href', withTabContext(href));
    });

    root.querySelectorAll('form').forEach(form => {
        const method = (form.getAttribute('method') || 'GET').toUpperCase();
        let input = form.querySelector('input[name="ctx"]');
        if (!input) {
            input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'ctx';
            form.appendChild(input);
        }
        input.value = getTabContextToken();

        if (method === 'GET') {
            const action = form.getAttribute('action') || window.location.pathname + window.location.search;
            form.setAttribute('action', withTabContext(action));
        }
    });
}

/* ── API Helpers ─────────────────────────────────────────────────────────────
 * api()     → GET requests only. Does NOT send a CSRF token.
 *             NEVER use this for state-changing operations (POST/DELETE/etc).
 *             For any write operation always use apiPost() instead.
 * apiPost() → POST requests. Automatically attaches the X-CSRF-Token header.
 * ─────────────────────────────────────────────────────────────────────────── */

// SEC-08 FIX: Clearly marked as GET-only; runtime guard throws if misused.
async function api(endpoint, params = {}) {
    // Safety: prevent accidental state-changing calls through this helper.
    if (params._method && params._method !== 'GET') {
        console.error('SEC: Use apiPost() for non-GET requests:', endpoint);
        throw new Error('Use apiPost() for non-GET requests.');
    }
    const url = new URL(appUrl(endpoint), location.origin);
    Object.entries(params).forEach(([k, v]) => {
        if (v === null || v === undefined) return;
        url.searchParams.set(k, v);
    });
    url.searchParams.set(TAB_CTX_PARAM, getTabContextToken());
    // JS-05 FIX: Abort after 30 s so a hung PHP response never blocks the UI forever.
    const controller = new AbortController();
    const timeoutId  = setTimeout(() => controller.abort(), 30000);
    let res;
    try {
        res = await fetch(url, {
            signal: controller.signal,
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'X-Tab-Token': getTabContextToken()
            }
        });
    } catch (err) {
        clearTimeout(timeoutId);
        if (err.name === 'AbortError') {
            showToast('Request timed out — server took too long to respond', 'error');
        } else {
            showToast('Network error — ' + err.message, 'error');
        }
        return null;
    }
    clearTimeout(timeoutId);
    if (res.status === 401) { location.href = withTabContext(appUrl('/login.php')); return null; }
    const text = await res.text();
    if (!text.trim()) {
        console.error('Empty response from', endpoint, '— HTTP', res.status);
        showToast('Server error (empty response) — check PHP error log', 'error');
        return null;
    }
    try {
        const parsed = JSON.parse(text);
        console.log(`[API GET] ${endpoint} HTTP ${res.status}`, parsed);
        if (!res.ok) {
            console.error(`[API GET] ${endpoint} failed`, res.status, parsed);
        }
        if (parsed?.migration_sql) {
            showToast(parsed.message || 'Database migration required', 'error');
            showMigrationModal(parsed.message, parsed.migration_sql);
        }
        return parsed;
    } catch (e) {
        console.error('API parse error at', endpoint, '\nRaw response:', text);
        showToast('Server error — check console for details', 'error');
        return null;
    }
}

async function apiPost(endpoint, body = {}, extraHeaders = {}) {
    // Fix #2: Automatically attach the CSRF token to every POST so all
    // callers get protection without needing to pass it manually.
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
    const url = new URL(appUrl(endpoint), location.origin);
    url.searchParams.set(TAB_CTX_PARAM, getTabContextToken());
    // JS-05 FIX: Abort after 30 s so a hung PHP response never blocks the UI forever.
    const controller = new AbortController();
    const timeoutId  = setTimeout(() => controller.abort(), 30000);
    let res;
    try {
        res = await fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-Token': csrfToken,
                'X-Tab-Token': getTabContextToken(),
                ...extraHeaders
            },
            body: JSON.stringify(body),
            signal: controller.signal
        });
    } catch (err) {
        clearTimeout(timeoutId);
        if (err.name === 'AbortError') {
            showToast('Request timed out — server took too long to respond', 'error');
        } else {
            showToast('Network error — ' + err.message, 'error');
        }
        return null;
    }
    clearTimeout(timeoutId);
    if (res.status === 401) { location.href = withTabContext(appUrl('/login.php')); return null; }
    const text = await res.text();
    if (!text.trim()) {
        console.error('Empty response from', endpoint, '— HTTP', res.status);
        showToast('Server error (empty response) — check PHP error log', 'error');
        return null;
    }
    try {
        const data = JSON.parse(text);
        console.log(`[API POST] ${endpoint} HTTP ${res.status}`, data);
        if (!res.ok) {
            console.error(`[API POST] ${endpoint} failed`, res.status, data);
        }
        if (data?.migration_sql) {
            showToast(data.message || 'Database migration required', 'error');
            showMigrationModal(data.message, data.migration_sql);
        }
        // Surface fatal error messages from the shutdown handler
        if (!data.success && data.message?.startsWith('PHP Fatal')) {
            console.error('PHP Fatal at', endpoint, ':', data.message);
            showToast(data.message, 'error');
        }
        return data;
    } catch (e) {
        console.error('API parse error at', endpoint, '\nRaw response:', text);
        showToast('Server error — check console for details', 'error');
        return null;
    }
}

/* ── Toast Notifications ─────────────────────────────────── */
function showToast(msg, type = 'success', duration = 3500) {
    let container = document.getElementById('toast-container');
    if (!container) {
        container = document.createElement('div');
        container.id = 'toast-container';
        document.body.appendChild(container);
    }
    const t = document.createElement('div');
    t.className = `toast-msg ${type}`;
    const icons = { success: 'bi-check-circle-fill', error: 'bi-x-circle-fill', info: 'bi-info-circle-fill' };
    t.innerHTML = `<i class="bi ${icons[type] || icons.info} me-2"></i>${msg}`;
    container.appendChild(t);
    setTimeout(() => t.remove(), duration);
}

function showMigrationModal(message, sql) {
    if (!message && !sql) return;
    if (!document.getElementById('_migrationModal')) {
        const wrap = document.createElement('div');
        wrap.innerHTML = `
<div class="modal fade" id="_migrationModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="bi bi-database-exclamation me-2"></i>Database Migration Needed</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="alert alert-warning py-2 px-3 mb-3" id="_migrationModalMsg"></div>
        <label class="form-label">SQL to run</label>
        <pre class="mb-0" id="_migrationModalSql" style="white-space:pre-wrap;background:rgba(0,0,0,0.15);padding:12px;border-radius:8px;"></pre>
      </div>
      <div class="modal-footer">
        <button class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>`;
        document.body.appendChild(wrap.firstElementChild);
    }

    const msgEl = document.getElementById('_migrationModalMsg');
    const sqlEl = document.getElementById('_migrationModalSql');
    if (msgEl) msgEl.textContent = message || 'Database schema update is required.';
    if (sqlEl) sqlEl.textContent = sql || '';
    bootstrap.Modal.getOrCreateInstance(document.getElementById('_migrationModal')).show();
}

/* ── Formatters ──────────────────────────────────────────── */
function fmtDate(d) {
    if (!d) return '—';
    return new Date(d).toLocaleDateString('en-PH', { year: 'numeric', month: 'short', day: 'numeric' });
}
function fmtTime(t) {
    if (!t) return '—';
    // Handle both 'HH:MM:SS' and 'YYYY-MM-DD HH:MM:SS' formats
    const timePart = t.includes(' ') ? t.split(' ')[1] : t;
    const [h, m] = timePart.split(':');
    const hr = parseInt(h), ampm = hr >= 12 ? 'PM' : 'AM';
    return `${hr % 12 || 12}:${m} ${ampm}`;
}
function fmtMoney(n) {
    return '₱' + parseFloat(n || 0).toLocaleString('en-PH', { minimumFractionDigits: 2 });
}
function statusBadge(status, map = {}) {
    const defaults = {
        'ACTIVE': 'success', 'INACTIVE': 'secondary',
        'SUSPENDED': 'warning', 'RESIGNED': 'danger',
        'Approve': 'success', 'Not Approve': 'warning', 'Rejected': 'danger',
        'Granted': 'success', 'Pending': 'warning', 'Done': 'secondary',
        'running': 'primary', 'completed': 'success', 'pending': 'warning',
    };
    const color = map[status] || defaults[status] || 'secondary';
    return `<span class="badge bg-${color}">${escHtml(status)}</span>`;
}

/* ── XSS escape ──────────────────────────────────────────── */
// Always use this when interpolating API-sourced strings into innerHTML.
function escHtml(str) {
    return String(str ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#39;');
}

/* ── Required Field Validation ──────────────────────────── */
// Returns true if all fields have values; otherwise highlights empties & shows toast.
function validateRequired(fieldIds) {
    let ok = true;
    fieldIds.forEach(id => {
        const el = document.getElementById(id);
        if (!el) return;
        const empty = el.value === undefined ? false : el.value.trim() === '';
        el.style.borderColor = empty ? 'var(--danger)' : '';
        if (empty) ok = false;
        // Auto-clear red border when user types
        el.addEventListener('input', () => { el.style.borderColor = ''; }, { once: true });
    });
    if (!ok) showToast('Please fill in all required fields', 'error');
    return ok;
}


function openModal(id) {
    console.log(`[Modal] Opening: #${id}`);
    const el = document.getElementById(id);
    if (!el) { console.warn(`[Modal] Element #${id} not found.`); return; }
    bootstrap.Modal.getOrCreateInstance(el).show();
}
function closeModal(id) {
    console.log(`[Modal] Closing: #${id}`);
    const el = document.getElementById(id);
    if (!el) return;
    const instance = bootstrap.Modal.getInstance(el);
    if (instance) instance.hide();
}

/* ── Confirm Delete (styled modal) ──────────────────────── */
// Replaces native browser confirm() with a themed Bootstrap modal.
// Always returns a Promise. Use:  if (!await confirmDelete('msg')) return;
(function () {
    let _pendingResolve = null; // only one confirm at a time

    function _ensureModal() {
        if (document.getElementById('_confirmModal')) return;
        const wrap = document.createElement('div');
        wrap.innerHTML = `
<div class="modal fade" id="_confirmModal" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-sm">
    <div class="modal-content modal-danger-variant">
      <div class="modal-header modal-header-danger">
        <h5 class="modal-title">
          <i class="bi bi-exclamation-triangle-fill me-2"></i>Confirm Delete
        </h5>
      </div>
      <div class="modal-body" id="_confirmModalBody">Delete this record?</div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary btn-sm" id="_confirmModalCancel">Cancel</button>
        <button type="button" class="btn btn-danger-solid btn-sm" id="_confirmModalOk">
          <i class="bi bi-trash me-1"></i>Delete
        </button>
      </div>
    </div>
  </div>
</div>`;
        document.body.appendChild(wrap.firstElementChild);

        const modalEl = document.getElementById('_confirmModal');

        // OK button → resolve true then hide
        document.getElementById('_confirmModalOk').addEventListener('click', () => {
            const resolve = _pendingResolve;
            _pendingResolve = null;
            bootstrap.Modal.getInstance(modalEl)?.hide();
            resolve?.(true);
        });

        // Cancel button → hide (hidden.bs.modal will resolve false)
        document.getElementById('_confirmModalCancel').addEventListener('click', () => {
            bootstrap.Modal.getInstance(modalEl)?.hide();
        });

        // After the modal fully closes (animation done) → resolve false if not already resolved
        modalEl.addEventListener('hidden.bs.modal', () => {
            const resolve = _pendingResolve;
            _pendingResolve = null;
            resolve?.(false);
        });
    }

    window.confirmDelete = function (msg = 'Delete this record?') {
        _ensureModal();
        document.getElementById('_confirmModalBody').textContent = msg;
        const modalEl = document.getElementById('_confirmModal');
        return new Promise(resolve => {
            _pendingResolve = resolve;
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        });
    };
})();

/* ── Sidebar Toggle (mobile) ──────────────────────────── */
document.addEventListener('DOMContentLoaded', () => {
    ensureCurrentUrlHasContext();
    applyContextToLinksAndForms();

    const showTabFromParam = (paramName) => {
        const paneId = new URLSearchParams(window.location.search).get(paramName);
        if (!paneId) return;
        const selector = `[data-bs-toggle="tab"][href="#${paneId}"]`;
        const tabTrigger = document.querySelector(selector);
        if (tabTrigger) tabTrigger.click();
    };

    ['section', 'tab', 'subtab'].forEach(showTabFromParam);

    const toggle  = document.getElementById('sidebarToggle');
    const sidebar = document.getElementById('sidebar');
    if (toggle && sidebar) {
        toggle.addEventListener('click', () => sidebar.classList.toggle('show'));
    }

    /* ── Collapsible Nav Groups ─────────────────────────── */
    const STORAGE_KEY  = 'scud_sidebar_state';
    const SCROLL_KEY   = 'scud_sidebar_scroll';
    let savedState = {};
    // FIX: Use sessionStorage instead of localStorage to avoid leaking menu
    // structure on shared/public computers after the session ends.
    try { savedState = JSON.parse(sessionStorage.getItem(STORAGE_KEY) || '{}'); } catch(e) {}

    document.querySelectorAll('.sg').forEach(group => {
        const id        = group.dataset.groupId;
        const gToggle   = group.querySelector('.sg-toggle');
        const items     = group.querySelector('.sg-items');
        const hasActive = group.querySelector('.sl.active');

        if (hasActive) gToggle.classList.add('has-active');

        const forceOpen  = group.dataset.forceOpen === 'true';
        const shouldOpen = forceOpen || savedState[id] === true;

        if (shouldOpen) {
            group.classList.add('open');
            items.style.transition = 'none';
            items.style.maxHeight  = '500px';
            requestAnimationFrame(() => requestAnimationFrame(() => { items.style.transition = ''; }));
        }

        // Prevent child link clicks from bubbling up to the group toggle
        // (this was causing a flash/glitch animation when navigating to a sub-page)
        group.querySelectorAll('.sl').forEach(link => {
            link.addEventListener('click', e => e.stopPropagation());
        });

        gToggle.addEventListener('click', () => {
            const isOpen = group.classList.toggle('open');
            if (isOpen) {
                items.style.maxHeight = items.scrollHeight + 'px';
                items.addEventListener('transitionend', function h() {
                    if (group.classList.contains('open')) items.style.maxHeight = '500px';
                    items.removeEventListener('transitionend', h);
                });
            } else {
                items.style.maxHeight = items.scrollHeight + 'px';
                requestAnimationFrame(() => { items.style.maxHeight = '0'; });
            }
            try {
                savedState[id] = isOpen;
                sessionStorage.setItem(STORAGE_KEY, JSON.stringify(savedState));
            } catch(e) {}
        });
    });

    /* ── Sidebar Scroll Persistence ─────────────────────── */
    // Restore scroll position saved from previous page
    if (sidebar) {
        const savedScroll = parseInt(sessionStorage.getItem(SCROLL_KEY) || '0', 10);
        if (savedScroll > 0) {
            // Skip animation on restore
            sidebar.style.scrollBehavior = 'auto';
            sidebar.scrollTop = savedScroll;
            requestAnimationFrame(() => { sidebar.style.scrollBehavior = ''; });
        }

        // Save scroll position whenever user navigates away via a sidebar link
        sidebar.querySelectorAll('a.sl, a.sd').forEach(link => {
            link.addEventListener('click', () => {
                try { sessionStorage.setItem(SCROLL_KEY, sidebar.scrollTop); } catch(e) {}
            });
        });

        // Also save on any navigation (catches browser back/forward)
        window.addEventListener('beforeunload', () => {
            try { sessionStorage.setItem(SCROLL_KEY, sidebar.scrollTop); } catch(e) {}
        });
    }

    /* ── Scroll active link into view (without moving page) ─ */
    // After restoring scroll, nudge just enough so the active link is visible
    if (sidebar) {
        requestAnimationFrame(() => {
            const activeLink = sidebar.querySelector('.sl.active, .sd.active');
            if (activeLink) {
                const sTop  = sidebar.scrollTop;
                const sH    = sidebar.clientHeight;
                const lTop  = activeLink.offsetTop;
                const lH    = activeLink.offsetHeight;
                // Only scroll if active link is outside visible area
                if (lTop < sTop) {
                    sidebar.scrollTop = lTop - 8;
                } else if (lTop + lH > sTop + sH) {
                    sidebar.scrollTop = lTop + lH - sH + 8;
                }
            }
        });
    }

    /* ── Live Clock ──────────────────────────────────────── */
    const clock = document.getElementById('live-clock');
    if (clock) {
        const tick = () => clock.textContent = new Date().toLocaleTimeString('en-PH');
        tick(); setInterval(tick, 1000);
    }
});
