// ──────────────────────────────────────────────
//  LibraFine — Frontend Logic (script.js)
//  All API calls go to the PHP backend
// ──────────────────────────────────────────────

const API = 'php';  // PHP folder prefix

// ── Utility: fetch wrapper ──────────────────
async function api(endpoint, method = 'GET', body = null) {
  const opts = { method, headers: { 'Content-Type': 'application/json' } };
  if (body) opts.body = JSON.stringify(body);
  const res = await fetch(`${API}/${endpoint}`, opts);
  return res.json();
}

// ── Tab Switching ───────────────────────────
function switchTab(name) {
  document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
  document.querySelectorAll('.nav-link').forEach(l => l.classList.remove('active'));
  document.getElementById(`tab-${name}`).classList.add('active');
  document.querySelector(`[data-tab="${name}"]`).classList.add('active');

  if (name === 'dashboard') loadDashboard();
  if (name === 'issue')     loadIssueLookup();
  if (name === 'return')    loadReturnLookup();
  if (name === 'records')   loadRecords('all');
}

// ── Date helpers ────────────────────────────
function today()       { return new Date().toISOString().split('T')[0]; }
function addDays(d, n) {
  const dt = new Date(d);
  dt.setDate(dt.getDate() + n);
  return dt.toISOString().split('T')[0];
}
function formatDate(s) {
  if (!s) return '—';
  const [y,m,d] = s.split('-');
  const months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
  return `${d} ${months[m-1]} ${y}`;
}

// ── Fine calculation (mirrors PHP logic) ────
function calcFine(days) {
  if (days <= 0) return 0;
  const t1 = Math.min(days, 7);
  const t2 = Math.max(0, Math.min(days - 7, 7));
  const t3 = Math.max(0, days - 14);
  return t1 * 2 + t2 * 5 + t3 * 10;
}
function fineBreakdown(days) {
  if (days <= 0) return [];
  const lines = [];
  const t1 = Math.min(days, 7);
  const t2 = Math.max(0, Math.min(days - 7, 7));
  const t3 = Math.max(0, days - 14);
  if (t1) lines.push(`${t1} day(s) × ₹2  (Tier 1) = ₹${t1*2}`);
  if (t2) lines.push(`${t2} day(s) × ₹5  (Tier 2) = ₹${t2*5}`);
  if (t3) lines.push(`${t3} day(s) × ₹10 (Tier 3) = ₹${t3*10}`);
  return lines;
}

// ─────────────────────────────────────────────
//  DASHBOARD
// ─────────────────────────────────────────────
async function loadDashboard() {
  const data = await api('records.php?filter=overdue');
  if (!data.success) return;
  const s = data.stats;

  document.getElementById('s-total').textContent    = s.total_issues;
  document.getElementById('s-issued').textContent   = s.currently_issued;
  document.getElementById('s-overdue').textContent  = s.overdue;
  document.getElementById('s-returned').textContent = s.returned;
  document.getElementById('s-pending').textContent  = `₹${s.pending_fines}`;
  document.getElementById('s-collected').textContent= `₹${s.collected_fines}`;

  const tbody = document.getElementById('overdue-tbody');
  if (!data.records.length) {
    tbody.innerHTML = '<tr><td colspan="6" class="loading-row" style="color:var(--green-light)">✅ No overdue books!</td></tr>';
    return;
  }
  tbody.innerHTML = data.records.map(r => `
    <tr>
      <td><span style="font-family:'DM Mono',monospace;color:var(--amber);font-size:.8rem">${r.issue_code}</span></td>
      <td>${r.book_title}</td>
      <td>${r.member_name}</td>
      <td>${formatDate(r.due_date)}</td>
      <td style="color:var(--red-light);font-family:'DM Mono',monospace">${r.days_overdue} days</td>
      <td class="fine-val">₹${r.fine_amount}</td>
    </tr>
  `).join('');
}

// ─────────────────────────────────────────────
//  ISSUE BOOK
// ─────────────────────────────────────────────
async function loadIssueLookup() {
  const data = await api('lookup.php?type=all');
  if (!data.success) return;

  const ms = document.getElementById('i-member');
  ms.innerHTML = '<option value="">— Select Member —</option>' +
    data.members.map(m => `<option value="${m.member_id}">${m.name} (${m.member_id})</option>`).join('');

  const bs = document.getElementById('i-book');
  bs.innerHTML = '<option value="">— Select Book —</option>' +
    data.books.map(b => `<option value="${b.book_id}" ${b.available_copies == 0 ? 'disabled' : ''}>
      ${b.title} — ${b.author} (${b.available_copies} avail.)
    </option>`).join('');

  const d = document.getElementById('i-date');
  d.value = today();
  d.max   = today();
  updateDueDate();
}

