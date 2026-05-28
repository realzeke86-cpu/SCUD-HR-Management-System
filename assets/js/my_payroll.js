const payrollConfig = window.__myPayrollConfig || { isAdmin: false, currentEmpId: 0 };
const isAdmin = payrollConfig.isAdmin === true;
const currentEmpId = Number(payrollConfig.currentEmpId) || 0;

async function loadPayrollRecords() {
  const month = document.getElementById('filter-month').value;
  const year = document.getElementById('filter-year').value;
  const empId = document.getElementById('filter-employee').value;
  const empType = document.getElementById('filter-type').value;
  const clientId = document.getElementById('filter-client')?.value || '';
  const tbody = document.getElementById('payroll-tbody');

  tbody.innerHTML = '<tr><td colspan="11" class="text-center py-4 text-muted"><span class="spinner-border spinner-border-sm me-2"></span>Loading...</td></tr>';

  const payload = {
    action: 'list',
    month,
    year,
    emp_id: empId,
    employee_type: empType,
    status: 'Finalized'
  };

  if (empType === 'GUARD' && clientId) {
    payload.client_id = clientId;
  }

  const d = await api('/api/payroll.php', payload);

  if (!d?.success) {
    tbody.innerHTML = '<tr><td colspan="11" class="text-center py-4 text-danger">Failed to load payroll records.</td></tr>';
    return;
  }

  const rows = d.rows || [];
  if (!rows.length) {
    tbody.innerHTML = '<tr><td colspan="11" class="text-center py-4 text-muted">No payroll records found for the selected period.</td></tr>';
    return;
  }

  const fmt = v => '₱' + parseFloat(v||0).toLocaleString('en-PH',{minimumFractionDigits:2});
  tbody.innerHTML = rows.map((r, idx) => `
    <tr>
      <td>${escHtml(r.name)}</td>
      <td><span class="badge bg-secondary">${escHtml(r.em_code)}</span></td>
      <td><span class="badge bg-info">${escHtml(r.employee_type || 'AGENCY')}</span></td>
      <td>${r.shift_name ? escHtml(r.shift_name) : '<span class="text-muted">—</span>'}</td>
      <td><small>${String(r.month).padStart(2,'0')}/${r.year}</small></td>
      <td>${fmt(r.basic)}</td>
      <td>${fmt(r.allowance)}</td>
      <td>${fmt(r.deduction)}</td>
      <td class="fw-semibold">${fmt(r.net_salary)}</td>
      <td><span class="badge bg-success">Finalized</span></td>
      <td>
        <button class="btn btn-sm btn-outline-secondary" onclick="viewPayslip(${idx})" data-row='${JSON.stringify(r).replace(/'/g, "&#39;")}' title="View">
          <i class="bi bi-eye"></i>
        </button>
      </td>
    </tr>
  `).join('');
}

async function loadMyPayroll() {
  const month = document.getElementById('filter-month').value;
  const year = document.getElementById('filter-year').value;
  const tbody = document.getElementById('payroll-tbody');

  tbody.innerHTML = '<tr><td colspan="9" class="text-center py-4 text-muted"><span class="spinner-border spinner-border-sm me-2"></span>Loading...</td></tr>';

  const d = await api('/api/payroll.php', {
    action: 'list',
    month,
    year,
    emp_id: currentEmpId,
    status: 'Finalized'
  });

  if (!d?.success) {
    tbody.innerHTML = '<tr><td colspan="9" class="text-center py-4 text-danger">Failed to load your payroll records.</td></tr>';
    return;
  }

  const rows = d.rows || [];
  if (!rows.length) {
    tbody.innerHTML = '<tr><td colspan="9" class="text-center py-4 text-muted">No payslip found for ' + monthName(month) + ' ' + year + '.</td></tr>';
    return;
  }

  const fmt = v => '₱' + parseFloat(v||0).toLocaleString('en-PH',{minimumFractionDigits:2});
  const row = rows[0];
  tbody.innerHTML = `
    <tr>
      <td>${escHtml(row.name)}</td>
      <td><span class="badge bg-secondary">${escHtml(row.em_code)}</span></td>
      <td>${row.shift_name ? escHtml(row.shift_name) : '<span class="text-muted">—</span>'}</td>
      <td><small>${String(row.month).padStart(2,'0')}/${row.year}</small></td>
      <td>${fmt(row.basic)}</td>
      <td>${fmt(row.allowance)}</td>
      <td>${fmt(row.deduction)}</td>
      <td class="fw-semibold">${fmt(row.net_salary)}</td>
      <td><span class="badge bg-success">Finalized</span></td>
      <td>
        <button class="btn btn-sm btn-outline-secondary" onclick="viewPayslip(0)" title="View Details">
          <i class="bi bi-eye"></i> View
        </button>
      </td>
    </tr>
  `;

  window._currentPayslipRow = row;
}

