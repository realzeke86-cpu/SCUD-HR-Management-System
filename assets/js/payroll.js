// assets/js/payroll.js
// Payroll is automatic — computed live from attendance + salary config.
// No "Generate" step needed. Use "Finalize" to lock a payslip into pay_salary.

let _payRows = [];          // current auto-computed payroll rows
let _currentPayslip = null; // row being previewed/finalized

const epMoney = value => `PHP ${parseFloat(value || 0).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
const fmtWorkedHours = value => `${parseFloat(value || 0).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}h`;
const epStatusBadge = status => {
    const map = {
        'Draft': 'bg-secondary',
        'Processing': 'bg-info text-dark',
        'For Approval': 'bg-warning text-dark',
        'Approved': 'bg-primary',
        'Released': 'bg-success',
        'Archived': 'bg-dark',
    };
    return `<span class="badge ${map[status] || 'bg-secondary'}">${escHtml(status || 'Unknown')}</span>`;
};

// ─────────────────────────────────────────────
// PAYROLL LIST  (auto-computed)
// ─────────────────────────────────────────────
async function loadPayroll() {
    const month = document.getElementById('pay-month').value;
    const year  = document.getElementById('pay-year').value;
    const tbody = document.getElementById('pay-tbody');

    // FIX-JS-01: Guard against missing required inputs before firing the API call.
    if (!month || !year) {
        tbody.innerHTML = `<tr><td colspan="12" class="text-center py-4 text-warning">
            <i class="bi bi-exclamation-circle me-1"></i>Please select a month and year.</td></tr>`;
        return;
    }

    document.getElementById('pay-summary-cards').style.display = 'none';
    tbody.innerHTML = `<tr><td colspan="12" class="text-center py-4 text-muted">
        <span class="spinner-border spinner-border-sm me-2"></span>Loading payroll from attendance…</td></tr>`;

    const data = await api('/api/payroll.php', { action: 'auto_list', month, year, employee_type: 'AGENCY' });

    if (!data?.success) {
        tbody.innerHTML = `<tr><td colspan="12" class="text-center py-4 text-danger">
            <i class="bi bi-exclamation-triangle me-1"></i>${escHtml(data?.message || 'Failed to load')}</td></tr>`;
        return;
    }

    _payRows = data.rows || [];

    if (!_payRows.length) {
        tbody.innerHTML = `<tr><td colspan="12" class="text-center py-4 text-muted">
            No active employees found.</td></tr>`;
        return;
    }

    // Update period label
    const monthName = new Date(year, month - 1, 1).toLocaleString('default', { month: 'long' });
    document.getElementById('pay-period-label').textContent =
        `Showing computed payroll for ${monthName} ${year} · ${data.period_start} to ${data.period_end}`;

    // Summary cards
    const totalNet  = _payRows.reduce((s, r) => s + parseFloat(r.net_salary), 0);
    const noSalary  = _payRows.filter(r => !r.has_salary).length;
    const finalized = _payRows.filter(r => r.finalized).length;
    document.getElementById('sum-total-net').textContent  = fmtMoney(totalNet);
    document.getElementById('sum-emp-count').textContent  = _payRows.length;
    document.getElementById('sum-no-salary').textContent  = noSalary;
    document.getElementById('sum-finalized').textContent  = `${finalized}/${_payRows.length}`;
    document.getElementById('pay-summary-cards').style.display = '';

    tbody.innerHTML = _payRows.map((r, i) => {
        const daysBadge = r.has_salary
            ? `<span class="badge ${parseInt(r.absent_days) > 0 ? 'bg-danger' : 'bg-success'}">${fmtWorkedHours(r.total_work_hours || 0)}</span>`
            : `<span class="text-muted">—</span>`;
        const otBadge   = r.ot_hours > 0
            ? `<span class="badge bg-warning text-dark">${parseFloat(r.ot_hours).toFixed(1)}h</span>`
            : `<span class="text-muted">—</span>`;
        const _lateMin   = parseInt(r.late_minutes) || 0;
        const _lateH     = Math.floor(_lateMin / 60);
        const _lateM     = _lateMin % 60;
        const _lateLabel = _lateH > 0 ? `${_lateH}h ${_lateM}m` : `${_lateM}m`;
        const lateBadge  = _lateMin > 0
            ? `<span class="badge bg-danger">${_lateLabel}</span>`
            : `<span class="text-muted">—</span>`;

        // FIX-JS-02: Show daily-worker badge so staff can distinguish salary types at a glance.
        const typeBadge = r.is_daily
            ? `<span class="badge bg-secondary" title="Daily rated">D</span>`
            : '';

        let statusCell, actionBtn;
        if (!r.has_salary) {
            statusCell = `<span class="badge bg-warning text-dark">No Salary</span>`;
            actionBtn  = `<button class="btn btn-sm btn-outline-warning" data-setup-emp="${r.em_id}"
                            title="Set up salary"><i class="bi bi-gear"></i></button>`;
        } else if (r.finalized) {
            statusCell = `<span class="badge bg-success">Finalized</span>`;
            actionBtn  = `<button class="btn btn-sm btn-outline-secondary" data-view-row="${i}"
                            title="View payslip"><i class="bi bi-eye"></i></button>`;
        } else {
            statusCell = `<span class="badge bg-info text-dark">Computed</span>`;
            actionBtn  = `<button class="btn btn-sm btn-outline-primary" data-view-row="${i}"
                            title="View &amp; Finalize"><i class="bi bi-receipt"></i></button>`;
        }

        return `<tr class="${!r.has_salary ? 'table-warning' : ''}">
          <td>${escHtml(r.name)}</td>
          <td><span class="badge bg-secondary">${escHtml(r.em_code)}</span></td>
          <td style="font-size:12px">
            ${r.shift_name ? escHtml(r.shift_name) : '<span class="text-muted">—</span>'}
          </td>
          <td>${r.has_salary ? fmtMoney(r.basic) : '<span class="text-muted">—</span>'}${typeBadge}</td>
          <td>${r.has_salary ? fmtMoney(r.allowance) : '<span class="text-muted">—</span>'}</td>
          <td>${r.has_salary ? fmtMoney(r.deduction) : '<span class="text-muted">—</span>'}</td>
          <td class="fw-bold ${r.has_salary ? 'text-success' : ''}">
            ${r.has_salary ? fmtMoney(r.net_salary) : '<span class="text-muted">—</span>'}
          </td>
          <td>${daysBadge}</td>
          <td>${otBadge}</td>
          <td>${lateBadge}</td>
          <td>${statusCell}</td>
          <td>${actionBtn}</td>
        </tr>`;
    }).join('');

    // Wire action buttons
    tbody.querySelectorAll('[data-view-row]').forEach(btn =>
        btn.addEventListener('click', () => openPayslipModal(parseInt(btn.dataset.viewRow))));
    tbody.querySelectorAll('[data-setup-emp]').forEach(btn =>
        btn.addEventListener('click', () => openSalaryModal(parseInt(btn.dataset.setupEmp))));
}

// ─────────────────────────────────────────────
// PAYSLIP DETAIL / FINALIZE MODAL
// ─────────────────────────────────────────────
function openPayslipModal(rowIndex) {
    const r = _payRows[rowIndex];
    if (!r) return;
    _currentPayslip = r;

    document.getElementById('ps-emp-name').textContent = r.name;

    // FIX-JS-03: Safely parse floats to avoid NaN in fmtMoney when a field is
    //            null or undefined (can happen when no shift is assigned).
    const otPay             = parseFloat(r.ot_pay)             || 0;
    const holidayPay        = parseFloat(r.holiday_pay)        || 0;
    const nightHours        = parseFloat(r.night_hours)        || 0;
    const nightPay          = parseFloat(r.night_pay)          || 0;
    const allowance         = parseFloat(r.allowance)          || 0;
    const deduction         = parseFloat(r.deduction)          || 0;
    const absenceDeduction  = parseFloat(r.absence_deduction)  || 0;
    const tardyDeduction    = parseFloat(r.tardiness_deduction)|| 0;
    const loanDeduction     = parseFloat(r.loan_deduction)     || 0;
    const fixedDeductions   = deduction - absenceDeduction - tardyDeduction;

    const rows = [
        ['Period',              `${r.period}`],
        ['Salary Type',         r.salary_type || '—'],
        ['Shift',               r.shift_name  || '— (no shift assigned)'],
        ['Total Hours Worked',  fmtWorkedHours(r.total_work_hours || 0)],
        ['Absent Days',         parseInt(r.absent_days)],
        ['OT Hours',            parseFloat(r.ot_hours || 0).toFixed(2)],
        ['Late',                (() => { const m = parseInt(r.late_minutes) || 0; const h = Math.floor(m/60); return h > 0 ? `${h}h ${m%60}m` : `${m}m`; })()],
        ['─── Earnings ───',   ''],
        ['Basic Salary',        fmtMoney(r.basic)],
        ['Allowances',          fmtMoney(allowance - otPay - holidayPay - nightPay)],
        ['OT Pay',              fmtMoney(otPay)],
        ['Holiday Pay',         fmtMoney(holidayPay)],
        ['Night Differential',  `${nightHours.toFixed(2)}h • ${fmtMoney(nightPay)}`],
        ['─── Deductions ───',  ''],
        ['Fixed Deductions',    fmtMoney(fixedDeductions)],
        ['Absence Deduction',   fmtMoney(absenceDeduction)],
        ['Tardiness Deduction', fmtMoney(tardyDeduction)],
        ['Loan Deduction',      fmtMoney(loanDeduction)],
        ['─── Total ───',       ''],
        ['Net Pay',             `<strong class="text-success fs-5">${fmtMoney(r.net_salary)}</strong>`],
    ];

    document.getElementById('ps-body').innerHTML = `
        <table class="table table-sm mb-0">
          ${rows.map(([label, val]) => `
            <tr>
              <td style="width:55%;color:var(--text-muted,#888);font-size:13px">${label}</td>
              <td style="font-size:13px">${val}</td>
            </tr>`).join('')}
        </table>
        ${!r.has_shift ? `<div class="alert alert-warning py-2 px-3 mt-3" style="font-size:12px;">
            <i class="bi bi-exclamation-triangle me-1"></i>
            No shift assigned — OT and tardiness are not calculated.</div>` : ''}
        ${r.is_daily ? `<div class="alert alert-info py-2 px-3 mt-2" style="font-size:12px;">
            <i class="bi bi-info-circle me-1"></i>
            Daily-rated employee — Basic shown is gross pay; total worked hours are tracked separately.</div>` : ''}`;

    const isHistory = r.finalized || String(r.status || '').toLowerCase() === 'finalized' || Boolean(r.pay_id);
    document.getElementById('btn-finalize-payslip').style.display = isHistory ? 'none' : '';
    document.getElementById('btn-finalize-payslip').onclick = finalizePayslip;

    // Wire print button — always available
    document.getElementById('btn-print-payslip').onclick = () => printPayslip(r);

    openModal('payslipModal');
}

// ─────────────────────────────────────────────
// PRINT PAYSLIP
// Opens a clean printable payslip in a new window.
// ─────────────────────────────────────────────
function printPayslip(r) {
    if (!r) r = _currentPayslip;
    if (!r) return;

    const esc   = s => String(s ?? '—').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
    const fmt   = v => '₱' + parseFloat(v || 0).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

    // Map fields: handle both agency payroll and history records
    const isHistory = r._isHistory || false;
    const basic = parseFloat(r.basic || r.basic_pay || 0);
    const netSalary = parseFloat(r.net_salary || r.net_pay || 0) || 0;
    const otPay            = parseFloat(r.ot_pay || 0)              || 0;
    const holidayPay       = parseFloat(r.holiday_pay || 0)         || 0;
    const nightHours       = parseFloat(r.night_hours || 0)         || 0;
    const nightPay         = parseFloat(r.night_pay || 0)           || 0;
    const allowance        = parseFloat(r.allowance || r.allowance_pay || 0)           || 0;
    const deduction        = parseFloat(r.deduction || r.total_deductions || 0)         || 0;
    const absenceDeduction = parseFloat(r.absence_deduction || 0)   || 0;
    const tardyDeduction   = parseFloat(r.tardiness_deduction || 0) || 0;
    const loanDeduction    = parseFloat(r.loan_deduction || r.loan_pay || 0) || 0;
    const fixedDeductions  = deduction - absenceDeduction - tardyDeduction;
    const baseAllowance    = allowance - otPay - holidayPay - nightPay;
    const totalEarnings    = basic + allowance;

    const lateMin  = parseInt(r.late_minutes || 0) || 0;
    const lateH    = Math.floor(lateMin / 60);
    const lateStr  = lateH > 0 ? `${lateH}h ${lateMin % 60}m` : `${lateMin}m`;

    const totalWorkHours = parseFloat(r.total_work_hours || r.total_hours || r.total_hours_worked || 0) || 0;
    const totalAbsences = parseInt(r.absent_days || r.absence_days || 0) || 0;
    const salaryType = r.salary_type || r.salary_type_name || r.type_name || r.payroll_schedule || '—';
    const shiftName = r.shift_name || r.shift || '—';

    // Period from "MM/YYYY" or from batch dates
    let monthName = '—', periodYear = '—';
    if (r.period) {
        const [periodMonth, py] = (String(r.period) || '/').split('/');
        if (periodMonth) {
            monthName = new Date(py, parseInt(periodMonth, 10) - 1, 1).toLocaleString('default', { month: 'long' });
            periodYear = py;
        }
    } else if (isHistory && r.cutoff_start) {
        const startDate = new Date(r.cutoff_start);
        monthName = startDate.toLocaleDateString('en-PH', { month: 'long' });
        periodYear = startDate.getFullYear();
    }

    const printDate = new Date().toLocaleDateString('en-PH', { year:'numeric', month:'long', day:'numeric' });
    const empName = r.name || r.employee_name || r.guard_name || r.full_name || '—';
    const empCode = r.em_code || r.employee_code || '—';
    const statusLabel = (r.finalized || isHistory) ? 'Finalized' : 'Preview';
    const statusClass = statusLabel === 'Finalized' ? 'finalized' : 'pending';

    const html = `<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Payslip – ${esc(empName)} – ${monthName} ${esc(periodYear)}</title>
  <style>
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    body {
      font-family: 'Segoe UI', Arial, sans-serif;
      font-size: 12px;
      color: #1a1a2e;
      background: #fff;
      padding: 28px 32px;
    }

    /* ── Header ── */
    .ps-header {
      display: flex;
      align-items: center;
      gap: 16px;
      border-bottom: 3px solid #1a237e;
      padding-bottom: 14px;
      margin-bottom: 16px;
    }
    .ps-logo {
      width: 70px; height: 70px;
      object-fit: contain;
      flex-shrink: 0;
    }
    .ps-logo-fallback {
      width: 70px; height: 70px;
      border-radius: 50%;
      background: #1a237e;
      display: flex; align-items: center; justify-content: center;
      color: #fff; font-size: 28px; flex-shrink: 0;
    }
    .ps-company h1 {
      font-size: 17px;
      font-weight: 700;
      color: #1a237e;
      letter-spacing: .5px;
    }
    .ps-company p {
      font-size: 11px;
      color: #555;
      margin-top: 2px;
    }
    .ps-title {
      margin-left: auto;
      text-align: right;
    }
    .ps-title h2 {
      font-size: 20px;
      font-weight: 800;
      color: #1a237e;
      text-transform: uppercase;
      letter-spacing: 2px;
    }
    .ps-title p {
      font-size: 11px;
      color: #777;
      margin-top: 3px;
    }

    /* ── Employee info bar ── */
    .ps-info {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 8px;
      background: #f0f4ff;
      border: 1px solid #c5cae9;
      border-radius: 6px;
      padding: 10px 14px;
      margin-bottom: 18px;
    }
    .ps-info-item label {
      display: block;
      font-size: 9px;
      text-transform: uppercase;
      letter-spacing: .6px;
      color: #777;
      margin-bottom: 2px;
    }
    .ps-info-item span {
      font-weight: 600;
      font-size: 12px;
      color: #1a1a2e;
    }

    /* ── Two-column detail section ── */
    .ps-columns {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 16px;
      margin-bottom: 14px;
    }
    .ps-section h3 {
      font-size: 10px;
      text-transform: uppercase;
      letter-spacing: .7px;
      color: #fff;
      background: #1a237e;
      padding: 4px 10px;
      border-radius: 4px 4px 0 0;
      margin-bottom: 0;
    }
    .ps-section table {
      width: 100%;
      border-collapse: collapse;
      border: 1px solid #c5cae9;
      border-top: none;
      border-radius: 0 0 4px 4px;
      overflow: hidden;
    }
    .ps-section tr:nth-child(even) { background: #f8f9ff; }
    .ps-section td {
      padding: 5px 10px;
      font-size: 11.5px;
      border-bottom: 1px solid #e8eaf6;
    }
    .ps-section td:last-child {
      text-align: right;
      font-weight: 600;
    }

    /* ── Net Pay box ── */
    .ps-net {
      display: flex;
      justify-content: flex-end;
      margin-bottom: 18px;
    }
    .ps-net-box {
      background: #1a237e;
      color: #fff;
      border-radius: 8px;
      padding: 12px 28px;
      text-align: center;
      min-width: 220px;
    }
    .ps-net-box .label { font-size: 10px; text-transform: uppercase; letter-spacing: 1px; opacity: .8; }
    .ps-net-box .amount { font-size: 26px; font-weight: 800; margin-top: 2px; }

    /* ── Status badge ── */
    .ps-status {
      display: inline-block;
      font-size: 10px;
      padding: 2px 9px;
      border-radius: 20px;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: .6px;
      margin-left: 8px;
      vertical-align: middle;
    }
    .ps-status.finalized { background: #e8f5e9; color: #2e7d32; border: 1px solid #a5d6a7; }
    .ps-status.pending   { background: #fff3e0; color: #e65100; border: 1px solid #ffcc80; }

    /* ── Footer ── */
    .ps-footer {
      border-top: 1px solid #e0e0e0;
      padding-top: 12px;
      margin-top: 8px;
      display: flex;
      justify-content: space-between;
      align-items: flex-end;
    }
    .ps-sig { text-align: center; min-width: 160px; }
    .ps-sig .sig-line { border-top: 1px solid #333; margin-top: 32px; padding-top: 4px; font-size: 10px; color: #555; }
    .ps-footer-note { font-size: 9.5px; color: #999; text-align: center; flex: 1; padding: 0 20px; }

    @media print {
      body { padding: 0; }
      @page { margin: 14mm 16mm; size: A4 portrait; }
    }
  </style>
</head>
<body>

  <!-- Header -->
  <div class="ps-header">
    <img src="${appUrl('/logo.png')}" alt="SCUD Logo" class="ps-logo"
         onerror="this.style.display='none';this.nextElementSibling.style.display='flex'">
    <div class="ps-logo-fallback" style="display:none">🛡️</div>
    <div class="ps-company">
      <h1>SCUD Management</h1>
      <p>Investigation &amp; Security Agency, Inc.</p>
      <p style="font-size: 10px; color: #999; margin-top: 2px;">Human Resource Management System</p>
    </div>
    <div class="ps-title">
      <h2>Payslip</h2>
      <p>
        ${esc(monthName)} ${esc(periodYear)}
        <span class="ps-status ${statusClass}">${statusLabel}</span>
      </p>
      <p style="margin-top:4px;font-size:10px;color:#999">Printed: ${printDate}</p>
    </div>
  </div>

  <!-- Employee Info -->
  <div class="ps-info">
    <div class="ps-info-item">
      <label>Employee Name</label>
      <span>${esc(empName)}</span>
    </div>
    <div class="ps-info-item">
      <label>Employee Code</label>
      <span>${esc(empCode)}</span>
    </div>
    <div class="ps-info-item">
      <label>Shift</label>
      <span>${esc(shiftName)}</span>
    </div>
    <div class="ps-info-item">
      <label>Salary Type</label>
      <span>${esc(salaryType)}</span>
    </div>
    <div class="ps-info-item">
      <label>Pay Period</label>
      <span>${esc(monthName)} ${esc(periodYear)}</span>
    </div>
    <div class="ps-info-item">
      <label>Total Hours Worked</label>
      <span>${fmtWorkedHours(totalWorkHours)}</span>
    </div>
  </div>

  <!-- Earnings & Deductions -->
  <div class="ps-columns">
    <!-- Earnings -->
    <div class="ps-section">
      <h3>Earnings</h3>
      <table>
        <tr><td>Basic Salary</td><td>${fmt(basic)}</td></tr>
        <tr><td>Allowances</td><td>${fmt(baseAllowance)}</td></tr>
        <tr><td>Overtime Pay <small style="color:#888">(${parseFloat(r.ot_hours || r.overtime_hours || 0).toFixed(2)} hrs)</small></td><td>${fmt(otPay)}</td></tr>
        <tr><td>Holiday Pay</td><td>${fmt(holidayPay)}</td></tr>
        <tr><td>Night Differential <small style="color:#888">(${nightHours.toFixed(2)} hrs)</small></td><td>${fmt(nightPay)}</td></tr>
        <tr style="background:#e8f5e9">
          <td style="font-weight:700">Total Earnings</td>
          <td style="font-weight:700;color:#2e7d32">${fmt(totalEarnings)}</td>
        </tr>
      </table>
    </div>
    <!-- Deductions -->
    <div class="ps-section">
      <h3>Deductions</h3>
      <table>
        <tr><td>Fixed Deductions</td><td>${fmt(fixedDeductions)}</td></tr>
        <tr><td>Absence Deduction <small style="color:#888">(${totalAbsences} day/s)</small></td><td>${fmt(absenceDeduction)}</td></tr>
        <tr><td>Tardiness <small style="color:#888">(${lateStr})</small></td><td>${fmt(tardyDeduction)}</td></tr>
        <tr><td>Loan Deduction</td><td>${fmt(loanDeduction)}</td></tr>
        <tr style="background:#ffebee">
          <td style="font-weight:700">Total Deductions</td>
          <td style="font-weight:700;color:#c62828">${fmt(deduction)}</td>
        </tr>
      </table>
    </div>
  </div>

  <!-- Net Pay -->
  <div class="ps-net">
    <div class="ps-net-box">
      <div class="label">Net Pay</div>
      <div class="amount">${fmt(netSalary)}</div>
    </div>
  </div>

  <!-- Total Amount Summary -->
  <div style="background: #f5f5f5; border: 2px solid #1a237e; border-radius: 8px; padding: 16px 20px; margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center;">
    <div>
      <div style="font-size: 12px; color: #666; text-transform: uppercase; letter-spacing: 0.6px; margin-bottom: 4px; font-weight: 600;">Total Amount Due</div>
      <div style="font-size: 11px; color: #999;">For the period: ${esc(monthName)} ${esc(periodYear)}</div>
    </div>
    <div style="text-align: right;">
      <div style="font-size: 28px; font-weight: 800; color: #1a237e;">${fmt(netSalary)}</div>
      <div style="font-size: 10px; color: #999; margin-top: 4px;">Philippine Peso</div>
    </div>
  </div>

  <!-- Footer / Signatures -->
  <div class="ps-footer">
    <div class="ps-sig">
      <div class="sig-line">Employee Signature</div>
    </div>
    <div class="ps-footer-note">
      This payslip is a computer-generated document.<br>
      For queries, please contact the HR / Payroll Department.
    </div>
    <div class="ps-sig">
      <div class="sig-line">Authorized by</div>
    </div>
  </div>

  <script>
    window.onload = function () { window.print(); }
  </script>
</body>
</html>`;

    const win = window.open('', '_blank', 'width=820,height=1050,scrollbars=yes');
    if (!win) { alert('Pop-up blocked. Please allow pop-ups for this site to print payslips.'); return; }
    win.document.write(html);
    win.document.close();
}

async function finalizePayslip() {
    const r = _currentPayslip;
    if (!r) return;

    // FIX-JS-04: Disable the button during the request to prevent double-submit.
    const btn = document.getElementById('btn-finalize-payslip');
    btn.disabled = true;

    const [month, year] = r.period.split('/').map(Number);
    const res = await apiPost('/api/payroll.php?action=finalize', {
        emp_id:               r.em_id,
        month,
        year,
        type_id:              r.type_id || 0,
        basic:                r.basic,
        allowance:            r.allowance,
        deduction:            r.deduction,
        net_salary:           r.net_salary,
        loan_deduction:       r.loan_deduction,
        worked_days:          r.worked_days,
        absent_days:          r.absent_days,
        ot_hours:             r.ot_hours,
        late_minutes:         r.late_minutes,
        absence_deduction:    r.absence_deduction,
        tardiness_deduction:  r.tardiness_deduction,
        ot_pay:               r.ot_pay,
        holiday_pay:          r.holiday_pay,
        night_hours:          r.night_hours,
        night_pay:            r.night_pay,
    });

    btn.disabled = false;

    if (res?.success) {
        showToast(`Payslip finalized for ${r.name}`);
        closeModal('payslipModal');
        loadPayroll();
    } else {
        showToast(res?.message || 'Error finalizing payslip', 'error');
    }
}

// ─────────────────────────────────────────────
// SALARY SETUP TAB
// ─────────────────────────────────────────────
async function loadSalarySetup() {
    const tbody = document.getElementById('setup-tbody');
    tbody.innerHTML = `<tr><td colspan="8" class="text-center py-4 text-muted">
        <span class="spinner-border spinner-border-sm me-2"></span>Loading…</td></tr>`;

    const data = await api('/api/employee.php', { action: 'list_with_salary', employee_type: 'AGENCY' });
    if (!data?.success) {
        tbody.innerHTML = `<tr><td colspan="8" class="text-center py-4 text-danger">Failed to load</td></tr>`;
        return;
    }

    if (!data.rows.length) {
        tbody.innerHTML = `<tr><td colspan="8" class="text-center py-4 text-muted">No active employees found.</td></tr>`;
        return;
    }

    tbody.innerHTML = data.rows.map(r => {
        const basic     = parseFloat(r.basic_salary   || 0);
        const allow     = parseFloat(r.house_rent  || 0) + parseFloat(r.medical  || 0) + parseFloat(r.conveyance  || 0);
        const ded       = parseFloat(r.tax || 0) + parseFloat(r.provident_fund || 0) + parseFloat(r.other_deduction || 0);
        const net       = basic + allow - ded;
        const hasSalary = basic > 0;

        return `<tr class="${!hasSalary ? 'table-warning' : ''}">
          <td>${escHtml((r.first_name || '') + ' ' + (r.last_name || ''))}</td>
          <td><span class="badge bg-secondary">${escHtml(r.em_code || '')}</span></td>
          <td>${r.salary_type ? escHtml(r.salary_type) : '<span class="text-muted">—</span>'}</td>
          <td>${hasSalary ? fmtMoney(basic) : '<span class="badge bg-warning text-dark">Not set</span>'}</td>
          <td>${hasSalary ? fmtMoney(allow) : '—'}</td>
          <td>${hasSalary ? fmtMoney(ded)   : '—'}</td>
          <td class="${hasSalary ? 'text-success fw-semibold' : ''}">${hasSalary ? fmtMoney(net) : '—'}</td>
          <td>
            <button class="btn btn-sm ${hasSalary ? 'btn-outline-secondary' : 'btn-warning'}"
                    data-setup-emp="${r.em_id}"
                    title="${hasSalary ? 'Edit salary' : 'Set salary'}">
              <i class="bi bi-${hasSalary ? 'pencil' : 'plus-lg'}"></i>
            </button>
          </td>
        </tr>`;
    }).join('');

    tbody.querySelectorAll('[data-setup-emp]').forEach(btn =>
        btn.addEventListener('click', () => openSalaryModal(parseInt(btn.dataset.setupEmp))));
}

async function openSalarySetupModal() {
    openModal('salarySetupModal');
    await loadSalarySetup();
}

async function openGuardSetupModal() {
    openModal('guardSetupModal');
    await loadGuardSetup();
}

async function openSalaryModal(empId) {
    // Load salary types into dropdown
    const stData = await api('/api/payroll.php', { action: 'salary_types' });
    const stSel  = document.getElementById('sal-type-id');
    stSel.innerHTML = '<option value="">— Select —</option>' +
        (stData?.rows || []).map(s => `<option value="${s.id}">${escHtml(s.salary_type)}</option>`).join('');

    // Fetch employee with salary
    const data = await api('/api/employee.php', { action: 'list_with_salary', employee_type: 'AGENCY' });
    const emp  = (data?.rows || []).find(r => r.em_id == empId);
    if (!emp) { showToast('Employee not found', 'error'); return; }

    document.getElementById('sal-emp-id').value         = empId;
    document.getElementById('sal-emp-name').textContent = `${emp.first_name} ${emp.last_name}`;
    document.getElementById('sal-emp-code').textContent = emp.em_code;
    document.getElementById('salaryModalTitle').textContent =
        parseFloat(emp.basic_salary || 0) > 0 ? 'Edit Salary' : 'Set Salary';

    document.getElementById('sal-type-id').value  = emp.type_id  || '';
    document.getElementById('sal-basic').value    = emp.basic_salary    || '';
    document.getElementById('sal-rent').value     = emp.house_rent      || 0;
    document.getElementById('sal-med').value      = emp.medical         || 0;
    document.getElementById('sal-conv').value     = emp.conveyance      || 0;
    document.getElementById('sal-tax').value      = emp.tax             || 0;
    document.getElementById('sal-pf').value       = emp.provident_fund  || 0;
    document.getElementById('sal-other').value    = emp.other_deduction || 0;

    openModal('salaryModal');
}

async function saveSalary() {
    const empId  = document.getElementById('sal-emp-id').value;
    const typeId = document.getElementById('sal-type-id').value;
    const basic  = document.getElementById('sal-basic').value;

    if (!empId || !typeId || !basic || parseFloat(basic) <= 0) {
        showToast('Employee, salary type, and basic salary are required', 'error');
        return;
    }

    const res = await apiPost('/api/employee.php?action=save_salary', {
        emp_id:          empId,
        type_id:         typeId,
        basic_salary:    basic,
        house_rent:      document.getElementById('sal-rent').value  || 0,
        medical:         document.getElementById('sal-med').value   || 0,
        conveyance:      document.getElementById('sal-conv').value  || 0,
        tax:             document.getElementById('sal-tax').value   || 0,
        provident_fund:  document.getElementById('sal-pf').value    || 0,
        other_deduction: document.getElementById('sal-other').value || 0,
    });

    if (res?.success) {
        showToast(res.message || 'Salary saved');
        closeModal('salaryModal');
        loadSalarySetup();
        loadPayroll(); // refresh payroll list with new salary data
    } else {
        showToast(res?.message || 'Error saving salary', 'error');
    }
}


// ─────────────────────────────────────────────
// BULK SALARY SETUP
// Opens a modal that lists all employees without a salary configured
// and lets the user set basic + salary type for all of them at once.
// ─────────────────────────────────────────────
async function openBulkSetupModal(employeeType = 'AGENCY') {
    const modal = document.getElementById('bulkSetupModal');
    if (!modal) { showToast('Bulk setup modal not found', 'error'); return; }

    const context = employeeType === 'GUARD' ? 'GUARD' : 'AGENCY';
    const tbody = document.getElementById('bulk-tbody');
    const saveBtn = document.getElementById('btn-bulk-save');
    const title = document.getElementById('bulk-modal-title');
    const note = document.getElementById('bulk-modal-note');
    const footerNote = document.getElementById('bulk-modal-footer-note');
    const typeHeader = document.getElementById('bulk-col-type');
    const rateHeader = document.getElementById('bulk-col-rate');
    const contextField = document.getElementById('bulk-employee-type');

    contextField.value = context;
    if (title) {
        title.innerHTML = context === 'GUARD'
            ? '<i class="bi bi-people me-2"></i>Bulk Guard Rate Setup'
            : '<i class="bi bi-people me-2"></i>Bulk Salary Setup';
    }
    if (note) {
        note.innerHTML = context === 'GUARD'
            ? '<i class="bi bi-info-circle me-1"></i>Set daily rate, allowance, and deductions for multiple guards at once. Rows in <strong>yellow</strong> still need a rate.'
            : '<i class="bi bi-info-circle me-1"></i>Set salary type, basic salary, allowance, and deductions for multiple agency employees at once. Rows in <strong>yellow</strong> still need salary setup.';
    }
    if (footerNote) {
        footerNote.textContent = context === 'GUARD'
            ? 'Only rows with a positive daily rate will be saved.'
            : 'Only rows with Salary Type + Basic Salary filled will be saved.';
    }
    if (typeHeader) typeHeader.textContent = context === 'GUARD' ? 'Rate Type' : 'Salary Type';
    if (rateHeader) rateHeader.textContent = context === 'GUARD' ? 'Daily Rate (₱)' : 'Basic Salary (₱)';

    tbody.innerHTML = `<tr><td colspan="8" class="text-center py-4 text-muted">
        <span class="spinner-border spinner-border-sm me-2"></span>Loading employees…</td></tr>`;
    saveBtn.disabled = true;
    openModal('bulkSetupModal');

    const [stData, data] = await Promise.all([
        api('/api/payroll.php', { action: 'salary_types' }),
        api('/api/employee.php', { action: 'list_with_salary', employee_type: context })
    ]);

    if (!data?.success) {
        tbody.innerHTML = `<tr><td colspan="8" class="text-center py-4 text-danger">Failed to load employees.</td></tr>`;
        return;
    }

    const rows = data.rows || [];
    if (!rows.length) {
        tbody.innerHTML = `<tr><td colspan="8" class="text-center py-4 text-muted">No active ${context === 'GUARD' ? 'guards' : 'employees'} found.</td></tr>`;
        return;
    }

    const salaryTypes = stData?.rows || [];
    const dailyType = salaryTypes.find(s => String(s.salary_type || '').toLowerCase() === 'daily');
    if (context === 'AGENCY' && !salaryTypes.length) {
        tbody.innerHTML = `<tr><td colspan="8" class="text-center py-4 text-danger">No salary types configured. Please add salary types first.</td></tr>`;
        return;
    }
    if (context === 'GUARD' && !dailyType) {
        tbody.innerHTML = `<tr><td colspan="8" class="text-center py-4 text-danger">The Daily salary type is missing. Please add it first.</td></tr>`;
        return;
    }

    tbody.innerHTML = rows.map(r => {
        const allowance = parseFloat(r.house_rent || 0) + parseFloat(r.medical || 0) + parseFloat(r.conveyance || 0);
        const rateValue = context === 'GUARD'
            ? parseFloat(r.daily_rate || 0)
            : parseFloat(r.basic_salary || 0);
        const isConfigured = rateValue > 0;

        const typeCell = context === 'GUARD'
            ? `<span class="badge bg-secondary">Daily</span>`
            : `<select class="form-select form-select-sm bulk-type-id" style="min-width:110px">
                  <option value="">— Type —</option>
                  ${salaryTypes.map(s =>
                      `<option value="${s.id}" ${r.type_id == s.id ? 'selected' : ''}>${escHtml(s.salary_type)}</option>`
                  ).join('')}
               </select>`;

        return `<tr class="${isConfigured ? '' : 'table-warning'}" data-emp-id="${r.em_id}">
          <td>
            <div class="fw-semibold">${escHtml((r.first_name || '') + ' ' + (r.last_name || ''))}</div>
            <small class="text-muted">${escHtml(r.em_code || '')}</small>
          </td>
          <td>${typeCell}</td>
          <td>
            <input type="number" class="form-control form-control-sm bulk-rate"
                   style="min-width:110px" step="0.01" min="0"
                   placeholder="${context === 'GUARD' ? 'Daily rate' : 'Basic salary'}"
                   value="${isConfigured ? rateValue.toFixed(2) : ''}">
          </td>
          <td>
            <input type="number" class="form-control form-control-sm bulk-allowance"
                   style="min-width:100px" step="0.01" min="0"
                   placeholder="Allowance"
                   value="${allowance.toFixed(2)}">
          </td>
          <td>
            <input type="number" class="form-control form-control-sm bulk-tax"
                   style="min-width:90px" step="0.01" min="0"
                   placeholder="Tax"
                   value="${parseFloat(r.tax || 0).toFixed(2)}">
          </td>
          <td>
            <input type="number" class="form-control form-control-sm bulk-pf"
                   style="min-width:110px" step="0.01" min="0"
                   placeholder="Provident"
                   value="${parseFloat(r.provident_fund || 0).toFixed(2)}">
          </td>
          <td>
            <input type="number" class="form-control form-control-sm bulk-other"
                   style="min-width:120px" step="0.01" min="0"
                   placeholder="Other"
                   value="${parseFloat(r.other_deduction || 0).toFixed(2)}">
          </td>
          <td class="text-center">
            ${isConfigured
                ? '<span class="badge bg-success">Configured</span>'
                : '<span class="badge bg-warning text-dark">Not set</span>'}
          </td>
        </tr>`;
    }).join('');

    saveBtn.disabled = false;
}

async function saveBulkSetup() {
    const context = document.getElementById('bulk-employee-type')?.value === 'GUARD' ? 'GUARD' : 'AGENCY';
    const rows = document.querySelectorAll('#bulk-tbody tr[data-emp-id]');
    const saveBtn = document.getElementById('btn-bulk-save');

    if (!rows.length) return;

    const toSave = [];
    rows.forEach(row => {
        const rate = parseFloat(row.querySelector('.bulk-rate')?.value || '0');
        if (rate <= 0) return;

        toSave.push({
            emp_id: parseInt(row.dataset.empId, 10),
            type_id: row.querySelector('.bulk-type-id')?.value || '',
            rate,
            allowance: parseFloat(row.querySelector('.bulk-allowance')?.value || '0'),
            tax: parseFloat(row.querySelector('.bulk-tax')?.value || '0'),
            provident_fund: parseFloat(row.querySelector('.bulk-pf')?.value || '0'),
            other_deduction: parseFloat(row.querySelector('.bulk-other')?.value || '0')
        });
    });

    if (!toSave.length) {
        showToast(context === 'GUARD' ? 'No rows have a daily rate set' : 'No rows have both a salary type and a basic salary set', 'error');
        return;
    }

    saveBtn.disabled = true;
    saveBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Saving…';

    let saved = 0;
    let failed = 0;

    for (const item of toSave) {
        let res;
        if (context === 'GUARD') {
            res = await apiPost('/api/payroll.php?action=set_daily_rate', {
                emp_id: item.emp_id,
                daily_rate: item.rate,
                allowance: item.allowance,
                tax: item.tax,
                provident_fund: item.provident_fund,
                other_deduction: item.other_deduction
            });
        } else {
            if (!item.type_id) {
                failed++;
                continue;
            }
            res = await apiPost('/api/employee.php?action=save_salary', {
                emp_id: item.emp_id,
                type_id: item.type_id,
                basic_salary: item.rate,
                house_rent: item.allowance,
                medical: 0,
                conveyance: 0,
                tax: item.tax,
                provident_fund: item.provident_fund,
                other_deduction: item.other_deduction
            });
        }

        if (res?.success) saved++;
        else failed++;
    }

    saveBtn.disabled = false;
    saveBtn.innerHTML = '<i class="bi bi-save me-1"></i>Save All';

    if (failed === 0) {
        showToast(`${saved} ${context === 'GUARD' ? 'guard rate' : 'salary'} record(s) saved successfully`);
        closeModal('bulkSetupModal');
    } else {
        showToast(`Saved: ${saved}, Failed: ${failed}. Check each employee individually.`, 'error');
    }

    if (context === 'GUARD') {
        if (typeof loadGuardSetup === 'function') loadGuardSetup();
    } else {
        loadSalarySetup();
    }
    loadPayroll();
}

// ─────────────────────────────────────────────
// LOANS
// ─────────────────────────────────────────────
async function loadLoans() {
    const tbody = document.getElementById('loan-tbody');
    if (!tbody) return;
    tbody.innerHTML = `<tr><td colspan="6" class="text-center py-4 text-muted">
        <span class="spinner-border spinner-border-sm me-2"></span>Loading…</td></tr>`;
    const data = await api('/api/loans.php', { action: 'list' });
    if (!data?.success || !data.rows.length) {
        tbody.innerHTML = `<tr><td colspan="6" class="text-center py-4 text-muted">No loans found</td></tr>`;
        return;
    }
    tbody.innerHTML = data.rows.map(r => `
        <tr>
          <td>${escHtml(r.name || '—')}</td>
          <td>${fmtMoney(r.loan_amount)}</td>
          <td>${fmtMoney(r.installment_amount)}/mo</td>
          <td style="max-width:160px">${escHtml(r.loan_reason || '—')}</td>
          <td>${statusBadge(r.status, { Granted: 'success', Pending: 'warning', Done: 'secondary' })}</td>
          <td class="d-flex gap-1">
            ${r.status === 'Pending' ? `
              <button class="btn btn-sm btn-outline-success" data-approve-loan="${r.id}" data-status="Granted"><i class="bi bi-check-lg"></i></button>
              <button class="btn btn-sm btn-outline-danger"  data-approve-loan="${r.id}" data-status="Rejected"><i class="bi bi-x-lg"></i></button>` : ''}
            <button class="btn btn-sm btn-outline-danger" data-delete-loan="${r.id}"><i class="bi bi-trash"></i></button>
          </td>
        </tr>`).join('');

    tbody.querySelectorAll('[data-approve-loan]').forEach(btn =>
        btn.addEventListener('click', () => approveLoan(btn.dataset.approveLoan, btn.dataset.status)));
    tbody.querySelectorAll('[data-delete-loan]').forEach(btn =>
        btn.addEventListener('click', () => deleteLoan(btn.dataset.deleteLoan)));
}

function openAddLoan() {
    ['ln-emp', 'ln-amount', 'ln-install', 'ln-reason'].forEach(id => {
        const el = document.getElementById(id);
        if (el) el.value = '';
    });
    openModal('loanModal');
}

async function addLoan() {
    if (!validateRequired(['ln-emp', 'ln-amount', 'ln-install'])) return;
    const amount  = parseFloat(document.getElementById('ln-amount').value);
    const install = parseFloat(document.getElementById('ln-install').value);
    if (install > amount) { showToast('Installment cannot exceed loan amount', 'error'); return; }
    const res = await apiPost('/api/loans.php?action=add', {
        emp_id:             document.getElementById('ln-emp').value,
        loan_amount:        document.getElementById('ln-amount').value,
        installment_amount: document.getElementById('ln-install').value,
        loan_reason:        document.getElementById('ln-reason').value,
    });
    if (res?.success) { showToast('Loan submitted'); closeModal('loanModal'); loadLoans(); }
    else showToast(res?.message || 'Error', 'error');
}

async function approveLoan(id, status) {
    const res = await apiPost('/api/loans.php?action=approve', { id, status });
    if (res?.success) {
        showToast(status === 'Granted' ? 'Loan approved' : 'Loan rejected');
        loadLoans();
    } else {
        showToast(res?.message || 'Error', 'error');
    }
}

async function deleteLoan(id) {
    if (!await confirmDelete('Delete this loan record?')) return;
    const res = await apiPost('/api/loans.php?action=delete', { id });
    if (res?.success) { showToast('Deleted'); loadLoans(); }
    else showToast(res?.message || 'Error', 'error');
}

// ─────────────────────────────────────────────
// INSTALLMENTS
// ─────────────────────────────────────────────
async function loadInstallments() {
    const tbody = document.getElementById('inst-tbody');
    if (!tbody) return;
    tbody.innerHTML = `<tr><td colspan="5" class="text-center py-4 text-muted">
        <span class="spinner-border spinner-border-sm me-2"></span>Loading…</td></tr>`;
    const data = await api('/api/loans.php', { action: 'installments' });
    if (!data?.success || !data.rows.length) {
        tbody.innerHTML = `<tr><td colspan="5" class="text-center py-4 text-muted">No installment records found</td></tr>`;
        return;
    }
    tbody.innerHTML = data.rows.map(r => `
        <tr>
          <td>${escHtml(r.name || '—')}</td>
          <td><span class="badge bg-secondary">${escHtml(r.em_code || '—')}</span></td>
          <td>#${r.loan_id}</td>
          <td>${fmtMoney(r.amount)}</td>
          <td>${fmtDate(r.pay_date)}</td>
        </tr>`).join('');
}

function openAddInstallment() {
    ['inst-emp', 'inst-loan', 'inst-amount'].forEach(id => {
        const el = document.getElementById(id);
        if (el) el.value = '';
    });
    openModal('instModal');
}

async function saveInstallment() {
    const res = await apiPost('/api/loans.php?action=add_installment', {
        emp_id:   document.getElementById('inst-emp').value,
        loan_id:  document.getElementById('inst-loan').value,
        amount:   document.getElementById('inst-amount').value,
        pay_date: document.getElementById('inst-date').value,
    });
    if (res?.success) { showToast('Installment recorded'); closeModal('instModal'); loadInstallments(); }
    else showToast(res?.message || 'Error', 'error');
}

// ─────────────────────────────────────────────
// TAB ACTIONS
// ─────────────────────────────────────────────
const payTabBtns = {
    payroll:        '',
    'salary-setup': `<button class="btn btn-primary btn-sm" id="tab-action-add-salary-all">
                       <i class="bi bi-people me-1"></i>Bulk Setup
                     </button>`,
    loans:          `<button class="btn btn-primary btn-sm" id="tab-action-add-loan">
                       <i class="bi bi-plus-lg me-1"></i>Add Loan
                    </button>`,
    installments:   `<button class="btn btn-primary btn-sm" id="tab-action-add-inst">
                       <i class="bi bi-plus-lg me-1"></i>Add Installment
                    </button>`,
};

function setPayTabActions(tab) {
    const el = document.getElementById('tab-actions-pay');
    if (!el) return;
    el.innerHTML = payTabBtns[tab] ?? '';
    // Wire all tab action buttons — each only exists when its tab is active
    document.getElementById('tab-action-add-salary-all')?.addEventListener('click', openBulkSetupModal);
    document.getElementById('tab-action-add-loan')?.addEventListener('click', openAddLoan);
    document.getElementById('tab-action-add-inst')?.addEventListener('click', openAddInstallment);
}

function initActivePayrollTab() {
    const activeTop = document.querySelector('#payTopTabs .nav-link.active')?.getAttribute('href');
    if (activeTop === '#pay-section-agency') {
        loadAgencyPayrollBatches();
        return;
    }
    if (activeTop === '#pay-section-guard') {
        loadGuardPayrollBatches();
        return;
    }

    const activeInner = document.querySelector('#payrollTabs .nav-link.active')?.getAttribute('href');
    if (activeInner === '#tab-salary-setup') {
        setPayTabActions('salary-setup');
        openSalarySetupModal();
        return;
    }
    if (activeInner === '#tab-loans') {
        setPayTabActions('loans');
        loadLoans();
        return;
    }
    if (activeInner === '#tab-installments') {
        setPayTabActions('installments');
        loadInstallments();
        return;
    }

    setPayTabActions('payroll');
    loadPayroll();
}

// ─────────────────────────────────────────────
// INIT
// ─────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', async () => {

    // Default period dropdowns to current month/year if not already set
    // FIX-JS-05: Pre-fill month/year so loadPayroll() always has valid inputs on first render.
    const now = new Date();
    const today = now.toISOString().slice(0, 10);
    const monthEl = document.getElementById('pay-month');
    const yearEl  = document.getElementById('pay-year');
    if (monthEl && !monthEl.value) monthEl.value = String(now.getMonth() + 1);
    if (yearEl  && !yearEl.value)  yearEl.value  = String(now.getFullYear());
    ['pay-from', 'pay-to'].forEach(id => {
        const input = document.getElementById(id);
        if (input && !input.value) input.value = today;
    });

    // Tab events
    document.getElementById('tab-btn-payroll')?.addEventListener('shown.bs.tab',
        () => setPayTabActions('payroll'));
    document.getElementById('tab-btn-salary-setup')?.addEventListener('shown.bs.tab',
        () => { setPayTabActions('salary-setup'); openSalarySetupModal(); });
    document.getElementById('tab-btn-loans')?.addEventListener('shown.bs.tab',
        () => { setPayTabActions('loans'); loadLoans(); });
    document.getElementById('tab-btn-installments')?.addEventListener('shown.bs.tab',
        () => { setPayTabActions('installments'); loadInstallments(); });

    // Payroll filter
    document.getElementById('btn-filter-payroll')?.addEventListener('click', loadPayroll);

    // Print button
    document.getElementById('btn-print-payslip')?.addEventListener('click', () => printPayslip(_currentPayslip));

    // Salary modal save
    document.getElementById('btn-save-salary')?.addEventListener('click', saveSalary);

    // Bulk setup modal save
    document.getElementById('btn-bulk-save')?.addEventListener('click', saveBulkSetup);

    // Loan / installment modal buttons
    document.getElementById('btn-add-loan')?.addEventListener('click', addLoan);
    document.getElementById('btn-save-installment')?.addEventListener('click', saveInstallment);

    // Installment — employee → load active loans for that employee
    document.getElementById('inst-emp')?.addEventListener('change', async function () {
        const emp_id = this.value;
        const sel    = document.getElementById('inst-loan');
        if (!sel) return;
        sel.innerHTML = '<option value="">Loading…</option>';
        if (!emp_id) { sel.innerHTML = '<option value="">— Select Employee First —</option>'; return; }

        // FIX-JS-06: Filter loans by emp_id on the server to avoid fetching the
        //            full loan list over the wire just to filter client-side.
        const data  = await api('/api/loans.php', { action: 'list', emp_id });
        const loans = (data?.rows || []).filter(r => r.status === 'Granted');
        sel.innerHTML = loans.length
            ? loans.map(r => `<option value="${r.id}">Loan #${r.id} — ${fmtMoney(r.loan_amount)}</option>`).join('')
            : '<option value="">No active loans</option>';
    });

    // Populate employee dropdowns for Loans / Installments
    const emp = await api('/api/employee.php', { action: 'list', status: 'ACTIVE', employee_type: 'AGENCY' });
    if (emp?.success) {
        const opts = emp.rows.map(e =>
            `<option value="${e.em_id}">${escHtml(e.first_name + ' ' + e.last_name)}</option>`
        ).join('');
        ['ln-emp', 'inst-emp'].forEach(id => {
            const el = document.getElementById(id);
            if (el) el.innerHTML += opts;
        });
    }

    initActivePayrollTab();
});

// Generated payroll workflow overrides
let _previewRows = [];
let _previewContext = null;

function _formatPeriodLabel(from, to) {
    if (!from || !to) return '';
    const f = new Date(`${from}T00:00:00`);
    const t = new Date(`${to}T00:00:00`);
    const fmt = d => d.toLocaleDateString('en-PH', { year: 'numeric', month: 'short', day: 'numeric' });
    return `${fmt(f)} to ${fmt(t)}`;
}

function _normalizePayrollRow(row) {
    return {
        ...row,
        period: row.period || `${String(row.month).padStart(2, '0')}/${row.year}`,
        finalized: (row.status || '').toLowerCase() === 'finalized',
        has_salary: true,
        has_shift: true,
        shift_name: row.shift_name || '',
        is_daily: false,
    };
}

loadPayroll = async function () {
    const from = document.getElementById('pay-from').value;
    const to   = document.getElementById('pay-to').value;
    const empId = document.getElementById('pay-employee')?.value || '';
    const tbody = document.getElementById('pay-tbody');

    if (!from || !to) {
        tbody.innerHTML = `<tr><td colspan="12" class="text-center py-4 text-warning">Please select a payroll date range.</td></tr>`;
        return;
    }

    document.getElementById('pay-summary-cards').style.display = 'none';
    tbody.innerHTML = `<tr><td colspan="12" class="text-center py-4 text-muted"><span class="spinner-border spinner-border-sm me-2"></span>Loading generated payroll...</td></tr>`;

    const data = await api('/api/payroll.php', { action: 'list', from, to, emp_id: empId, employee_type: 'AGENCY' });
    if (!data?.success) {
        tbody.innerHTML = `<tr><td colspan="12" class="text-center py-4 text-danger">${escHtml(data?.message || 'Failed to load')}</td></tr>`;
        return;
    }

    _payRows = (data.rows || []).map(_normalizePayrollRow);
    document.getElementById('pay-period-label').textContent = _payRows.length ? `Showing generated payroll for ${_formatPeriodLabel(from, to)}` : '';

    if (!_payRows.length) {
        tbody.innerHTML = `<tr><td colspan="12" class="text-center py-4 text-muted">No generated payroll found for this period.</td></tr>`;
        return;
    }

    const totalNet = _payRows.reduce((sum, row) => sum + parseFloat(row.net_salary || 0), 0);
    const finalized = _payRows.filter(row => row.finalized).length;
    document.getElementById('sum-total-net').textContent = fmtMoney(totalNet);
    document.getElementById('sum-emp-count').textContent = _payRows.length;
    document.getElementById('sum-no-salary').textContent = 0;
    document.getElementById('sum-finalized').textContent = `${finalized}/${_payRows.length}`;
    document.getElementById('pay-summary-cards').style.display = '';

    tbody.innerHTML = _payRows.map((r, i) => {
        const lateMin = parseInt(r.late_minutes || 0);
        const lateH = Math.floor(lateMin / 60);
        const lateLabel = lateMin > 0 ? (lateH > 0 ? `${lateH}h ${lateMin % 60}m` : `${lateMin}m`) : '—';
        return `<tr>
          <td>${escHtml(r.name)}</td>
          <td><span class="badge bg-secondary">${escHtml(r.em_code)}</span></td>
          <td style="font-size:12px">${escHtml(r.salary_type || '—')}</td>
          <td>${fmtMoney(r.basic)}</td>
          <td>${fmtMoney(r.allowance)}</td>
          <td>${fmtMoney(r.deduction)}</td>
          <td class="fw-bold text-success">${fmtMoney(r.net_salary)}</td>
          <td><span class="badge ${parseInt(r.absent_days || 0) > 0 ? 'bg-danger' : 'bg-success'}">${fmtWorkedHours(r.total_work_hours || 0)}</span></td>
          <td>${parseFloat(r.ot_hours || 0) > 0 ? `<span class="badge bg-warning text-dark">${parseFloat(r.ot_hours).toFixed(1)}h</span>` : '<span class="text-muted">—</span>'}</td>
          <td>${lateMin > 0 ? `<span class="badge bg-danger">${lateLabel}</span>` : '<span class="text-muted">—</span>'}</td>
          <td>${r.finalized ? '<span class="badge bg-success">Finalized</span>' : `<span class="badge bg-info text-dark">${escHtml(r.status || 'Generated')}</span>`}</td>
          <td>
            <div class="d-flex gap-1">
              <button class="btn btn-sm btn-outline-secondary" data-view-row="${i}" title="View / Print"><i class="bi bi-eye"></i></button>
              ${r.finalized ? '' : `<button class="btn btn-sm btn-outline-success" data-finalize-pay="${r.pay_id}" title="Finalize"><i class="bi bi-lock"></i></button>`}
              <button class="btn btn-sm btn-outline-danger" data-delete-pay="${r.pay_id}" title="Delete"><i class="bi bi-trash"></i></button>
            </div>
          </td>
        </tr>`;
    }).join('');

    tbody.querySelectorAll('[data-view-row]').forEach(btn =>
        btn.addEventListener('click', () => openPayslipModal(parseInt(btn.dataset.viewRow))));
    tbody.querySelectorAll('[data-finalize-pay]').forEach(btn =>
        btn.addEventListener('click', () => finalizeGeneratedPayroll(btn.dataset.finalizePay)));
    tbody.querySelectorAll('[data-delete-pay]').forEach(btn =>
        btn.addEventListener('click', () => deleteGeneratedPayroll(btn.dataset.deletePay)));
};

async function previewPayroll(employeeType = 'AGENCY') {
    const fromEl = employeeType === 'AGENCY' ? 'pay-from' : 'gp-from';
    const toEl = employeeType === 'AGENCY' ? 'pay-to' : 'gp-to';
    const empEl = employeeType === 'AGENCY' ? 'pay-employee' : 'gp-employee';
    const from = document.getElementById(fromEl).value;
    const to = document.getElementById(toEl).value;
    const empId = document.getElementById(empEl)?.value || '';
    const tbody = document.getElementById('generatePayrollTbody');
    const title = document.getElementById('generatePayrollTitle');
    const summary = document.getElementById('generatePayrollSummary');
    const confirmBtn = document.getElementById('btn-confirm-generate-payroll');
    const employeeLabel = document.getElementById(empEl)?.selectedOptions?.[0]?.textContent?.trim() || '';
    const previewScope = empId
        ? employeeLabel
        : (employeeType === 'AGENCY' ? 'all agency employees' : 'all guards');

    title.textContent = `${employeeType === 'AGENCY' ? 'Agency' : 'Guard'} Payroll Preview`;
    summary.textContent = 'Loading preview...';
    tbody.innerHTML = '<tr><td colspan="8" class="text-center py-4 text-muted">Loading preview...</td></tr>';
    confirmBtn.disabled = true;
    openModal('generatePayrollModal');

    const data = await api('/api/payroll.php', { action: 'auto_list', from, to, employee_type: employeeType, emp_id: empId });
    if (!data?.success) {
        tbody.innerHTML = `<tr><td colspan="8" class="text-center py-4 text-danger">${escHtml(data?.message || 'Failed to load preview')}</td></tr>`;
        return;
    }

    _previewRows = (data.rows || []).filter(row => !row.generated);
    _previewContext = { employeeType, from, to, empId };

    if (!_previewRows.length) {
        summary.textContent = 'Everything in this period is already generated, or no payable rows are available.';
        tbody.innerHTML = '<tr><td colspan="8" class="text-center py-4 text-muted">No new payroll rows to generate.</td></tr>';
        return;
    }

    const totalNet = _previewRows.reduce((sum, row) => sum + parseFloat(row.net_salary || 0), 0);
    summary.textContent = `${_previewRows.length} row(s) ready to generate for ${previewScope} from ${_formatPeriodLabel(from, to)}. Estimated total net pay: ${fmtMoney(totalNet)}.`;
    tbody.innerHTML = _previewRows.map(row => {
        const lateMin = parseInt(row.late_minutes || 0);
        const lateH = Math.floor(lateMin / 60);
        const lateLabel = lateMin > 0 ? (lateH > 0 ? `${lateH}h ${lateMin % 60}m` : `${lateMin}m`) : '—';
        const scopeLabel = employeeType === 'GUARD'
            ? [row.company_name, row.post_location].filter(Boolean).join(' / ') || row.shift_name || '—'
            : row.shift_name || row.salary_type || '—';
        return `<tr>
          <td>${escHtml(row.name)}</td>
          <td><span class="badge bg-secondary">${escHtml(row.em_code)}</span></td>
          <td>${escHtml(scopeLabel)}</td>
          <td>${fmtWorkedHours(row.total_work_hours || 0)}</td>
          <td>${lateLabel}</td>
          <td>${parseFloat(row.ot_hours || 0).toFixed(2)}h${(parseFloat(row.holiday_pay || 0) > 0 || parseFloat(row.night_pay || 0) > 0) ? ` / H:${fmtMoney(row.holiday_pay || 0)} / N:${fmtMoney(row.night_pay || 0)}` : ''}</td>
          <td class="fw-semibold">${fmtMoney(row.net_salary)}</td>
          <td><span class="badge bg-info text-dark">Ready</span></td>
        </tr>`;
    }).join('');
    confirmBtn.disabled = false;
}

async function generatePreviewedPayroll() {
    if (!_previewContext) return;
    const res = await apiPost('/api/payroll.php?action=generate_batch', {
        from: _previewContext.from,
        to: _previewContext.to,
        emp_id: _previewContext.empId,
        employee_type: _previewContext.employeeType,
    });
    if (!res?.success) {
        showToast(res?.message || 'Payroll generation failed', 'error');
        return;
    }
    showToast(res.message || 'Payroll generated');
    closeModal('generatePayrollModal');
    if (_previewContext.employeeType === 'AGENCY') loadPayroll();
    else if (typeof loadGuardPayroll === 'function') loadGuardPayroll();
    else if (typeof loadGuardHistory === 'function') loadGuardHistory();
}

async function finalizeGeneratedPayroll(payId) {
    const res = await apiPost('/api/payroll.php?action=finalize_saved', { pay_id: payId });
    if (res?.success) {
        showToast('Payroll finalized');
        loadPayroll();
    } else {
        showToast(res?.message || 'Unable to finalize payroll', 'error');
    }
}

async function deleteGeneratedPayroll(payId) {
    if (!await confirmDelete('Delete this generated payroll?')) return;
    const res = await apiPost('/api/payroll.php?action=delete', { pay_id: payId });
    if (res?.success) {
        showToast('Generated payroll deleted');
        loadPayroll();
    } else {
        showToast(res?.message || 'Unable to delete payroll', 'error');
    }
}

window.setPayrollPreviewRows = function (rows) {
    _payRows = Array.isArray(rows) ? rows.map(_normalizePayrollRow) : [];
};

/* ─── Guard Payroll ─── */
document.getElementById('tab-pay-guard').addEventListener('shown.bs.tab', () => {
  loadGuardPayrollBatches();
  if (typeof loadGuardSetup === 'function') loadGuardSetup();
});

/* ─── Agency Payroll ─── */
document.getElementById('tab-pay-agency').addEventListener('shown.bs.tab', () => {
  loadAgencyPayrollBatches();
});

async function loadGuardPayrollBatches() {
  const tbody = document.getElementById('gp-batches-tbody');
  tbody.innerHTML = `<tr><td colspan="8" class="text-center py-4 text-muted">
    <span class="spinner-border spinner-border-sm me-2"></span>Loading batches…</td></tr>`;

  const data = await api('/api/payroll_enterprise.php', { action: 'batch_list', employee_type: 'GUARD' });
  if (!data?.success) {
    tbody.innerHTML = `<tr><td colspan="8" class="text-center py-4 text-danger">Failed to load batches</td></tr>`;
    return;
  }

  const rows = data.rows || [];
  if (!rows.length) {
    tbody.innerHTML = `<tr><td colspan="8" class="text-center py-4 text-muted">No payroll batches found</td></tr>`;
    return;
  }

  tbody.innerHTML = rows.map(row => {
    const statusBadge = epStatusBadge(row.status);
    const employeeCount = parseInt(row.employee_count || 0);
    const totalNet = parseFloat(row.total_net || 0);
    return `<tr>
      <td><span class="badge bg-secondary">${escHtml(row.batch_code)}</span></td>
      <td>${escHtml(row.batch_name || '—')}</td>
      <td>${fmtDate(row.cutoff_start)} to ${fmtDate(row.cutoff_end)}</td>
      <td><span class="badge bg-info">${escHtml(row.schedule_type)}</span></td>
      <td>${employeeCount}</td>
      <td class="fw-bold text-success">${fmtMoney(totalNet)}</td>
      <td>${statusBadge}</td>
      <td>
        <div class="d-flex gap-1">
          <button class="btn btn-sm btn-outline-primary" onclick="viewGuardBatchDetails(${row.id})">
            <i class="bi bi-eye"></i>
          </button>
          ${row.status === 'Draft' ? `
            <button class="btn btn-sm btn-outline-success" onclick="processGuardBatch(${row.id})" title="Process this guard payroll batch and create payroll records for approval">
              <i class="bi bi-play"></i>
            </button>
          ` : ''}
          ${row.status !== 'Released' ? `
            <button class="btn btn-sm btn-outline-danger" onclick="deleteGuardBatch(${row.id})" title="Delete this guard payroll batch and all related payroll records">
              <i class="bi bi-trash"></i>
            </button>
          ` : ''}
        </div>
      </td>
    </tr>`;
  }).join('');

  // Update summary cards
  const draft = rows.filter(r => r.status === 'Draft').length;
  const approval = rows.filter(r => r.status === 'For Approval').length;
  const released = rows.filter(r => r.status === 'Released').length;
  const totalGuards = data.total_employees || 0;

  document.getElementById('gp-sum-draft').textContent = draft;
  document.getElementById('gp-sum-approval').textContent = approval;
  document.getElementById('gp-sum-released').textContent = released;
  document.getElementById('gp-sum-guards').textContent = totalGuards;
}

function showCreateGuardBatchModal() {
  // Set default dates for semi-monthly
  const now = new Date();
  const currentMonth = now.getMonth();
  const currentYear = now.getFullYear();

  // First half: 1st to 15th
  const start1 = new Date(currentYear, currentMonth, 1);
  const end1 = new Date(currentYear, currentMonth, 15);

  // Second half: 16th to end of month
  const start2 = new Date(currentYear, currentMonth, 16);
  const end2 = new Date(currentYear, currentMonth + 1, 0);

  // Default to first half if today is before 16th, second half otherwise
  const useFirstHalf = now.getDate() <= 15;
  const defaultStart = useFirstHalf ? start1 : start2;
  const defaultEnd = useFirstHalf ? end1 : end2;

  document.getElementById('gb-cutoff-start').value = defaultStart.toISOString().slice(0, 10);
  document.getElementById('gb-cutoff-end').value = defaultEnd.toISOString().slice(0, 10);
  document.getElementById('gb-pay-date').value = '';
  document.getElementById('gb-schedule-type').value = 'SEMI_MONTHLY';
  document.getElementById('gb-batch-name').value = '';
  document.getElementById('gb-remarks').value = '';

  openModal('guardBatchModal');
}

async function createGuardBatch() {
  const payload = {
    cutoff_start: document.getElementById('gb-cutoff-start').value,
    cutoff_end: document.getElementById('gb-cutoff-end').value,
    pay_date: document.getElementById('gb-pay-date').value || null,
    schedule_type: document.getElementById('gb-schedule-type').value,
    batch_name: document.getElementById('gb-batch-name').value.trim() || null,
    remarks: document.getElementById('gb-remarks').value.trim() || null,
    employee_type: 'GUARD'
  };

  if (!payload.cutoff_start || !payload.cutoff_end) {
    showToast('Cutoff dates are required', 'error');
    return;
  }

  const res = await apiPost('/api/payroll_enterprise.php?action=batch_create', payload);
  if (res?.success) {
    showToast('Guard payroll batch created');
    closeModal('guardBatchModal');
    loadGuardPayrollBatches();
  } else {
    showToast(res?.message || 'Failed to create batch', 'error');
  }
}

async function viewGuardBatchDetails(batchId) {
  const content = document.getElementById('gb-details-content');
  const actions = document.getElementById('gb-details-actions');

  content.innerHTML = '<div class="text-center py-4"><span class="spinner-border spinner-border-sm me-2"></span>Loading batch details…</div>';
  actions.innerHTML = '';

  const data = await api('/api/payroll_enterprise.php', { action: 'batch_details', batch_id: batchId });
  if (!data?.success) {
    content.innerHTML = '<div class="alert alert-danger">Failed to load batch details</div>';
    return;
  }

  const batch = data.data.batch;
  const records = data.data.records || [];
  const noEmployees = parseInt(batch.employee_count || 0, 10) === 0;
  const noEmployeeWarning = noEmployees && batch.status !== 'Draft'
    ? `<div class="alert alert-warning">This batch has no employees assigned yet. Processing will fail until the batch filters match active staff.</div>`
    : '';

  content.innerHTML = `
    <div class="row g-3 mb-3">
      <div class="col-md-6">
        <strong>Batch Code:</strong> ${escHtml(batch.batch_code)}
      </div>
      <div class="col-md-6">
        <strong>Status:</strong> ${epStatusBadge(batch.status)}
      </div>
      <div class="col-md-6">
        <strong>Period:</strong> ${fmtDate(batch.cutoff_start)} to ${fmtDate(batch.cutoff_end)}
      </div>
      <div class="col-md-6">
        <strong>Pay Date:</strong> ${batch.pay_date ? fmtDate(batch.pay_date) : '—'}
      </div>
      <div class="col-md-6">
        <strong>Schedule:</strong> ${escHtml(batch.schedule_type)}
      </div>
      <div class="col-md-6">
        <strong>Employees:</strong> ${batch.employee_count}
      </div>
      <div class="col-md-6">
        <strong>Total Gross:</strong> ${epMoney(batch.total_gross)}
      </div>
      <div class="col-md-6">
        <strong>Total Net:</strong> ${epMoney(batch.total_net)}
      </div>
    </div>
    ${noEmployeeWarning}

    <h6>Payroll Records</h6>
    <div class="table-responsive">
      <table class="table table-sm table-hover">
        <thead>
          <tr>
            <th>Guard</th>
            <th>Code</th>
            <th>Total Hours Worked</th>
            <th>Basic Pay</th>
            <th>Deductions</th>
            <th>Net Pay</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          ${records.map(record => `
            <tr>
              <td>${escHtml(record.employee_name)}</td>
              <td><span class="badge bg-secondary">${escHtml(record.em_code)}</span></td>
              <td>${fmtWorkedHours(record.total_work_hours || 0)}</td>
              <td>${fmtMoney(record.basic_pay)}</td>
              <td>${fmtMoney(record.total_deductions)}</td>
              <td class="fw-bold text-success">${fmtMoney(record.net_pay)}</td>
              <td>${epStatusBadge(record.status)}</td>
            </tr>
          `).join('')}
        </tbody>
      </table>
    </div>
  `;

  // Actions based on status
  let actionButtons = '';
  if (batch.status === 'Draft' && !noEmployees) {
    actionButtons = `
      <button class="btn btn-success btn-sm" onclick="processGuardBatch(${batchId})" title="Process this guard payroll batch and create payroll records for approval">
        <i class="bi bi-play me-1"></i>Process Batch
      </button>
    `;
  } else if (batch.status === 'For Approval') {
    actionButtons = `
      <button class="btn btn-primary btn-sm" onclick="approveGuardBatch(${batchId})">
        <i class="bi bi-check2-circle me-1"></i>Approve Batch
      </button>
    `;
  } else if (batch.status === 'Approved') {
    actionButtons = `
      <button class="btn btn-success btn-sm" onclick="releaseGuardBatch(${batchId})">
        <i class="bi bi-send me-1"></i>Release Batch
      </button>
    `;
  } else if (batch.status === 'Released') {
    const batchFinalized = records.every(r => parseInt(r.legacy_pay_id || 0, 10) > 0);
    actionButtons = `
      <button class="btn btn-success btn-sm" ${batchFinalized ? 'disabled title="Batch already finalized"' : `onclick="finalizeGuardBatch(${batchId})" title="Finalize all payroll records in this batch"`}>
        <i class="bi bi-lock-fill me-1"></i>${batchFinalized ? 'Finalized' : 'Finalize All'}
      </button>
    `;
  }

  if (batch.status !== 'Released') {
    actionButtons += `
      <button class="btn btn-outline-danger btn-sm ms-2" onclick="deleteGuardBatch(${batchId})" title="Delete this payroll batch and all related payroll records">
        <i class="bi bi-trash me-1"></i>Delete Batch
      </button>
    `;
  }

  actions.innerHTML = actionButtons;

  openModal('guardBatchDetailsModal');
}

async function processGuardBatch(batchId) {
  const res = await apiPost('/api/payroll_enterprise.php?action=batch_process', { batch_id: batchId });
  if (res?.success) {
    showToast('Batch processed successfully');
    closeModal('guardBatchDetailsModal');
    loadGuardPayrollBatches();
  } else {
    showToast(res?.message || 'Failed to process batch', 'error');
  }
}

async function releaseGuardBatch(batchId) {
  const res = await apiPost('/api/payroll_enterprise.php?action=batch_transition', {
    batch_id: batchId,
    to_status: 'Released'
  });
  if (res?.success) {
    showToast('Batch released successfully');
    closeModal('guardBatchDetailsModal');
    loadGuardPayrollBatches();
  } else {
    showToast(res?.message || 'Failed to release batch', 'error');
  }
}

async function finalizeGuardBatch(batchId) {
  const res = await apiPost('/api/payroll_enterprise.php?action=batch_finalize', { batch_id: batchId });
  if (res?.success) {
    showToast('Guard payroll batch finalized');
    closeModal('guardBatchDetailsModal');
    loadGuardPayrollBatches();
    if (typeof loadGuardPayrollHistory === 'function') loadGuardPayrollHistory();
  } else {
    showToast(res?.message || 'Failed to finalize batch', 'error');
  }
}

async function approveGuardBatch(batchId) {
  const res = await apiPost('/api/payroll_enterprise.php?action=batch_transition', {
    batch_id: batchId,
    to_status: 'Approved'
  });
  if (res?.success) {
    showToast('Batch approved successfully');
    closeModal('guardBatchDetailsModal');
    loadGuardPayrollBatches();
  } else {
    showToast(res?.message || 'Failed to approve batch', 'error');
  }
}

async function deleteGuardBatch(batchId) {
  if (!await confirmDelete('Delete this payroll batch?')) return;
  const res = await apiPost('/api/payroll_enterprise.php?action=batch_delete', { batch_id: batchId });
  if (res?.success) {
    showToast('Batch deleted');
    loadGuardPayrollBatches();
  } else {
    showToast(res?.message || 'Failed to delete batch', 'error');
  }
}

async function viewGuardPayslip(recordId) {
  const res = await api('/api/payroll_enterprise.php', { action: 'payslip', record_id: recordId });
  if (!res?.success) {
    showToast(res?.message || 'Failed to load payslip', 'error');
    return;
  }

  const batch = res.data.batch || {};
  const record = res.data.record || {};
  record._isHistory = true;
  _currentPayslip = record;
  const body = document.getElementById('ps-body');
  const title = document.getElementById('ps-emp-name');
  title.textContent = record.employee_name || 'Guard';

  const rows = [
    ['Batch Code', batch.batch_code || '—'],
    ['Payroll Period', `${fmtDate(batch.cutoff_start)} to ${fmtDate(batch.cutoff_end)}`],
    ['Pay Date', batch.pay_date ? fmtDate(batch.pay_date) : '—'],
    ['Guard Daily Rate', fmtMoney(record.daily_rate || record.basic_pay || 0)],
    ['Total Hours Worked', fmtWorkedHours(record.total_work_hours || 0)],
    ['Gross Pay', fmtMoney(record.gross_pay)],
    ['Total Deductions', fmtMoney(record.total_deductions)],
    ['Net Pay', `<strong class="text-success fs-5">${fmtMoney(record.net_pay)}</strong>`],
  ];

  body.innerHTML = `
    <table class="table table-sm mb-0">
      ${rows.map(([label, value]) => `
        <tr>
          <td style="width:55%;color:var(--text-muted,#888);font-size:13px">${label}</td>
          <td style="font-size:13px">${value}</td>
        </tr>`).join('')}
    </table>
  `;
  const finalizeBtn = document.getElementById('btn-finalize-payslip');
  const printBtn = document.getElementById('btn-print-payslip');
  if (finalizeBtn) {
      finalizeBtn.style.display = 'none';
      finalizeBtn.onclick = null;
  }
  if (printBtn) {
      printBtn.style.display = '';
      printBtn.onclick = () => printPayslip(record);
  }
  openModal('payslipModal');
}

async function loadGuardPayrollHistory() {
  const from = document.getElementById('gp-history-from').value;
  const to = document.getElementById('gp-history-to').value;
  const clientId = document.getElementById('gp-history-client').value;
  const empId = document.getElementById('gp-history-employee').value;

  const tbody = document.getElementById('gp-history-tbody');
  tbody.innerHTML = `<tr><td colspan="8" class="text-center py-4 text-muted">
    <span class="spinner-border spinner-border-sm me-2"></span>Loading history…</td></tr>`;

  const data = await api('/api/payroll_enterprise.php', {
    action: 'payroll_history',
    from: from || null,
    to: to || null,
    client_id: clientId || null,
    emp_id: empId || null,
    employee_type: 'GUARD'
  });

  if (!data?.success) {
    updatePayrollHistorySummary('gp', []);
    tbody.innerHTML = `<tr><td colspan="8" class="text-center py-4 text-danger">Failed to load history</td></tr>`;
    return;
  }

  const rows = data.rows || [];
  updatePayrollHistorySummary('gp', rows);
  if (!rows.length) {
    tbody.innerHTML = `<tr><td colspan="8" class="text-center py-4 text-muted">No payroll history found</td></tr>`;
    return;
  }

  tbody.innerHTML = rows.map(row => `
      <tr>
        <td>${escHtml(row.employee_name)}</td>
        <td><span class="badge bg-secondary">${escHtml(row.em_code)}</span></td>
        <td><span class="badge bg-secondary">${escHtml(row.batch_code)}</span></td>
        <td>${fmtDate(row.cutoff_start)} to ${fmtDate(row.cutoff_end)}</td>
        <td>${fmtWorkedHours(row.total_work_hours || 0)}</td>
        <td class="fw-bold text-success">${fmtMoney(row.net_pay)}</td>
        <td><span class="badge bg-success">Finalized</span></td>
        <td>
          <button class="btn btn-sm btn-success" onclick="viewGuardPayslip(${row.id})" title="View finalized payslip">
            <i class="bi bi-lock-fill"></i>
          </button>
        </td>
      </tr>
    `).join('');
}

// Wire guard batch modal buttons
document.getElementById('btn-create-guard-batch')?.addEventListener('click', createGuardBatch);

// Wire history filter
document.getElementById('gp-history-from')?.addEventListener('change', loadGuardPayrollHistory);
document.getElementById('gp-history-to')?.addEventListener('change', loadGuardPayrollHistory);
document.getElementById('gp-history-client')?.addEventListener('change', loadGuardPayrollHistory);
document.getElementById('gp-history-employee')?.addEventListener('change', loadGuardPayrollHistory);

// Populate guard employee dropdown for history
api('/api/employee.php', { action: 'list', status: 'ACTIVE', employee_type: 'GUARD' }).then(data => {
  const sel = document.getElementById('gp-history-employee');
  if (!sel || !data?.success) return;
  sel.innerHTML = '<option value="">All Guards</option>';
  data.rows.forEach(row => {
    sel.innerHTML += `<option value="${row.em_id}">${escHtml(row.first_name + ' ' + row.last_name)} (${escHtml(row.em_code)})</option>`;
  });
});

// Populate guard client dropdown for history
api('/api/employee.php', { action: 'client_list' }).then(data => {
  const sel = document.getElementById('gp-history-client');
  if (!sel || !data?.success) return;
  sel.innerHTML = '<option value="">All Clients</option>';
  data.rows.forEach(row => {
    sel.innerHTML += `<option value="${row.id}">${escHtml(row.company_name)}</option>`;
  });
});

// ─────────────────────────────────────────────
// AGENCY PAYROLL BATCH FUNCTIONS
// ─────────────────────────────────────────────

async function loadAgencyPayrollBatches() {
  const tbody = document.getElementById('ap-batches-tbody');
  tbody.innerHTML = `<tr><td colspan="8" class="text-center py-4 text-muted">
    <span class="spinner-border spinner-border-sm me-2"></span>Loading batches…</td></tr>`;

  const data = await api('/api/payroll_enterprise.php', { action: 'batch_list', employee_type: 'AGENCY' });
  if (!data?.success) {
    tbody.innerHTML = `<tr><td colspan="8" class="text-center py-4 text-danger">Failed to load batches</td></tr>`;
    return;
  }

  const rows = data.rows || [];
  if (!rows.length) {
    tbody.innerHTML = `<tr><td colspan="8" class="text-center py-4 text-muted">No payroll batches found</td></tr>`;
    return;
  }

  tbody.innerHTML = rows.map(row => {
    const statusBadge = epStatusBadge(row.status);
    const employeeCount = parseInt(row.employee_count || 0);
    const totalNet = parseFloat(row.total_net || 0);
    return `<tr>
      <td><span class="badge bg-secondary">${escHtml(row.batch_code)}</span></td>
      <td>${escHtml(row.batch_name || '—')}</td>
      <td>${fmtDate(row.cutoff_start)} to ${fmtDate(row.cutoff_end)}</td>
      <td><span class="badge bg-info">${escHtml(row.schedule_type)}</span></td>
      <td>${employeeCount}</td>
      <td class="fw-bold text-success">${fmtMoney(totalNet)}</td>
      <td>${statusBadge}</td>
      <td>
        <div class="d-flex gap-1">
          <button class="btn btn-sm btn-outline-primary" onclick="viewAgencyBatchDetails(${row.id})">
            <i class="bi bi-eye"></i>
          </button>
          ${row.status === 'Draft' ? `
            <button class="btn btn-sm btn-outline-success" onclick="processAgencyBatch(${row.id})" title="Process this payroll batch and create payroll records for approval">
              <i class="bi bi-play"></i>
            </button>
          ` : ''}
          ${row.status !== 'Released' ? `
            <button class="btn btn-sm btn-outline-danger" onclick="deleteAgencyBatch(${row.id})" title="Delete this payroll batch and all related payroll records">
              <i class="bi bi-trash"></i>
            </button>
          ` : ''}
        </div>
      </td>
    </tr>`;
  }).join('');

  // Update summary cards
  const draft = rows.filter(r => r.status === 'Draft').length;
  const approval = rows.filter(r => r.status === 'For Approval').length;
  const released = rows.filter(r => r.status === 'Released').length;
  const totalAgency = data.total_employees || 0;

  document.getElementById('ap-sum-draft').textContent = draft;
  document.getElementById('ap-sum-approval').textContent = approval;
  document.getElementById('ap-sum-released').textContent = released;
  document.getElementById('ap-sum-staff').textContent = totalAgency;
}

async function createAgencyBatch() {
  const payload = {
    cutoff_start: document.getElementById('ab-cutoff-start').value,
    cutoff_end: document.getElementById('ab-cutoff-end').value,
    pay_date: document.getElementById('ab-pay-date').value || null,
    schedule_type: document.getElementById('ab-schedule-type').value,
    batch_name: document.getElementById('ab-batch-name').value.trim() || null,
    remarks: document.getElementById('ab-remarks').value.trim() || null,
    employee_type: 'AGENCY'
  };

  if (!payload.cutoff_start || !payload.cutoff_end) {
    showToast('Cutoff dates are required', 'error');
    return;
  }

  const res = await apiPost('/api/payroll_enterprise.php?action=batch_create', payload);
  if (res?.success) {
    showToast('Agency payroll batch created');
    closeModal('agencyBatchModal');
    loadAgencyPayrollBatches();
  } else {
    showToast(res?.message || 'Failed to create batch', 'error');
  }
}

async function viewAgencyBatchDetails(batchId) {
  const content = document.getElementById('ab-details-content');
  const actions = document.getElementById('ab-details-actions');

  content.innerHTML = '<div class="text-center py-4"><span class="spinner-border spinner-border-sm me-2"></span>Loading batch details…</div>';
  actions.innerHTML = '';

  const data = await api('/api/payroll_enterprise.php', { action: 'batch_details', batch_id: batchId });
  if (!data?.success) {
    content.innerHTML = '<div class="alert alert-danger">Failed to load batch details</div>';
    return;
  }

  const batch = data.data.batch;
  const records = data.data.records || [];
  const noEmployees = parseInt(batch.employee_count || 0, 10) === 0;
  const noEmployeeWarning = noEmployees && batch.status !== 'Draft'
    ? `<div class="alert alert-warning">This batch has no employees assigned yet. Processing will fail until the batch filters match active staff.</div>`
    : '';

  content.innerHTML = `
    <div class="row g-3 mb-3">
      <div class="col-md-6">
        <strong>Batch Code:</strong> ${escHtml(batch.batch_code)}
      </div>
      <div class="col-md-6">
        <strong>Status:</strong> ${epStatusBadge(batch.status)}
      </div>
      <div class="col-md-6">
        <strong>Period:</strong> ${fmtDate(batch.cutoff_start)} to ${fmtDate(batch.cutoff_end)}
      </div>
      <div class="col-md-6">
        <strong>Pay Date:</strong> ${batch.pay_date ? fmtDate(batch.pay_date) : '—'}
      </div>
      <div class="col-md-6">
        <strong>Schedule:</strong> ${escHtml(batch.schedule_type)}
      </div>
      <div class="col-md-6">
        <strong>Employees:</strong> ${batch.employee_count}
      </div>
      <div class="col-md-6">
        <strong>Total Gross:</strong> ${epMoney(batch.total_gross)}
      </div>
      <div class="col-md-6">
        <strong>Total Net:</strong> ${epMoney(batch.total_net)}
      </div>
    </div>
    ${noEmployeeWarning}

    <h6>Payroll Records</h6>
    <div class="table-responsive">
      <table class="table table-sm table-hover">
        <thead>
          <tr>
            <th>Employee</th>
            <th>Code</th>
            <th>Total Hours Worked</th>
            <th>Basic Pay</th>
            <th>Deductions</th>
            <th>Net Pay</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          ${records.map(record => `
            <tr>
              <td>${escHtml(record.employee_name)}</td>
              <td><span class="badge bg-secondary">${escHtml(record.em_code)}</span></td>
              <td>${fmtWorkedHours(record.total_work_hours || 0)}</td>
              <td>${fmtMoney(record.basic_pay)}</td>
              <td>${fmtMoney(record.total_deductions)}</td>
              <td class="fw-bold text-success">${fmtMoney(record.net_pay)}</td>
              <td>${epStatusBadge(record.status)}</td>
            </tr>
          `).join('')}
        </tbody>
      </table>
    </div>
  `;

  // Actions based on status
  let actionButtons = '';
  if (batch.status === 'Draft' && !noEmployees) {
    actionButtons = `
      <button class="btn btn-success btn-sm" onclick="processAgencyBatch(${batchId})" title="Process this payroll batch and create payroll records for approval">
        <i class="bi bi-play me-1"></i>Process Batch
      </button>
    `;
  } else if (batch.status === 'For Approval') {
    actionButtons = `
      <button class="btn btn-primary btn-sm" onclick="approveAgencyBatch(${batchId})">
        <i class="bi bi-check2-circle me-1"></i>Approve Batch
      </button>
    `;
  } else if (batch.status === 'Approved') {
    actionButtons = `
      <button class="btn btn-success btn-sm" onclick="releaseAgencyBatch(${batchId})">
        <i class="bi bi-send me-1"></i>Release Batch
      </button>
    `;
  } else if (batch.status === 'Released') {
    const batchFinalized = records.every(r => parseInt(r.legacy_pay_id || 0, 10) > 0);
    actionButtons = `
      <button class="btn btn-success btn-sm" ${batchFinalized ? 'disabled title="Batch already finalized"' : `onclick="finalizeAgencyBatch(${batchId})" title="Finalize all payroll records in this batch"`}>
        <i class="bi bi-lock-fill me-1"></i>${batchFinalized ? 'Finalized' : 'Finalize All'}
      </button>
    `;
  }

  if (batch.status !== 'Released') {
    actionButtons += `
      <button class="btn btn-outline-danger btn-sm ms-2" onclick="deleteAgencyBatch(${batchId})" title="Delete this payroll batch and all related payroll records">
        <i class="bi bi-trash me-1"></i>Delete Batch
      </button>
    `;
  }

  actions.innerHTML = actionButtons;

  openModal('agencyBatchDetailsModal');
}

async function processAgencyBatch(batchId) {
  const res = await apiPost('/api/payroll_enterprise.php?action=batch_process', { batch_id: batchId });
  if (res?.success) {
    showToast('Batch processed successfully');
    closeModal('agencyBatchDetailsModal');
    loadAgencyPayrollBatches();
  } else {
    showToast(res?.message || 'Failed to process batch', 'error');
  }
}

async function approveAgencyBatch(batchId) {
  const res = await apiPost('/api/payroll_enterprise.php?action=batch_transition', {
    batch_id: batchId,
    to_status: 'Approved'
  });
  if (res?.success) {
    showToast('Batch approved successfully');
    closeModal('agencyBatchDetailsModal');
    loadAgencyPayrollBatches();
  } else {
    showToast(res?.message || 'Failed to approve batch', 'error');
  }
}

async function releaseAgencyBatch(batchId) {
  const res = await apiPost('/api/payroll_enterprise.php?action=batch_transition', {
    batch_id: batchId,
    to_status: 'Released'
  });
  if (res?.success) {
    showToast('Batch released successfully');
    closeModal('agencyBatchDetailsModal');
    loadAgencyPayrollBatches();
  } else {
    showToast(res?.message || 'Failed to release batch', 'error');
  }
}

async function finalizeAgencyBatch(batchId) {
  const res = await apiPost('/api/payroll_enterprise.php?action=batch_finalize', { batch_id: batchId });
  if (res?.success) {
    showToast('Agency payroll batch finalized');
    closeModal('agencyBatchDetailsModal');
    loadAgencyPayrollBatches();
    if (typeof loadAgencyPayrollHistory === 'function') loadAgencyPayrollHistory();
  } else {
    showToast(res?.message || 'Failed to finalize batch', 'error');
  }
}

async function deleteAgencyBatch(batchId) {
  if (!await confirmDelete('Delete this payroll batch?')) return;
  const res = await apiPost('/api/payroll_enterprise.php?action=batch_delete', { batch_id: batchId });
  if (res?.success) {
    showToast('Batch deleted');
    loadAgencyPayrollBatches();
  } else {
    showToast(res?.message || 'Failed to delete batch', 'error');
  }
}

async function viewAgencyPayslip(recordId) {
  const res = await api('/api/payroll_enterprise.php', { action: 'payslip', record_id: recordId });
  if (!res?.success) {
    showToast(res?.message || 'Failed to load payslip', 'error');
    return;
  }

  const batch = res.data.batch || {};
  const record = res.data.record || {};
  record._isHistory = true;
  _currentPayslip = record;
  const body = document.getElementById('ps-body');
  const title = document.getElementById('ps-emp-name');
  const printBtn = document.getElementById('btn-print-payslip');
  title.textContent = record.employee_name || 'Employee';

  const rows = [
    ['Batch Code', batch.batch_code || '—'],
    ['Payroll Period', `${fmtDate(batch.cutoff_start)} to ${fmtDate(batch.cutoff_end)}`],
    ['Pay Date', batch.pay_date ? fmtDate(batch.pay_date) : '—'],
    ['Total Hours Worked', fmtWorkedHours(record.total_work_hours || 0)],
    ['Basic Pay', fmtMoney(record.basic_pay || 0)],
    ['Total Deductions', fmtMoney(record.total_deductions)],
    ['Net Pay', `<strong class="text-success fs-5">${fmtMoney(record.net_pay)}</strong>`],
  ];

  body.innerHTML = `
    <table class="table table-sm mb-0">
      ${rows.map(([label, value]) => `
        <tr>
          <td style="width:55%;color:var(--text-muted,#888);font-size:13px">${label}</td>
          <td style="font-size:13px">${value}</td>
        </tr>`).join('')}
    </table>
  `;
  const finalizeBtn = document.getElementById('btn-finalize-payslip');
  if (finalizeBtn) {
      finalizeBtn.style.display = 'none';
      finalizeBtn.onclick = null;
  }
  printBtn.style.display = '';
  printBtn.onclick = () => printPayslip(record);
  openModal('payslipModal');
}

async function loadAgencyPayrollHistory() {
  const from = document.getElementById('ap-history-from').value;
  const to = document.getElementById('ap-history-to').value;
  const empId = document.getElementById('ap-history-employee').value;

  const tbody = document.getElementById('ap-history-tbody');
  tbody.innerHTML = `<tr><td colspan="8" class="text-center py-4 text-muted">
    <span class="spinner-border spinner-border-sm me-2"></span>Loading history…</td></tr>`;

  const data = await api('/api/payroll_enterprise.php', {
    action: 'payroll_history',
    from: from || null,
    to: to || null,
    emp_id: empId || null,
    employee_type: 'AGENCY'
  });

  if (!data?.success) {
    updatePayrollHistorySummary('ap', []);
    tbody.innerHTML = `<tr><td colspan="8" class="text-center py-4 text-danger">Failed to load history</td></tr>`;
    return;
  }

  const rows = data.rows || [];
  updatePayrollHistorySummary('ap', rows);
  if (!rows.length) {
    tbody.innerHTML = `<tr><td colspan="8" class="text-center py-4 text-muted">No payroll history found</td></tr>`;
    return;
  }

  tbody.innerHTML = rows.map(row => `
      <tr>
        <td>${escHtml(row.employee_name)}</td>
        <td><span class="badge bg-secondary">${escHtml(row.em_code)}</span></td>
        <td><span class="badge bg-secondary">${escHtml(row.batch_code)}</span></td>
        <td>${fmtDate(row.cutoff_start)} to ${fmtDate(row.cutoff_end)}</td>
        <td>${fmtWorkedHours(row.total_work_hours || 0)}</td>
        <td class="fw-bold text-success">${fmtMoney(row.net_pay)}</td>
        <td><span class="badge bg-success">Finalized</span></td>
        <td>
          <button class="btn btn-sm btn-success" onclick="viewAgencyPayslip(${row.id})" title="View finalized payslip">
            <i class="bi bi-lock-fill"></i>
          </button>
        </td>
      </tr>
    `).join('');
}

function updatePayrollHistorySummary(prefix, rows) {
  const historyRows = Array.isArray(rows) ? rows : [];
  const totalNet = historyRows.reduce((sum, row) => sum + parseFloat(row.net_pay || 0), 0);
  const approved = historyRows.filter(row => row.batch_status === 'Approved').length;
  const released = historyRows.filter(row => row.batch_status === 'Released').length;

  const recordsEl = document.getElementById(`${prefix}-history-sum-records`);
  const netEl = document.getElementById(`${prefix}-history-sum-net`);
  const approvedEl = document.getElementById(`${prefix}-history-sum-approved`);
  const releasedEl = document.getElementById(`${prefix}-history-sum-released`);

  if (recordsEl) recordsEl.textContent = String(historyRows.length);
  if (netEl) netEl.textContent = fmtMoney(totalNet);
  if (approvedEl) approvedEl.textContent = String(approved);
  if (releasedEl) releasedEl.textContent = String(released);
}

// Wire agency batch modal buttons
document.getElementById('btn-create-agency-batch')?.addEventListener('click', createAgencyBatch);

// Show create agency batch modal
function showCreateAgencyBatchModal() {
  // Reset form
  document.getElementById('ab-cutoff-start').value = '';
  document.getElementById('ab-cutoff-end').value = '';
  document.getElementById('ab-pay-date').value = '';
  document.getElementById('ab-schedule-type').value = 'MONTHLY';
  document.getElementById('ab-batch-name').value = '';
  document.getElementById('ab-remarks').value = '';
  openModal('agencyBatchModal');
}

// Wire history filter
document.getElementById('ap-history-from')?.addEventListener('change', loadAgencyPayrollHistory);
document.getElementById('ap-history-to')?.addEventListener('change', loadAgencyPayrollHistory);
document.getElementById('ap-history-employee')?.addEventListener('change', loadAgencyPayrollHistory);

// Populate agency employee dropdown for history
api('/api/employee.php', { action: 'list', status: 'ACTIVE', employee_type: 'AGENCY' }).then(data => {
  const sel = document.getElementById('ap-history-employee');
  if (!sel || !data?.success) return;
  sel.innerHTML = '<option value="">All Employees</option>';
  data.rows.forEach(row => {
    sel.innerHTML += `<option value="${row.em_id}">${escHtml(row.first_name + ' ' + row.last_name)} (${escHtml(row.em_code)})</option>`;
  });
});