function updateDueDate() {
  const d = document.getElementById('i-date').value;
  if (d) {
    const due = addDays(d, 14);
    document.getElementById('i-due').value = due;
    updateIssuePreview();
  }
}

function updateIssuePreview() {
  const m  = document.getElementById('i-member');
  const b  = document.getElementById('i-book');
  const d  = document.getElementById('i-date').value;
  const due = document.getElementById('i-due').value;
  const box = document.getElementById('issue-preview');

  if (m.value && b.value && d) {
    document.getElementById('ip-member').textContent = m.options[m.selectedIndex].text;
    document.getElementById('ip-book').textContent   = b.options[b.selectedIndex].text;
    document.getElementById('ip-due').textContent    = formatDate(due);
    box.classList.remove('hidden');
  } else {
    box.classList.add('hidden');
  }
}

// Attach live event listeners when DOM loads
document.addEventListener('DOMContentLoaded', () => {
  document.getElementById('i-date').addEventListener('change', updateDueDate);
  document.getElementById('i-member').addEventListener('change', updateIssuePreview);
  document.getElementById('i-book').addEventListener('change', updateIssuePreview);
  document.getElementById('r-issue-code').addEventListener('change', updateFinePreview);
  document.getElementById('r-return-date').addEventListener('change', updateFinePreview);

  // Set default dates
  document.getElementById('i-date').value = today();
  document.getElementById('r-return-date').value = today();

  // Load dashboard on start
  loadDashboard();
});

async function issueBook() {
  const bookId   = document.getElementById('i-book').value;
  const memberId = document.getElementById('i-member').value;
  const issueDate = document.getElementById('i-date').value;

  if (!bookId || !memberId || !issueDate) {
    showResult('issue-result', false, 'Please fill all fields.');
    return;
  }

  const data = await api('issue.php', 'POST', { book_id: bookId, member_id: memberId, issue_date: issueDate });

  if (data.success) {
    showResult('issue-result', true,
      `✅ <strong>${data.book_title}</strong> issued to <strong>${data.member_name}</strong>
       | Code: <code style="font-family:'DM Mono',monospace">${data.issue_code}</code>
       | Due: ${formatDate(data.due_date)}`
    );
    loadIssueLookup();
  } else {
    showResult('issue-result', false, '❌ ' + data.message);
  }
}

// ─────────────────────────────────────────────
//  RETURN BOOK
// ─────────────────────────────────────────────
let activeIssues = [];

async function loadReturnLookup() {
  const data = await api('lookup.php?type=issues');
  if (!data.success) return;

  activeIssues = data.issues || [];
  const sel = document.getElementById('r-issue-code');
  sel.innerHTML = '<option value="">— Select Active Issue —</option>' +
    activeIssues.map(i => {
      const overdue = i.due_date < today() ? ' ⚠ OVERDUE' : '';
      return `<option value="${i.issue_code}">${i.issue_code} — ${i.title} (${i.name})${overdue}</option>`;
    }).join('');

  document.getElementById('r-return-date').value = today();
}

function updateFinePreview() {
  const code       = document.getElementById('r-issue-code').value;
  const returnDate = document.getElementById('r-return-date').value;
  const box        = document.getElementById('fine-preview');

  if (!code || !returnDate) { box.classList.add('hidden'); return; }

  const issue = activeIssues.find(i => i.issue_code === code);
  if (!issue) { box.classList.add('hidden'); return; }

  const due     = new Date(issue.due_date);
  const ret     = new Date(returnDate);
  const diffMs  = ret - due;
  const days    = Math.max(0, Math.ceil(diffMs / (1000*60*60*24)));
  const fine    = calcFine(days);
  const bd      = fineBreakdown(days);

  document.getElementById('fp-issue').textContent  = formatDate(issue.issue_date);
  document.getElementById('fp-due').textContent    = formatDate(issue.due_date);
  document.getElementById('fp-return').textContent = formatDate(returnDate);
  document.getElementById('fp-days').textContent   = days > 0 ? `${days} days` : '0 (On time)';
  document.getElementById('fp-total').textContent  = `₹${fine}`;

  if (days > 0) {
    document.getElementById('fp-title').textContent = 'Book is Overdue!';
    document.getElementById('fp-sub').textContent   = `${days} day(s) past due date`;
    document.getElementById('fp-icon').textContent  = '⚠';
    box.classList.remove('ontime');
    box.classList.add('overdue');
    document.getElementById('fp-breakdown').innerHTML = bd.join('<br>');
    document.getElementById('fp-breakdown').style.display = 'block';
  } else {
    document.getElementById('fp-title').textContent = 'Returned On Time';
    document.getElementById('fp-sub').textContent   = 'No fine applicable';
    document.getElementById('fp-icon').textContent  = '✅';
    box.classList.remove('overdue');
    box.classList.add('ontime');
    document.getElementById('fp-breakdown').style.display = 'none';
  }

  box.classList.remove('hidden');
}