function monthName(m) {
  return new Date(2000, m-1, 1).toLocaleString('default', { month: 'long' });
}

function updatePayrollClientFilterVisibility() {
  const type = document.getElementById('filter-type')?.value || '';
  const clientCol = document.getElementById('filter-client-col');
  if (!clientCol) return;
  clientCol.style.display = type === 'GUARD' ? 'block' : 'none';
}

async function populatePayrollFilters() {
  const employeeSelect = document.getElementById('filter-employee');
  const clientSelect = document.getElementById('filter-client');

  if (employeeSelect) {
    const data = await api('/api/employee.php', { action: 'list', status: 'ACTIVE' });
    if (data?.success) {
      employeeSelect.innerHTML = '<option value="">All Employees</option>';
      data.rows.forEach(r => {
        employeeSelect.innerHTML += `<option value="${r.em_id}">${escHtml(r.first_name + ' ' + r.last_name)} (${escHtml(r.em_code)})</option>`;
      });
    }
  }

  if (clientSelect) {
    const data = await api('/api/employee.php', { action: 'client_list' });
    if (data?.success) {
      clientSelect.innerHTML = '<option value="">All Clients</option>';
      data.rows.forEach(r => {
        clientSelect.innerHTML += `<option value="${r.id}">${escHtml(r.company_name)}</option>`;
      });
    }
  }
}

document.addEventListener('DOMContentLoaded', () => {
  if (isAdmin) {
    populatePayrollFilters();
    updatePayrollClientFilterVisibility();
    document.getElementById('filter-type')?.addEventListener('change', () => {
      updatePayrollClientFilterVisibility();
    });
    loadPayrollRecords();
  } else {
    loadMyPayroll();
  }
});

