// assets/js/dashboard.js
document.addEventListener('DOMContentLoaded', async () => {
    console.log('[Dashboard] Initializing dashboard...');

    // ── STATS ─────────────────────────────────────────────
    console.log('[Dashboard] Fetching stats...');
    const data = await api('/api/dashboard.php', { action: 'stats' });
    if (data?.success) {
        const s = data.stats;
        console.log('[Dashboard] Stats loaded:', s);
        document.getElementById('s-active').textContent    = s.active_employees;
        document.getElementById('s-inactive').textContent  = s.inactive_employees;
        document.getElementById('s-present').textContent   = s.present_today;
        document.getElementById('s-pending-leave').textContent = s.pending_leaves;
    } else {
        console.warn('[Dashboard] Failed to load stats:', data);
    }

    // ── TODAY'S ATTENDANCE ────────────────────────────────
    console.log('[Dashboard] Fetching recent attendance...');
    const att = await api('/api/dashboard.php', { action: 'recent_attendance' });
    const tbody = document.getElementById('today-tbody');
    if (att?.success && att.rows.length) {
        console.log(`[Dashboard] Attendance loaded: ${att.rows.length} record(s)`);
        tbody.innerHTML = att.rows.map(r => `
            <tr>
              <td>${r.name || r.em_code}</td>
              <td>${fmtTime(r.signin_time)}</td>
              <td>${r.signout_time ? fmtTime(r.signout_time) : '<span class="text-warning">—</span>'}</td>
              <td>${r.signout_time ? '<span class="badge bg-success">Out</span>' : '<span class="badge bg-primary">In</span>'}</td>
            </tr>`).join('');
    } else {
        console.log('[Dashboard] No attendance records today.');
        tbody.innerHTML = '<tr><td colspan="4" class="text-center text-muted py-3">No attendance recorded today</td></tr>';
    }

    // ── HOLIDAYS ──────────────────────────────────────────
    console.log('[Dashboard] Fetching holidays...');
    const holidays = await api('/api/dashboard.php', { action: 'holidays' });
    const holList = document.getElementById('holidays-list');
    if (holidays?.success && holidays.rows.length) {
        console.log(`[Dashboard] Holidays loaded: ${holidays.rows.length} item(s)`);
        holList.innerHTML = holidays.rows.map(h => `
            <li class="list-group-item">
              <div class="fw-semibold small">${h.holiday_name}</div>
              <div class="text-muted" style="font-size:.78rem;">${fmtDate(h.from_date)}</div>
            </li>`).join('');
    } else {
        console.log('[Dashboard] No upcoming holidays.');
        holList.innerHTML = '<li class="list-group-item text-muted small">No upcoming holidays</li>';
    }

    console.log('[Dashboard] Initialization complete.');
});