async function returnBook() {
  const issueCode  = document.getElementById('r-issue-code').value;
  const returnDate = document.getElementById('r-return-date').value;
  const finePaid   = document.getElementById('r-fine-paid').value;

  if (!issueCode || !returnDate) {
    showResult('return-result', false, 'Please fill all fields.');
    return;
  }

  const data = await api('return.php', 'POST', { issue_code: issueCode, return_date: returnDate, fine_paid: parseInt(finePaid) });

  if (data.success) {
    const fineMsg = data.fine_amount > 0
      ? ` | Fine: <strong>₹${data.fine_amount}</strong> (${data.fine_paid ? '✅ Paid' : '⏳ Pending'})`
      : ' | <strong style="color:var(--green-light)">No fine</strong>';
    showResult('return-result', true,
      `✅ <strong>${data.book_title}</strong> returned by <strong>${data.member_name}</strong>
       | ${data.days_overdue} day(s) overdue${fineMsg}`
    );
    loadReturnLookup();
    document.getElementById('fine-preview').classList.add('hidden');
  } else {
    showResult('return-result', false, '❌ ' + data.message);
  }
}

// ─────────────────────────────────────────────
//  RECORDS
// ─────────────────────────────────────────────
let allRecords = [];
let currentFilter = 'all';

async function loadRecords(filter) {
  currentFilter = filter;
  const data = await api(`records.php?filter=${filter}`);
  if (!data.success) return;

  allRecords = data.records;
  renderRecords(allRecords);
}

function renderRecords(records) {
  const tbody = document.getElementById('records-tbody');
  if (!records.length) {
    tbody.innerHTML = '<tr><td colspan="10" class="loading-row">No records found</td></tr>';
    return;
  }
  tbody.innerHTML = records.map(r => `
    <tr>
      <td><span style="font-family:'DM Mono',monospace;font-size:.78rem;color:var(--amber)">${r.issue_code}</span></td>
      <td><div style="font-weight:600;color:var(--cream)">${r.book_title}</div><div style="font-size:.75rem;color:var(--muted)">${r.author}</div></td>
      <td>${r.member_name}</td>
      <td>${formatDate(r.issue_date)}</td>
      <td>${formatDate(r.due_date)}</td>
      <td>${formatDate(r.return_date)}</td>
      <td style="font-family:'DM Mono',monospace;color:${r.days_overdue > 0 ? 'var(--red-light)' : 'var(--muted)'}">
        ${r.days_overdue > 0 ? r.days_overdue : '—'}
      </td>
      <td class="fine-val">₹${r.fine_amount}</td>
      <td class="${r.fine_paid ? 'paid-yes' : 'paid-no'}">${r.fine_paid ? 'Yes' : 'No'}</td>
      <td><span class="badge badge-${r.status}">${r.status}</span></td>
    </tr>
  `).join('');
}

function filterRecords(filter, btn) {
  document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
  btn.classList.add('active');
  loadRecords(filter);
}

function filterTable() {
  const q = document.getElementById('search-input').value.toLowerCase();
  const filtered = allRecords.filter(r =>
    r.book_title.toLowerCase().includes(q) ||
    r.member_name.toLowerCase().includes(q) ||
    r.issue_code.toLowerCase().includes(q) ||
    r.author.toLowerCase().includes(q)
  );
  renderRecords(filtered);
}

// ─────────────────────────────────────────────
//  AUTOMATION
// ─────────────────────────────────────────────
async function runAutomation() {
  const logDiv = document.getElementById('auto-log');
  logDiv.classList.remove('hidden');
  logDiv.innerHTML = '<span style="color:var(--muted)">Running automation...</span>';

  const data = await api('automation.php');

  if (data.success) {
    logDiv.innerHTML = data.log.map(line =>
      `<div class="log-line">${line}</div>`
    ).join('') + `
    <div style="margin-top:12px;color:var(--amber)">
      ✔ Done — ${data.total_overdue} overdue books | ₹${data.total_pending} pending fines
    </div>`;
  } else {
    logDiv.innerHTML = `<span style="color:var(--red-light)">Error running automation</span>`;
  }
}

// ─────────────────────────────────────────────
//  Helpers
// ─────────────────────────────────────────────
function showResult(id, success, msg) {
  const el = document.getElementById(id);
  el.className = `result-box ${success ? 'success' : 'error'}`;
  el.innerHTML = msg;
  el.classList.remove('hidden');
  setTimeout(() => el.classList.add('hidden'), 7000);
}