async function viewPayslip(idx) {
  const row = window._currentPayslipRow || document.querySelectorAll('[data-row]')[idx]?.getAttribute('data-row');
  const data = typeof row === 'string' ? JSON.parse(row.replace(/&#39;/g, "'")) : row;

  document.getElementById('ps-emp-name').textContent = escHtml(data.name || 'Employee');

  const fmt = v => '₱' + parseFloat(v||0).toLocaleString('en-PH',{minimumFractionDigits:2});
  const period = `${String(data.month).padStart(2,'0')}/${data.year}`;

  document.getElementById('ps-detail').innerHTML = `
    <div class="row g-3">
      <div class="col-md-6">
        <h6>Employee Information</h6>
        <p><strong>Name:</strong> ${escHtml(data.name)}</p>
        <p><strong>Code:</strong> ${escHtml(data.em_code)}</p>
        <p><strong>Period:</strong> ${period}</p>
      </div>
      <div class="col-md-6">
        <h6>Salary Computation</h6>
        <p><strong>Salary Type:</strong> ${escHtml(data.salary_type || 'Monthly')}</p>
        <p><strong>Status:</strong> <span class="badge bg-success">Finalized</span></p>
        <p><strong>Pay Date:</strong> ${data.pay_date ? data.pay_date : '<span class="text-muted">—</span>'}</p>
      </div>
    </div>
    <hr>
    <div class="row g-3">
      <div class="col-md-6">
        <h6 class="text-success">Earnings</h6>
        <table class="table table-sm">
          <tr>
            <td>Basic Salary:</td>
            <td class="text-end">${fmt(data.basic)}</td>
          </tr>
          <tr>
            <td>Allowance:</td>
            <td class="text-end">${fmt(data.allowance)}</td>
          </tr>
          <tr>
            <td>Overtime Pay:</td>
            <td class="text-end">${fmt(data.ot_pay || 0)}</td>
          </tr>
          <tr>
            <td>Holiday Pay:</td>
            <td class="text-end">${fmt(data.holiday_pay || 0)}</td>
          </tr>
          <tr>
            <td>Night Pay:</td>
            <td class="text-end">${fmt(data.night_pay || 0)}</td>
          </tr>
          <tr class="fw-bold border-top">
            <td>Gross Pay:</td>
            <td class="text-end">${fmt((parseFloat(data.basic||0) + parseFloat(data.allowance||0) + parseFloat(data.ot_pay||0) + parseFloat(data.holiday_pay||0) + parseFloat(data.night_pay||0)))}</td>
          </tr>
        </table>
      </div>
      <div class="col-md-6">
        <h6 class="text-danger">Deductions</h6>
        <table class="table table-sm">
          <tr>
            <td>Total Deduction:</td>
            <td class="text-end">${fmt(data.deduction)}</td>
          </tr>
          <tr>
            <td>Absence Deduction:</td>
            <td class="text-end">${fmt(data.absence_deduction || 0)}</td>
          </tr>
          <tr>
            <td>Tardiness Deduction:</td>
            <td class="text-end">${fmt(data.tardiness_deduction || 0)}</td>
          </tr>
          <tr>
            <td>Loan Deduction:</td>
            <td class="text-end">${fmt(data.loan_deduction || 0)}</td>
          </tr>
          <tr class="fw-bold border-top border-success">
            <td>Net Pay:</td>
            <td class="text-end text-success fw-bold">${fmt(data.net_salary)}</td>
          </tr>
        </table>
      </div>
    </div>
  `;

  window._payslipData = data;
  const modal = new bootstrap.Modal(document.getElementById('payslipDetailModal'));
  modal.show();
}

function printPayslip() {
  if (!window._payslipData) return;
  const data = window._payslipData;
  const fmt = v => '₱' + parseFloat(v||0).toLocaleString('en-PH',{minimumFractionDigits:2});
  const period = `${String(data.month).padStart(2,'0')}/${data.year}`;

  const html = `
    <html><head><title>Payslip - ${escHtml(data.name)}</title>
    <style>
      body { font-family: Arial; margin: 20px; }
      .payslip { max-width: 800px; margin: 0 auto; border: 1px solid #ddd; padding: 20px; }
      h2 { text-align: center; }
      .row { display: flex; gap: 20px; margin-bottom: 20px; }
      .col { flex: 1; }
      table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
      th, td { padding: 8px; text-align: left; border-bottom: 1px solid #ddd; }
      th { background: #f5f5f5; font-weight: bold; }
      .total { font-weight: bold; background: #f9f9f9; }
      .net-pay { font-size: 18px; color: green; }
    </style>
    </head><body>
    <div class="payslip">
      <h2>PAYSLIP</h2>
      <p><strong>Employee:</strong> ${escHtml(data.name)}</p>
      <p><strong>Code:</strong> ${escHtml(data.em_code)}</p>
      <p><strong>Period:</strong> ${period}</p>
      <hr>
      <div class="row">
        <div class="col">
          <h4>Earnings</h4>
          <table>
            <tr><td>Basic:</td><td align="right">${fmt(data.basic)}</td></tr>
            <tr><td>Allowance:</td><td align="right">${fmt(data.allowance)}</td></tr>
            <tr><td>OT Pay:</td><td align="right">${fmt(data.ot_pay || 0)}</td></tr>
            <tr><td>Holiday Pay:</td><td align="right">${fmt(data.holiday_pay || 0)}</td></tr>
            <tr><td>Night Pay:</td><td align="right">${fmt(data.night_pay || 0)}</td></tr>
          </table>
        </div>
        <div class="col">
          <h4>Deductions</h4>
          <table>
            <tr><td>Total Deduction:</td><td align="right">${fmt(data.deduction)}</td></tr>
            <tr><td>Absence:</td><td align="right">${fmt(data.absence_deduction || 0)}</td></tr>
            <tr><td>Tardiness:</td><td align="right">${fmt(data.tardiness_deduction || 0)}</td></tr>
            <tr><td>Loan:</td><td align="right">${fmt(data.loan_deduction || 0)}</td></tr>
          </table>
        </div>
      </div>
      <hr>
      <h3 class="net-pay">NET PAY: ${fmt(data.net_salary)}</h3>
    </div>
    </body></html>
  `;

  const win = window.open('', '', 'width=800,height=600');
  win.document.write(html);
  win.document.close();
  setTimeout(() => win.print(), 250);
}
