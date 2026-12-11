'use strict';
const $ = (s, el) => (el || document).querySelector(s);
const app = $('#app');
let state = {
  token: localStorage.getItem('ms_token') || '',
  user: JSON.parse(localStorage.getItem('ms_user') || 'null'),
  classes: [], exams: [], school: null,
};

function esc(v) {
  return String(v ?? '').replace(/[&<>"']/g, c =>
    ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
}
function fmt(n) { return n === null || n === undefined ? '' : (Number.isInteger(+n) ? String(+n) : (+n).toFixed(1)); }

async function api(path, opts = {}) {
  const res = await fetch(window.API_BASE + path, {
    method: opts.method || 'GET',
    headers: {
      'Content-Type': 'application/json',
      ...(state.token ? { 'Authorization': 'Bearer ' + state.token } : {}),
    },
    body: opts.body ? JSON.stringify(opts.body) : undefined,
  });
  let data = {};
  try { data = await res.json(); } catch (e) { /* khaali response */ }
  if (res.status === 401) { logout(false); throw new Error(data.error || 'Login chahiye.'); }
  if (!res.ok) throw new Error(data.error || ('Error ' + res.status));
  return data;
}

function msg(text, ok = true) {
  return `<div class="msg ${ok ? 'ok' : 'err'}">${esc(text)}</div>`;
}
function classOptions(sel) {
  return state.classes.map(c =>
    `<option value="${c.id}" ${+c.id === +sel ? 'selected' : ''}>${esc(c.class_name)}-${esc(c.section)}</option>`).join('');
}
function examOptions(sel) {
  return state.exams.map(e =>
    `<option value="${e.id}" ${+e.id === +sel ? 'selected' : ''}>${esc(e.exam_name)}</option>`).join('');
}
function pickerHtml(classId, examId) {
  return `<div class="row" style="margin-bottom:12px">
    <div><label>Class</label><select id="selClass">${classOptions(classId)}</select></div>
    <div><label>Exam</label><select id="selExam">${examOptions(examId)}</select></div>
  </div>`;
}

// ---------------- Login ----------------
function viewLogin(errText) {
  $('#nav').style.display = 'none';
  app.innerHTML = `
  <div class="card" style="max-width:420px;margin:40px auto">
    <h2>Login</h2>
    ${errText ? msg(errText, false) : ''}
    <form id="loginForm">
      <label>Username</label><input name="username" required autocomplete="username">
      <label style="margin-top:10px">Password</label>
      <input name="password" type="password" required autocomplete="current-password">
      <button class="btn" style="margin-top:16px;width:100%">Login</button>
    </form>
  </div>`;
  $('#loginForm').onsubmit = async (ev) => {
    ev.preventDefault();
    const fd = new FormData(ev.target);
    try {
      const data = await api('/login.php', { method: 'POST', body: {
        username: fd.get('username'), password: fd.get('password') } });
      state.token = data.token; state.user = data.user; state.school = data.school;
      localStorage.setItem('ms_token', data.token);
      localStorage.setItem('ms_user', JSON.stringify(data.user));
      await boot();
    } catch (e) { viewLogin(e.message); }
  };
}

async function logout(callApi = true) {
  if (callApi && state.token) { try { await api('/logout.php', { method: 'POST' }); } catch (e) {} }
  state.token = ''; state.user = null;
  localStorage.removeItem('ms_token'); localStorage.removeItem('ms_user');
  viewLogin();
}

// ---------------- Dashboard ----------------
async function viewDashboard() {
  const isAdmin = state.user.role === 'admin';
  app.innerHTML = `
    <div class="card"><h2>${isAdmin ? 'Sab Classes' : 'Meri Classes'}</h2>
    ${state.classes.length ? `<table class="register">
      <thead><tr><th>Class</th><th>Section</th><th>Action</th></tr></thead><tbody>
      ${state.classes.map(c => `<tr>
        <td class="name">${esc(c.class_name)}</td><td>${esc(c.section)}</td>
        <td>
          <button class="btn small" data-go="marks" data-class="${c.id}">Marks Entry</button>
          <button class="btn small ghost" data-go="register" data-class="${c.id}">Register</button>
          <button class="btn small ghost" data-go="students" data-class="${c.id}">Students</button>
        </td></tr>`).join('')}
      </tbody></table>`
    : msg('Tumhe abhi koi class assign nahi hui — Admin se bolo class assign kare.', false)}
    </div>`;
  app.querySelectorAll('[data-go]').forEach(b => b.onclick = () =>
    show(b.dataset.go, { classId: +b.dataset.class }));
}

// ---------------- Marks Entry ----------------
async function viewMarks(params = {}) {
  const classId = params.classId || state.classes[0]?.id;
  const examId = params.examId || state.exams[0]?.id;
  app.innerHTML = `<div class="card"><h2>Marks Entry</h2>${pickerHtml(classId, examId)}<div id="grid">Loading…</div></div>`;
  const reload = () => viewMarks({ classId: +$('#selClass').value, examId: +$('#selExam').value });
  $('#selClass').onchange = reload; $('#selExam').onchange = reload;
  if (!classId || !examId) { $('#grid').innerHTML = msg('Pehle Setup me class/exam banao.', false); return; }

  const data = await api(`/marks.php?class_id=${classId}&exam_id=${examId}`);
  if (!data.subjects.length) {
    $('#grid').innerHTML = msg('Is class/exam ke subjects set nahi hain — Admin Setup me class subjects aur exam max marks set kare.', false);
    return;
  }
  if (!data.students.length) { $('#grid').innerHTML = msg('Is class me students nahi hain.', false); return; }

  $('#grid').innerHTML = `
    <p style="color:#5b6b7c;font-size:13px">Absent ke liye <b>A</b> likho. Khaali chhoda to marks delete ho jayenge.</p>
    <div id="saveMsg"></div>
    <form id="marksForm"><div style="overflow-x:auto">
    <table class="register">
      <thead><tr><th>Roll</th><th style="text-align:left">Student</th>
      ${data.subjects.map((s, i) => `<th class="${i === data.subjects.length - 1 ? 'sep' : ''}">${esc(s.subject_name)}<br><small>/${fmt(s.max_marks)}</small></th>`).join('')}
      </tr></thead><tbody>
      ${data.students.map(stu => `<tr>
        <td>${stu.roll_no}</td><td class="name">${esc(stu.student_name)}</td>
        ${data.subjects.map((s, i) => {
          const m = data.marks[stu.id]?.[s.subject_id];
          const val = m ? (m.absent ? 'A' : fmt(m.marks)) : '';
          return `<td class="${i === data.subjects.length - 1 ? 'sep' : ''}">
            <input name="m_${stu.id}_${s.subject_id}" value="${esc(val)}"
                   style="width:64px;text-align:center" inputmode="decimal"></td>`;
        }).join('')}
      </tr>`).join('')}
      </tbody></table></div>
      <button class="btn" style="margin-top:14px">Save Marks</button>
    </form>`;
  $('#marksForm').onsubmit = async (ev) => {
    ev.preventDefault();
    const marks = {};
    ev.target.querySelectorAll('input[name^="m_"]').forEach(inp => {
      const [, sid, subid] = inp.name.split('_');
      (marks[sid] = marks[sid] || {})[subid] = inp.value.trim();
    });
    try {
      const r = await api('/marks.php', { method: 'POST', body: { class_id: classId, exam_id: examId, marks } });
      $('#saveMsg').innerHTML = msg(`${r.saved} marks save ho gaye.`);
    } catch (e) { $('#saveMsg').innerHTML = msg(e.message, false); }
  };
}

// ---------------- Register ----------------
async function viewRegister(params = {}) {
  const classId = params.classId || state.classes[0]?.id;
  const examId = params.examId || state.exams[0]?.id;
  app.innerHTML = `<div class="card"><h2>Result Register</h2>${pickerHtml(classId, examId)}<div id="reg">Loading…</div></div>`;
  const reload = () => viewRegister({ classId: +$('#selClass').value, examId: +$('#selExam').value });
  $('#selClass').onchange = reload; $('#selExam').onchange = reload;
  if (!classId || !examId) { $('#reg').innerHTML = msg('Pehle Setup me class/exam banao.', false); return; }

  const d = await api(`/register.php?class_id=${classId}&exam_id=${examId}`);
  $('#reg').innerHTML = `
    <div class="no-print" style="margin-bottom:10px">
      <button class="btn small" onclick="window.print()">Print</button>
      <button class="btn small ghost" id="csvBtn">CSV Download</button>
    </div>
    <h3 style="text-align:center;color:#1e3a5f">${esc(state.school?.name || '')}</h3>
    <p style="text-align:center;margin:4px 0 12px">
      Class ${esc(d.class.class_name)}-${esc(d.class.section)} · ${esc(d.exam.exam_name)} · Session ${esc(d.exam.session)}</p>
    <div style="overflow-x:auto"><table class="register">
      <thead><tr><th>Roll</th><th style="text-align:left">Student Name</th>
      ${d.subjects.map((s, i) => `<th class="${i === d.subjects.length - 1 ? 'sep' : ''}">${esc(s.subject_name)}<br><small>/${fmt(s.max_marks)}</small></th>`).join('')}
      <th>Total<br><small>/${fmt(d.grand_max)}</small></th><th>%</th><th>Grade</th><th>Rank</th><th>Result</th></tr></thead>
      <tbody>
      ${d.rows.map(r => `<tr>
        <td>${r.roll_no}</td><td class="name">${esc(r.student_name)}</td>
        ${r.cells.map((c, i) => `<td class="${i === r.cells.length - 1 ? 'sep' : ''}">${c === null ? '' : (c === 'ABS' ? '<span class="absent">ABS</span>' : fmt(c))}</td>`).join('')}
        <td><b>${fmt(r.total)}</b></td><td>${r.percent}</td><td>${esc(r.grade)}</td>
        <td>${r.rank}</td><td>${esc(r.result)}</td></tr>`).join('')}
      </tbody></table></div>`;
  $('#csvBtn').onclick = () => {
    const head = ['Roll', 'Student Name', 'Father Name', ...d.subjects.map(s => s.subject_name),
                  'Total', 'Percent', 'Grade', 'Rank', 'Result'];
    const lines = [head.join(',')];
    d.rows.forEach(r => lines.push([r.roll_no, `"${r.student_name}"`, `"${r.father_name || ''}"`,
      ...r.cells.map(c => c === null ? '' : c), r.total, r.percent, r.grade, r.rank, r.result].join(',')));
    const blob = new Blob(['\ufeff' + lines.join('\n')], { type: 'text/csv;charset=utf-8' });
    const a = document.createElement('a');
    a.href = URL.createObjectURL(blob);
    a.download = `register-${d.class.class_name}-${d.exam.exam_name}.csv`;
    a.click();
  };
}

// ---------------- Students ----------------
async function viewStudents(params = {}) {
  const classId = params.classId || state.classes[0]?.id;
  const isAdmin = state.user.role === 'admin';
  app.innerHTML = `<div class="card"><h2>Students</h2>
    <div class="row" style="margin-bottom:12px"><div><label>Class</label>
    <select id="selClass">${classOptions(classId)}</select></div></div>
    <div id="list">Loading…</div></div>`;
  $('#selClass').onchange = () => viewStudents({ classId: +$('#selClass').value });
  if (!classId) { $('#list').innerHTML = msg('Koi class assign nahi hai.', false); return; }
  const d = await api(`/students.php?class_id=${classId}`);
  if (!d.students.length) { $('#list').innerHTML = msg('Is class me students nahi hain.', false); return; }
  $('#list').innerHTML = `<div id="stuMsg"></div><table class="register">
    <thead><tr><th>Roll</th><th style="text-align:left">Student Name</th>
    <th style="text-align:left">Father Name</th><th>Status</th>${isAdmin ? '<th>Action</th>' : ''}</tr></thead>
    <tbody>${d.students.map(s => `<tr style="${s.status === 'left' ? 'opacity:.5' : ''}" data-id="${s.id}">
      ${isAdmin ? `
      <td><input class="f-roll" type="number" value="${s.roll_no}" style="width:70px;text-align:center"></td>
      <td><input class="f-name" value="${esc(s.student_name)}"></td>
      <td><input class="f-father" value="${esc(s.father_name || '')}"></td>
      <td>${s.status === 'active' ? 'Active' : 'Left'}</td>
      <td style="white-space:nowrap">
        <button class="btn small act-save">Save</button>
        <button class="btn small ghost act-left">${s.status === 'active' ? 'Left Mark' : 'Wapas Active'}</button>
      </td>` : `
      <td>${s.roll_no}</td><td class="name">${esc(s.student_name)}</td>
      <td style="text-align:left">${esc(s.father_name || '')}</td>
      <td>${s.status === 'active' ? 'Active' : 'Left'}</td>`}
    </tr>`).join('')}</tbody></table>`;
  if (isAdmin) {
    app.querySelectorAll('.act-save').forEach(b => b.onclick = async () => {
      const tr = b.closest('tr');
      try {
        await api('/students.php', { method: 'POST', body: { action: 'update',
          student_id: +tr.dataset.id, roll_no: +$('.f-roll', tr).value,
          student_name: $('.f-name', tr).value, father_name: $('.f-father', tr).value } });
        $('#stuMsg').innerHTML = msg('Student update ho gaya.');
      } catch (e) { $('#stuMsg').innerHTML = msg(e.message, false); }
    });
    app.querySelectorAll('.act-left').forEach(b => b.onclick = async () => {
      const tr = b.closest('tr');
      await api('/students.php', { method: 'POST', body: { action: 'toggle_left', student_id: +tr.dataset.id } });
      viewStudents({ classId });
    });
  }
}

// ---------------- Setup (Admin) ----------------
async function viewSetup() {
  const d = await api('/setup.php');
  const classOpts = d.classes.map(c => `<option value="${c.id}">${esc(c.class_name)}-${esc(c.section)}</option>`).join('');
  const examOpts = d.exams.map(e => `<option value="${e.id}">${esc(e.exam_name)}</option>`).join('');
  app.innerHTML = `<div id="setupMsg"></div>
  <div class="grid">
    <div class="card"><h2>Add Class</h2><form data-action="add_class">
      <label>Class Name</label><input name="class_name" placeholder="3rd" required>
      <label style="margin-top:8px">Section</label><input name="section" value="A">
      <label style="margin-top:8px">Order</label><input name="sort_order" type="number" value="0">
      <button class="btn" style="margin-top:12px">Add Class</button></form></div>
    <div class="card"><h2>Add Subject</h2><form data-action="add_subject">
      <label>Subject Name</label><input name="subject_name" placeholder="Hindi" required>
      <label style="margin-top:8px">Order</label><input name="sort_order" type="number" value="0">
      <button class="btn" style="margin-top:12px">Add Subject</button></form></div>
    <div class="card"><h2>Add Exam</h2><form data-action="add_exam">
      <label>Exam Name</label><input name="exam_name" placeholder="1st Unit Test" required>
      <label style="margin-top:8px">Order</label><input name="sort_order" type="number" value="0">
      <button class="btn" style="margin-top:12px">Add Exam</button></form></div>
  </div>
  <div class="card"><h2>Class ke Subjects</h2>
    <div class="row" style="margin-bottom:12px"><div><label>Class chuno</label>
    <select id="csClass">${classOpts}</select></div></div>
    <div class="row" id="csList"></div>
    <button class="btn" id="csSave" style="margin-top:12px">Save Subjects</button></div>
  <div class="card"><h2>Exam ke Max Marks</h2>
    <div class="row" style="margin-bottom:12px"><div><label>Exam chuno</label>
    <select id="emExam">${examOpts}</select></div></div>
    <div class="row" id="emList"></div>
    <button class="btn" id="emSave" style="margin-top:12px">Save Max Marks</button></div>
  <div class="card"><h2>Students Add Karo (bulk paste)</h2>
    <p style="color:#5b6b7c;font-size:13px">Ek line = ek student: <code>RollNo, Student Name, Father Name</code></p>
    <form data-action="add_students">
      <label>Class</label><select name="class_id">${classOpts}</select>
      <label style="margin-top:10px">Student list</label>
      <textarea name="student_list" rows="10" placeholder="1, Aarav Kumar, Ramesh Kumar"></textarea>
      <button class="btn" style="margin-top:12px">Save Students</button></form></div>`;

  const note = (t, ok = true) => { $('#setupMsg').innerHTML = msg(t, ok); window.scrollTo(0, 0); };
  app.querySelectorAll('form[data-action]').forEach(f => f.onsubmit = async (ev) => {
    ev.preventDefault();
    const body = { action: f.dataset.action };
    new FormData(f).forEach((v, k) => body[k] = v);
    try { const r = await api('/setup.php', { method: 'POST', body }); note(r.message); viewSetup(); }
    catch (e) { note(e.message, false); }
  });

  const renderCs = () => {
    const cid = +$('#csClass').value;
    const have = d.class_subjects[cid] || [];
    $('#csList').innerHTML = d.subjects.map(s =>
      `<label style="flex:0 0 auto;font-weight:500">
        <input type="checkbox" value="${s.id}" ${have.includes(+s.id) ? 'checked' : ''} style="width:auto">
        ${esc(s.subject_name)}</label>`).join('');
  };
  $('#csClass').onchange = renderCs; renderCs();
  $('#csSave').onclick = async () => {
    const ids = [...$('#csList').querySelectorAll('input:checked')].map(i => +i.value);
    try {
      const r = await api('/setup.php', { method: 'POST',
        body: { action: 'class_subjects', class_id: +$('#csClass').value, subject_ids: ids } });
      note(r.message);
    } catch (e) { note(e.message, false); }
  };

  const renderEm = () => {
    const eid = +$('#emExam').value;
    const have = d.exam_max[eid] || {};
    $('#emList').innerHTML = d.subjects.map(s =>
      `<div style="min-width:130px"><label>${esc(s.subject_name)}</label>
       <input type="number" step="any" min="0" data-sub="${s.id}" value="${have[s.id] ?? ''}" placeholder="100"></div>`).join('');
  };
  $('#emExam').onchange = renderEm; renderEm();
  $('#emSave').onclick = async () => {
    const max = {};
    $('#emList').querySelectorAll('input[data-sub]').forEach(i => { if (i.value !== '') max[i.dataset.sub] = +i.value; });
    try {
      const r = await api('/setup.php', { method: 'POST',
        body: { action: 'exam_max_marks', exam_id: +$('#emExam').value, max_marks: max } });
      note(r.message);
    } catch (e) { note(e.message, false); }
  };
}

// ---------------- Teachers (Admin) ----------------
async function viewTeachers() {
  const d = await api('/users.php');
  const className = {};
  d.classes.forEach(c => className[c.id] = `${c.class_name}-${c.section}`);
  app.innerHTML = `<div id="tMsg"></div>
  <div class="card"><h2>Naya Teacher / Admin Banao</h2>
    <form id="createUser" class="row">
      <div><label>Naam</label><input name="display_name" placeholder="Ramesh Sir" required></div>
      <div><label>Username</label><input name="username" placeholder="ramesh" required></div>
      <div><label>Password</label><input name="password" type="text" placeholder="kam se kam 6 character" required></div>
      <div><label>Role</label><select name="role">
        <option value="teacher">Teacher</option><option value="admin">Admin</option></select></div>
      <div style="flex:0 0 auto"><button class="btn">Create</button></div>
    </form></div>
  <div class="card"><h2>Users</h2><table class="register">
    <thead><tr><th style="text-align:left">Naam</th><th>Username</th><th>Role</th><th>Classes</th><th>Status</th><th>Action</th></tr></thead>
    <tbody>${d.users.map(u => `
      <tr data-id="${u.id}">
        <td class="name">${esc(u.display_name)}</td><td>${esc(u.username)}</td>
        <td>${u.role === 'admin' ? '<b>Admin</b>' : 'Teacher'}</td>
        <td>${u.role === 'admin' ? 'Sab classes' : esc(u.class_ids.map(id => className[id] || id).join(', ') || '—')}</td>
        <td>${u.is_active ? 'Active' : '<span style="color:#b3261e">Band</span>'}</td>
        <td><button class="btn small ghost act-toggle">${u.is_active ? 'Band Karo' : 'Chalu Karo'}</button></td>
      </tr>
      ${u.role === 'teacher' ? `<tr data-id="${u.id}"><td colspan="6" style="text-align:left;background:#fbfcfe">
        <div class="row" style="align-items:center">
          <span style="font-weight:700;color:#1e3a5f">${esc(u.display_name)} ki classes:</span>
          ${d.classes.map(c => `<label style="flex:0 0 auto;font-weight:500">
            <input type="checkbox" class="cls-check" value="${c.id}"
              ${u.class_ids.includes(+c.id) ? 'checked' : ''} style="width:auto">
            ${esc(c.class_name)}-${esc(c.section)}</label>`).join('')}
          <button class="btn small act-assign">Save</button>
        </div>
        <div class="row" style="align-items:center;margin-top:8px">
          <div style="max-width:240px"><input class="new-pass" type="text" placeholder="Naya password"></div>
          <button class="btn small ghost act-reset">Password Reset</button>
        </div></td></tr>` : ''}`).join('')}
    </tbody></table></div>`;

  const note = (t, ok = true) => { $('#tMsg').innerHTML = msg(t, ok); };
  $('#createUser').onsubmit = async (ev) => {
    ev.preventDefault();
    const body = { action: 'create' };
    new FormData(ev.target).forEach((v, k) => body[k] = v);
    try { await api('/users.php', { method: 'POST', body }); viewTeachers(); }
    catch (e) { note(e.message, false); }
  };
  app.querySelectorAll('.act-toggle').forEach(b => b.onclick = async () => {
    try {
      await api('/users.php', { method: 'POST',
        body: { action: 'toggle_active', user_id: +b.closest('tr').dataset.id } });
      viewTeachers();
    } catch (e) { note(e.message, false); }
  });
  app.querySelectorAll('.act-assign').forEach(b => b.onclick = async () => {
    const tr = b.closest('tr');
    const ids = [...tr.querySelectorAll('.cls-check:checked')].map(i => +i.value);
    try {
      await api('/users.php', { method: 'POST',
        body: { action: 'assign', user_id: +tr.dataset.id, class_ids: ids } });
      note('Teacher ki classes save ho gayin.'); viewTeachers();
    } catch (e) { note(e.message, false); }
  });
  app.querySelectorAll('.act-reset').forEach(b => b.onclick = async () => {
    const tr = b.closest('tr');
    try {
      await api('/users.php', { method: 'POST', body: { action: 'reset_password',
        user_id: +tr.dataset.id, password: $('.new-pass', tr).value } });
      note('Password reset ho gaya.');
    } catch (e) { note(e.message, false); }
  });
}

// ---------------- Password ----------------
function viewPassword() {
  app.innerHTML = `<div class="card" style="max-width:460px;margin:30px auto">
    <h2>Password Badlo</h2><div id="pMsg"></div>
    <form id="passForm">
      <label>Current Password</label><input type="password" name="current" required>
      <label style="margin-top:10px">Naya Password</label><input type="password" name="newp" required>
      <label style="margin-top:10px">Naya Password (dobara)</label><input type="password" name="confirm" required>
      <button class="btn" style="margin-top:16px;width:100%">Password Badlo</button>
    </form></div>`;
  $('#passForm').onsubmit = async (ev) => {
    ev.preventDefault();
    const fd = new FormData(ev.target);
    if (fd.get('newp') !== fd.get('confirm')) {
      $('#pMsg').innerHTML = msg('Naya password aur confirm match nahi kar rahe.', false); return;
    }
    try {
      await api('/change_password.php', { method: 'POST', body: {
        current_password: fd.get('current'), new_password: fd.get('newp') } });
      $('#pMsg').innerHTML = msg('Password badal gaya.');
    } catch (e) { $('#pMsg').innerHTML = msg(e.message, false); }
  };
}

// ---------------- Router / boot ----------------
const views = { dashboard: viewDashboard, marks: viewMarks, register: viewRegister,
                students: viewStudents, setup: viewSetup, teachers: viewTeachers, password: viewPassword };

async function show(name, params) {
  try { await views[name](params); }
  catch (e) { if (state.token) app.innerHTML = msg(e.message, false); }
}

async function boot() {
  const d = await api('/bootstrap.php');
  state.user = d.user; state.classes = d.classes; state.exams = d.exams; state.school = d.school;
  $('#schoolName').textContent = d.school.name;
  $('#schoolSub').textContent = `${d.school.tagline} · Session ${d.school.session} · ${d.user.role === 'admin' ? 'Admin Panel' : 'Teacher Panel'}`;
  $('#nav').style.display = '';
  document.querySelectorAll('.admin-only').forEach(a =>
    a.style.display = d.user.role === 'admin' ? '' : 'none');
  $('#logoutBtn').textContent = `Logout (${d.user.display_name})`;
  show('dashboard');
}

document.querySelectorAll('#nav a[data-view]').forEach(a =>
  a.onclick = (ev) => { ev.preventDefault(); show(a.dataset.view); });
$('#logoutBtn').onclick = (ev) => { ev.preventDefault(); logout(true); };

if (state.token) { boot().catch(() => viewLogin()); }
else viewLogin();
