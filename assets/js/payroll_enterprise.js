let epLookup = { departments: [], clients: [], employees: [] };
let epBatches = [];
let epProfiles = [];
let epAdjustments = [];
let epCurrentBatch = null;

const epMoney = value => `PHP ${parseFloat(value || 0).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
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

function epTab(selector) {
    const el = document.querySelector(`[href="${selector}"]`);
    if (el) bootstrap.Tab.getOrCreateInstance(el).show();
}

async function epLoadLookup() {
    const res = await api('/api/payroll_enterprise.php', { action: 'lookup' });
    if (!res?.success) {
        showToast(res?.message || 'Unable to load payroll lookup data', 'error');
        return;
    }
    epLookup = res.data || epLookup;

    const departmentOptions = (epLookup.departments || []).map(row =>
        `<option value="${row.id}">${escHtml(row.dep_name)}</option>`
    ).join('');
    const employeeOptions = (epLookup.employees || []).map(row =>
        `<option value="${row.em_id}">${escHtml(row.employee_name)} (${escHtml(row.em_code)})</option>`
    ).join('');

    const departmentEl = document.getElementById('ep-department');
    if (departmentEl) departmentEl.innerHTML = `<option value="">All Departments</option>${departmentOptions}`;

    ['ep-target-employee', 'ep-final-employee', 'ep-adjustment-employee'].forEach(id => {
        const el = document.getElementById(id);
        if (!el) return;
        const firstLabel = id === 'ep-target-employee'
            ? 'Optional single-employee batch'
            : (id === 'ep-final-employee' ? 'Select employee' : 'Select employee');
        el.innerHTML = `<option value="">${firstLabel}</option>${employeeOptions}`;
    });
}

async function epLoadOverview() {
    const res = await api('/api/payroll_enterprise.php', { action: 'overview' });
    if (!res?.success) {
        showToast(res?.message || 'Unable to load enterprise payroll overview', 'error');
        return;
    }

    const data = res.data || {};
    const summary = data.summary || {};
    document.getElementById('ep-sum-draft').textContent = summary.draft_batches || 0;
    document.getElementById('ep-sum-approval').textContent = summary.for_approval_batches || 0;
    document.getElementById('ep-sum-released').textContent = summary.released_batches || 0;
    document.getElementById('ep-sum-net').textContent = epMoney(summary.current_month_net || 0);

    const tbody = document.getElementById('ep-dashboard-batches');
    const rows = data.recent_batches || [];
    if (!rows.length) {
        tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4 text-muted">No payroll batches yet.</td></tr>';
        return;
    }

    tbody.innerHTML = rows.map((row, index) => `
        <tr>
          <td><div class="fw-semibold">${escHtml(row.batch_code)}</div></td>
          <td>${escHtml(row.batch_type)}</td>
          <td><small>${escHtml(row.cutoff_start)} to ${escHtml(row.cutoff_end)}</small></td>
          <td>${parseInt(row.employee_count || 0)}</td>
          <td>${epMoney(row.total_net)}</td>
          <td>${epStatusBadge(row.status)}</td>
          <td><button class="btn btn-sm btn-outline-secondary" data-ep-dashboard-view="${index}"><i class="bi bi-eye"></i></button></td>
        </tr>
    `).join('');

    tbody.querySelectorAll('[data-ep-dashboard-view]').forEach(btn => {
        btn.addEventListener('click', () => epOpenBatchDetail(rows[parseInt(btn.dataset.epDashboardView, 10)].id));
    });
}

function epBatchFilters() {
    return {
        status: document.getElementById('ep-filter-status').value,
        batch_type: document.getElementById('ep-filter-type').value,
        from: document.getElementById('ep-filter-from').value,
        to: document.getElementById('ep-filter-to').value,
    };
}

async function epLoadBatches() {
    const tbody = document.getElementById('ep-batch-tbody');
    tbody.innerHTML = '<tr><td colspan="9" class="text-center py-4 text-muted"><span class="spinner-border spinner-border-sm me-2"></span>Loading payroll batches...</td></tr>';
    const res = await api('/api/payroll_enterprise.php', { action: 'batch_list', ...epBatchFilters() });
    if (!res?.success) {
        tbody.innerHTML = `<tr><td colspan="9" class="text-center py-4 text-danger">${escHtml(res?.message || 'Failed to load payroll batches')}</td></tr>`;
        return;
    }

    epBatches = res.rows || [];
    if (!epBatches.length) {
        tbody.innerHTML = '<tr><td colspan="9" class="text-center py-4 text-muted">No payroll batches found.</td></tr>';
        return;
    }

    tbody.innerHTML = epBatches.map((row, index) => `
        <tr>
          <td>
            <div class="fw-semibold">${escHtml(row.batch_code)}</div>
            <div class="text-muted" style="font-size:12px;">${escHtml(row.batch_name || '')}</div>
          </td>
          <td>${escHtml(row.batch_type)}</td>
          <td><small>${escHtml(row.cutoff_start)} to ${escHtml(row.cutoff_end)}</small></td>
          <td>${parseInt(row.employee_count || 0)}</td>
          <td>${epMoney(row.total_gross)}</td>
          <td>${epMoney(row.total_deductions)}</td>
          <td class="fw-semibold">${epMoney(row.total_net)}</td>
          <td>${epStatusBadge(row.status)}</td>
          <td>
            <button class="btn btn-sm btn-outline-secondary" data-ep-batch-view="${index}">
              <i class="bi bi-eye"></i>
            </button>
          </td>
        </tr>
    `).join('');

    tbody.querySelectorAll('[data-ep-batch-view]').forEach(btn => {
        btn.addEventListener('click', () => epOpenBatchDetail(epBatches[parseInt(btn.dataset.epBatchView, 10)].id));
    });
}

async function epOpenBatchDetail(batchId) {
    const res = await api('/api/payroll_enterprise.php', { action: 'batch_details', batch_id: batchId });
    if (!res?.success) {
        showToast(res?.message || 'Unable to load payroll batch details', 'error');
        return;
    }

    epCurrentBatch = res.data || null;
    const batch = epCurrentBatch?.batch;
    const records = epCurrentBatch?.records || [];
    document.getElementById('ep-batch-detail-summary').innerHTML = `
        <div><strong>${escHtml(batch.batch_code || '')}</strong> • ${escHtml(batch.batch_type || '')} • ${escHtml(batch.cutoff_start || '')} to ${escHtml(batch.cutoff_end || '')}</div>
        <div class="mt-1">Employees: ${parseInt(batch.employee_count || 0)} • Gross: ${epMoney(batch.total_gross)} • Deductions: ${epMoney(batch.total_deductions)} • Net: ${epMoney(batch.total_net)} • Status: ${epStatusBadge(batch.status)}</div>
    `;

    const tbody = document.getElementById('ep-batch-detail-tbody');
    if (!records.length) {
        tbody.innerHTML = '<tr><td colspan="8" class="text-center py-4 text-muted">No payroll snapshots yet. Process this draft batch to compute records.</td></tr>';
    } else {
        tbody.innerHTML = records.map((row, index) => `
            <tr>
              <td>
                <div class="fw-semibold">${escHtml(row.employee_name)}</div>
                <div class="text-muted" style="font-size:12px;">${escHtml(row.em_code)}</div>
              </td>
              <td>${escHtml([row.dep_name, row.post_location].filter(Boolean).join(' / ') || '—')}</td>
              <td>${parseFloat(row.worked_days || 0)} / ${parseFloat(row.attendance_days || 0)}</td>
              <td>${epMoney(row.gross_pay)}</td>
              <td>${epMoney(row.total_deductions)}</td>
              <td class="fw-semibold">${epMoney(row.net_pay)}</td>
              <td>${epStatusBadge(row.status)}</td>
              <td><button class="btn btn-sm btn-outline-secondary" data-ep-payslip="${index}"><i class="bi bi-receipt"></i></button></td>
            </tr>
        `).join('');

        tbody.querySelectorAll('[data-ep-payslip]').forEach(btn => {
            btn.addEventListener('click', () => epOpenPayslip(records[parseInt(btn.dataset.epPayslip, 10)]));
        });
    }

    epToggleBatchButtons(batch.status);
    openModal('epBatchDetailModal');
}

function epToggleBatchButtons(status) {
    const setDisabled = (id, disabled) => {
        const el = document.getElementById(id);
        if (el) el.disabled = disabled;
    };
    setDisabled('btn-ep-batch-process', status !== 'Draft');
    setDisabled('btn-ep-batch-approve', status !== 'For Approval');
    setDisabled('btn-ep-batch-release', status !== 'Approved');
    setDisabled('btn-ep-batch-archive', !['Approved', 'Released'].includes(status));
    setDisabled('btn-ep-batch-reopen', !['Approved', 'Released'].includes(status));
}

async function epTransitionCurrentBatch(toStatus, extra = {}) {
    if (!epCurrentBatch?.batch?.id) return;
    const res = await apiPost('/api/payroll_enterprise.php?action=batch_transition', {
        batch_id: epCurrentBatch.batch.id,
        to_status: toStatus,
        ...extra,
    });
    if (!res?.success) {
        showToast(res?.message || 'Unable to update payroll batch status', 'error');
        return;
    }
    showToast(res.message || 'Payroll batch updated');
    await epOpenBatchDetail(epCurrentBatch.batch.id);
    epLoadOverview();
    epLoadBatches();
}

async function epProcessCurrentBatch() {
    if (!epCurrentBatch?.batch?.id) return;
    const res = await apiPost('/api/payroll_enterprise.php?action=batch_process', { batch_id: epCurrentBatch.batch.id });
    if (!res?.success) {
        showToast(res?.message || 'Unable to process payroll batch', 'error');
        return;
    }
    showToast(res.message || 'Payroll batch processed');
    await epOpenBatchDetail(epCurrentBatch.batch.id);
    epLoadOverview();
    epLoadBatches();
}

async function epCreateBatch(processAfterCreate = false, overrides = {}) {
    const payload = {
        batch_type: document.getElementById('ep-batch-type').value,
        schedule_type: document.getElementById('ep-schedule-type').value,
        pay_date: document.getElementById('ep-pay-date').value,
        cutoff_start: document.getElementById('ep-cutoff-start').value,
        cutoff_end: document.getElementById('ep-cutoff-end').value,
        department_id: document.getElementById('ep-department').value,
        target_emp_id: document.getElementById('ep-target-employee').value,
        batch_name: document.getElementById('ep-batch-name').value,
        remarks: document.getElementById('ep-remarks').value,
        ...overrides,
    };

    const res = await apiPost('/api/payroll_enterprise.php?action=batch_create', payload);
    if (!res?.success) {
        showToast(res?.message || 'Unable to create payroll batch', 'error');
        return;
    }
    showToast(res.message || 'Payroll batch created');
    const batchId = res?.data?.id;
    epLoadOverview();
    epLoadBatches();
    if (processAfterCreate && batchId) {
        const processRes = await apiPost('/api/payroll_enterprise.php?action=batch_process', { batch_id: batchId });
        if (!processRes?.success) {
            showToast(processRes?.message || 'Draft created but batch processing failed', 'error');
            return;
        }
        showToast(processRes.message || 'Payroll batch processed');
        epOpenBatchDetail(batchId);
        epLoadOverview();
        epLoadBatches();
    } else if (batchId) {
        epOpenBatchDetail(batchId);
    }
}

async function epLoadProfiles() {
    const tbody = document.getElementById('ep-profile-tbody');
    tbody.innerHTML = '<tr><td colspan="8" class="text-center py-4 text-muted"><span class="spinner-border spinner-border-sm me-2"></span>Loading payroll profiles...</td></tr>';
    const res = await api('/api/payroll_enterprise.php', { action: 'profile_list' });
    if (!res?.success) {
        tbody.innerHTML = `<tr><td colspan="8" class="text-center py-4 text-danger">${escHtml(res?.message || 'Failed to load payroll profiles')}</td></tr>`;
        return;
    }
    epProfiles = res.rows || [];
    if (!epProfiles.length) {
        tbody.innerHTML = '<tr><td colspan="8" class="text-center py-4 text-muted">No payroll profiles found.</td></tr>';
        return;
    }
    tbody.innerHTML = epProfiles.map((row, index) => `
        <tr>
          <td>
            <div class="fw-semibold">${escHtml(row.employee_name)}</div>
            <div class="text-muted" style="font-size:12px;">${escHtml(row.em_code)}</div>
          </td>
          <td>${escHtml(row.payroll_schedule || 'MONTHLY')}</td>
          <td>${escHtml(row.rate_basis || 'MONTHLY')}</td>
          <td>${epMoney(row.basic_salary)}</td>
          <td>${epMoney(row.daily_rate)}</td>
          <td>${epMoney((parseFloat(row.sss_amount || 0) + parseFloat(row.philhealth_amount || 0) + parseFloat(row.pagibig_amount || 0) + parseFloat(row.withholding_tax_amount || 0)))}</td>
          <td><button class="btn btn-sm btn-outline-secondary" data-ep-profile-edit="${index}"><i class="bi bi-pencil"></i></button></td>
        </tr>
    `).join('');
    tbody.querySelectorAll('[data-ep-profile-edit]').forEach(btn => {
        btn.addEventListener('click', () => epOpenProfileModal(epProfiles[parseInt(btn.dataset.epProfileEdit, 10)]));
    });
}

function epOpenProfileModal(profile) {
    document.getElementById('ep-profile-emp-id').value = profile.emp_id || '';
    document.getElementById('ep-profile-employee-name').value = `${profile.employee_name || ''} (${profile.em_code || ''})`;
    document.getElementById('ep-profile-schedule').value = profile.payroll_schedule || 'MONTHLY';
    document.getElementById('ep-profile-rate-basis').value = profile.rate_basis || 'MONTHLY';
    document.getElementById('ep-profile-basic').value = profile.basic_salary || 0;
    document.getElementById('ep-profile-daily').value = profile.daily_rate || 0;
    document.getElementById('ep-profile-hourly').value = profile.hourly_rate || 0;
    document.getElementById('ep-profile-transport').value = profile.allowance_transport || 0;
    document.getElementById('ep-profile-meal').value = profile.allowance_meal || 0;
    document.getElementById('ep-profile-other-allowance').value = profile.allowance_other || 0;
    document.getElementById('ep-profile-sss').value = profile.sss_amount || 0;
    document.getElementById('ep-profile-philhealth').value = profile.philhealth_amount || 0;
    document.getElementById('ep-profile-pagibig').value = profile.pagibig_amount || 0;
    document.getElementById('ep-profile-tax').value = profile.withholding_tax_amount || 0;
    document.getElementById('ep-profile-provident').value = profile.provident_fund_amount || 0;
    document.getElementById('ep-profile-fixed-deduction').value = profile.fixed_deduction || 0;
    document.getElementById('ep-profile-effective-date').value = profile.effective_date || '';
    openModal('epProfileModal');
}

async function epSaveProfile() {
    const payload = {
        emp_id: document.getElementById('ep-profile-emp-id').value,
        payroll_schedule: document.getElementById('ep-profile-schedule').value,
        rate_basis: document.getElementById('ep-profile-rate-basis').value,
        basic_salary: document.getElementById('ep-profile-basic').value,
        daily_rate: document.getElementById('ep-profile-daily').value,
        hourly_rate: document.getElementById('ep-profile-hourly').value,
        allowance_transport: document.getElementById('ep-profile-transport').value,
        allowance_meal: document.getElementById('ep-profile-meal').value,
        allowance_other: document.getElementById('ep-profile-other-allowance').value,
        sss_amount: document.getElementById('ep-profile-sss').value,
        philhealth_amount: document.getElementById('ep-profile-philhealth').value,
        pagibig_amount: document.getElementById('ep-profile-pagibig').value,
        withholding_tax_amount: document.getElementById('ep-profile-tax').value,
        provident_fund_amount: document.getElementById('ep-profile-provident').value,
        fixed_deduction: document.getElementById('ep-profile-fixed-deduction').value,
        effective_date: document.getElementById('ep-profile-effective-date').value,
    };
    const res = await apiPost('/api/payroll_enterprise.php?action=profile_save', payload);
    if (!res?.success) {
        showToast(res?.message || 'Unable to save payroll profile', 'error');
        return;
    }
    showToast(res.message || 'Payroll profile saved');
    closeModal('epProfileModal');
    epLoadProfiles();
}

async function epLoadAdjustments() {
    const tbody = document.getElementById('ep-adjustment-tbody');
    tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4 text-muted"><span class="spinner-border spinner-border-sm me-2"></span>Loading adjustments...</td></tr>';
    const res = await api('/api/payroll_enterprise.php', { action: 'adjustment_list' });
    if (!res?.success) {
        tbody.innerHTML = `<tr><td colspan="7" class="text-center py-4 text-danger">${escHtml(res?.message || 'Failed to load adjustments')}</td></tr>`;
        return;
    }
    epAdjustments = res.rows || [];
    if (!epAdjustments.length) {
        tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4 text-muted">No payroll adjustments found.</td></tr>';
        return;
    }
    tbody.innerHTML = epAdjustments.map(row => `
        <tr>
          <td>${escHtml(row.employee_name)}<div class="text-muted" style="font-size:12px;">${escHtml(row.em_code)}</div></td>
          <td>${escHtml(row.adjustment_type)}</td>
          <td>${escHtml(row.entry_type)}</td>
          <td>${escHtml(row.label)}</td>
          <td>${epMoney(row.amount)}</td>
          <td><small>${escHtml(row.effective_start || 'Open')} to ${escHtml(row.effective_end || 'Open')}</small></td>
          <td>${epStatusBadge(row.status)}</td>
        </tr>
    `).join('');
}

function epResetAdjustmentModal() {
    ['ep-adjustment-id', 'ep-adjustment-label', 'ep-adjustment-amount', 'ep-adjustment-start', 'ep-adjustment-end', 'ep-adjustment-remarks'].forEach(id => {
        const el = document.getElementById(id);
        if (el) el.value = '';
    });
    document.getElementById('ep-adjustment-type').value = 'EARNING';
    document.getElementById('ep-adjustment-entry-type').value = 'ALLOWANCE';
    document.getElementById('ep-adjustment-status').value = 'APPROVED';
    document.getElementById('ep-adjustment-employee').value = '';
}

async function epSaveAdjustment() {
    const payload = {
        id: document.getElementById('ep-adjustment-id').value,
        emp_id: document.getElementById('ep-adjustment-employee').value,
        adjustment_type: document.getElementById('ep-adjustment-type').value,
        entry_type: document.getElementById('ep-adjustment-entry-type').value,
        label: document.getElementById('ep-adjustment-label').value,
        amount: document.getElementById('ep-adjustment-amount').value,
        status: document.getElementById('ep-adjustment-status').value,
        effective_start: document.getElementById('ep-adjustment-start').value,
        effective_end: document.getElementById('ep-adjustment-end').value,
        remarks: document.getElementById('ep-adjustment-remarks').value,
    };
    const res = await apiPost('/api/payroll_enterprise.php?action=adjustment_save', payload);
    if (!res?.success) {
        showToast(res?.message || 'Unable to save payroll adjustment', 'error');
        return;
    }
    showToast(res.message || 'Payroll adjustment saved');
    closeModal('epAdjustmentModal');
    epLoadAdjustments();
}

function epOpenPayslip(record) {
    const earningRows = (record.earnings || []).map(row => `
        <tr><td>${escHtml(row.label)}</td><td class="text-end">${epMoney(row.amount)}</td></tr>
    `).join('');
    const deductionRows = (record.deductions || []).map(row => `
        <tr><td>${escHtml(row.label)}</td><td class="text-end">${epMoney(row.amount)}</td></tr>
    `).join('');

    const html = `<!DOCTYPE html>
    <html lang="en">
    <head>
      <meta charset="UTF-8">
      <title>Payslip ${escHtml(record.record_code || '')}</title>
      <style>
        body { font-family: Arial, sans-serif; padding: 24px; color: #1f2937; }
        h1, h2, h3 { margin: 0 0 8px; }
        .grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-top: 16px; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th, td { border-bottom: 1px solid #e5e7eb; padding: 8px 4px; text-align: left; }
        .summary { margin-top: 18px; font-size: 15px; }
      </style>
    </head>
    <body>
      <h2>SCUD Enterprise Payroll Payslip</h2>
      <div>${escHtml(record.employee_name || '')} (${escHtml(record.em_code || '')})</div>
      <div>Period: ${escHtml(record.period_start || '')} to ${escHtml(record.period_end || '')}</div>
      <div>Batch: ${escHtml(epCurrentBatch?.batch?.batch_code || '')}</div>
      <div class="grid">
        <div>
          <h3>Earnings</h3>
          <table><tbody>${earningRows}</tbody></table>
        </div>
        <div>
          <h3>Deductions</h3>
          <table><tbody>${deductionRows}</tbody></table>
        </div>
      </div>
      <div class="summary">
        <div>Gross Pay: <strong>${epMoney(record.gross_pay)}</strong></div>
        <div>Total Deductions: <strong>${epMoney(record.total_deductions)}</strong></div>
        <div>Net Pay: <strong>${epMoney(record.net_pay)}</strong></div>
      </div>
      <script>window.print();<\/script>
    </body>
    </html>`;
    const printWindow = window.open('', '_blank', 'width=900,height=700');
    if (!printWindow) return;
    printWindow.document.open();
    printWindow.document.write(html);
    printWindow.document.close();
}

async function epCreateFinalPayBatch() {
    const targetEmpId = document.getElementById('ep-final-employee').value;
    const cutoffStart = document.getElementById('ep-final-start').value;
    const cutoffEnd = document.getElementById('ep-final-end').value;
    const remarks = document.getElementById('ep-final-remarks').value;
    if (!targetEmpId || !cutoffStart || !cutoffEnd) {
        showToast('Please select the employee and settlement dates for final pay.', 'error');
        return;
    }
    await epCreateBatch(true, {
        batch_type: 'FINAL_PAY',
        schedule_type: 'CUSTOM',
        target_emp_id: targetEmpId,
        cutoff_start: cutoffStart,
        cutoff_end: cutoffEnd,
        batch_name: 'Final Pay Settlement',
        remarks,
    });
}

document.addEventListener('DOMContentLoaded', async () => {
    const today = new Date().toISOString().slice(0, 10);
    const monthStart = today.slice(0, 8) + '01';
    document.getElementById('ep-pay-date').value = today;
    document.getElementById('ep-cutoff-start').value = monthStart;
    document.getElementById('ep-cutoff-end').value = today;
    document.getElementById('ep-filter-from').value = monthStart;
    document.getElementById('ep-filter-to').value = today;
    document.getElementById('ep-final-start').value = monthStart;
    document.getElementById('ep-final-end').value = today;

    await epLoadLookup();
    await epLoadOverview();
    await epLoadBatches();
    await epLoadProfiles();
    await epLoadAdjustments();

    document.getElementById('btn-ep-refresh-dashboard')?.addEventListener('click', epLoadOverview);
    document.getElementById('btn-ep-open-list')?.addEventListener('click', () => epTab('#ep-list'));
    document.getElementById('btn-ep-open-profiles')?.addEventListener('click', () => epTab('#ep-profiles'));
    document.getElementById('btn-ep-load-batches')?.addEventListener('click', epLoadBatches);
    document.getElementById('btn-ep-create-batch')?.addEventListener('click', () => epCreateBatch(false));
    document.getElementById('btn-ep-create-and-process')?.addEventListener('click', () => epCreateBatch(true));
    document.getElementById('btn-ep-refresh-profiles')?.addEventListener('click', epLoadProfiles);
    document.getElementById('btn-ep-save-profile')?.addEventListener('click', epSaveProfile);
    document.getElementById('btn-ep-add-adjustment')?.addEventListener('click', () => {
        epResetAdjustmentModal();
        openModal('epAdjustmentModal');
    });
    document.getElementById('btn-ep-save-adjustment')?.addEventListener('click', epSaveAdjustment);
    document.getElementById('btn-ep-batch-process')?.addEventListener('click', epProcessCurrentBatch);
    document.getElementById('btn-ep-batch-approve')?.addEventListener('click', () => epTransitionCurrentBatch('Approved'));
    document.getElementById('btn-ep-batch-release')?.addEventListener('click', () => epTransitionCurrentBatch('Released', { release_channel: 'SYSTEM' }));
    document.getElementById('btn-ep-batch-archive')?.addEventListener('click', () => epTransitionCurrentBatch('Archived'));
    document.getElementById('btn-ep-batch-reopen')?.addEventListener('click', () => epTransitionCurrentBatch('Draft'));
    document.getElementById('btn-ep-create-final-pay')?.addEventListener('click', epCreateFinalPayBatch);
});
