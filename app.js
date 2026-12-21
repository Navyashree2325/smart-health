/* =====================================================================
   Smart Health Camp Management System — Static Web Edition (Zero Backend)
   Runs directly in any browser / GitHub Pages using localStorage.
   ===================================================================== */
(function () {
  'use strict';

  const STORAGE_KEY = 'shc_vtu_db_v1';
  const SESSION_KEY = 'shc_vtu_session_v1';

  // -------------------- Utilities --------------------
  function esc(val) {
    return String(val ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function addDays(days) {
    const d = new Date();
    d.setDate(d.getDate() + days);
    return d.toISOString().slice(0, 10);
  }

  function todayISO() {
    return new Date().toISOString().slice(0, 10);
  }

  function formatDate(iso) {
    if (!iso) return '—';
    const d = new Date(iso.length === 10 ? iso + 'T00:00:00' : iso);
    if (isNaN(d.getTime())) return esc(iso);
    return d.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' });
  }

  function formatTime(t) {
    if (!t) return 'All Day';
    const parts = t.split(':');
    if (parts.length < 2) return esc(t);
    let h = parseInt(parts[0], 10);
    const m = parts[1];
    const ampm = h >= 12 ? 'PM' : 'AM';
    h = h % 12 || 12;
    return `${String(h).padStart(2, '0')}:${m} ${ampm}`;
  }

  function calcBMI(weightKg, heightCm) {
    const w = parseFloat(weightKg);
    const h = parseFloat(heightCm);
    if (!w || !h || w <= 0 || h <= 0) return { bmi: null, category: null };
    const hm = h / 100;
    const bmi = Math.round((w / (hm * hm)) * 10) / 10;
    let category = 'Obese';
    if (bmi < 18.5) category = 'Underweight';
    else if (bmi < 25) category = 'Normal';
    else if (bmi < 30) category = 'Overweight';
    return { bmi, category };
  }

  function badgeClass(status) {
    switch (String(status || '').toLowerCase().trim()) {
      case 'completed':
      case 'normal':
        return 'badge-success';
      case 'checked in':
      case 'ongoing':
        return 'badge-info';
      case 'booked':
      case 'upcoming':
        return 'badge-primary';
      case 'cancelled':
      case 'obese':
        return 'badge-danger';
      case 'overweight':
      case 'underweight':
        return 'badge-warning';
      default:
        return 'badge-neutral';
    }
  }

  function makeTokenCode(campId, tokenNo) {
    return `SHC-${String(campId).padStart(3, '0')}-${String(tokenNo).padStart(3, '0')}`;
  }

  function renderCode39SVG(text, height = 56, barUnit = 2) {
    const patterns = {
      '0': 'nnnwwnwnn', '1': 'wnnwnnnnw', '2': 'nnwwnnnnw', '3': 'wnwwnnnnn',
      '4': 'nnnwwnnnw', '5': 'wnnwwnnnn', '6': 'nnwwwnnnn', '7': 'nnnwnnwnw',
      '8': 'wnnwnnwnn', '9': 'nnwwnnwnn', 'A': 'wnnnnwnnw', 'B': 'nnwnnwnnw',
      'C': 'wnwnnwnnn', 'D': 'nnnnwwnnw', 'E': 'wnnnwwnnn', 'F': 'nnwnwwnnn',
      'G': 'nnnnnwwnw', 'H': 'wnnnnwwnn', 'I': 'nnwnnwwnn', 'J': 'nnnnwwwnn',
      'K': 'wnnnnnnww', 'L': 'nnwnnnnww', 'M': 'wnwnnnnwn', 'N': 'nnnnwnnww',
      'O': 'wnnnwnnwn', 'P': 'nnwnwnnwn', 'Q': 'nnnnnnwww', 'R': 'wnnnnnwwn',
      'S': 'nnwnnnwwn', 'T': 'nnnnwnwwn', 'U': 'wwnnnnnnw', 'V': 'nwwnnnnnw',
      'W': 'wwwnnnnnn', 'X': 'nwnnwnnnw', 'Y': 'wwnnwnnnn', 'Z': 'nwwnwnnnn',
      '-': 'nwnnnnwnw', '.': 'wwnnnnwnn', ' ': 'nwwnnnwnn', '*': 'nwnnwnwnn',
    };
    const clean = String(text || '').toUpperCase().replace(/[^0-9A-Z\-. ]/g, '');
    const encoded = `*${clean}*`;
    const rects = [];
    let x = 8;
    const wide = barUnit * 3;
    const narrow = barUnit;

    for (let i = 0; i < encoded.length; i++) {
      const pat = patterns[encoded[i]] || patterns[' '];
      for (let j = 0; j < 9; j++) {
        const w = pat[j] === 'w' ? wide : narrow;
        if (j % 2 === 0) {
          rects.push(`<rect x="${x}" y="0" width="${w}" height="${height}" fill="#0f2b3d"/>`);
        }
        x += w;
      }
      x += narrow;
    }
    const totalW = x + 8;
    return `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ${totalW} ${height}" width="100%" height="${height}" style="max-width:${totalW}px" role="img" aria-label="Barcode ${esc(clean)}"><rect width="${totalW}" height="${height}" fill="#ffffff"/>${rects.join('')}</svg>`;
  }

  // -------------------- Seed & Storage --------------------
  function createSeedData() {
    const d1 = addDays(5);
    const d2 = addDays(12);
    const d3 = addDays(20);
    const dPast = addDays(-7);

    return {
      nextIds: { user: 7, camp: 5, appointment: 6, record: 3, feedback: 3 },
      users: [
        { id: 1, name: 'System Admin', email: 'admin@healthcamp.local', password: 'Admin@123', role: 'admin', phone: '9876500001', gender: 'Other', age: 35, specialization: null },
        { id: 2, name: 'Dr. Ananya Rao', email: 'ananya@healthcamp.local', password: 'Doctor@123', role: 'doctor', phone: '9876500011', gender: 'Female', age: 38, specialization: 'General Medicine' },
        { id: 3, name: 'Dr. Karthik Shetty', email: 'karthik@healthcamp.local', password: 'Doctor@123', role: 'doctor', phone: '9876500012', gender: 'Male', age: 42, specialization: 'Cardiology & Diabetology' },
        { id: 4, name: 'Gagan Deep', email: 'gagan@healthcamp.local', password: 'Patient@123', role: 'patient', phone: '9876511101', gender: 'Male', age: 20, specialization: null },
        { id: 5, name: 'Priya Nair', email: 'priya@healthcamp.local', password: 'Patient@123', role: 'patient', phone: '9876511102', gender: 'Female', age: 24, specialization: null },
        { id: 6, name: 'Rohan Kulkarni', email: 'rohan@healthcamp.local', password: 'Patient@123', role: 'patient', phone: '9876511103', gender: 'Male', age: 29, specialization: null },
      ],
      camps: [
        {
          id: 1,
          title: 'Campus General Health & Wellness Camp',
          description: 'Free routine physical checkup including vitals screening, BMI assessment, and general consultation for students and staff.',
          camp_date: d1, camp_time: '09:00', location: 'College Auditorium, Main Block',
          services: 'BP Check, BMI, Temperature, Consultation', max_capacity: 60, doctor_id: 2, status: 'Upcoming'
        },
        {
          id: 2,
          title: 'Heart & Diabetes Screening Drive',
          description: 'Preventive screening for blood sugar, blood pressure, and cardiac risk counselling by specialist doctors.',
          camp_date: d2, camp_time: '08:30', location: 'Community Health Centre, Jayanagar',
          services: 'Blood Sugar, BP, ECG, Diet Counselling', max_capacity: 50, doctor_id: 3, status: 'Upcoming'
        },
        {
          id: 3,
          title: 'Eye & Dental Awareness Camp',
          description: 'Comprehensive vision testing, dental checkup, and oral hygiene awareness program open to local residents.',
          camp_date: d3, camp_time: '10:00', location: 'City Youth Club Hall, Malleshwaram',
          services: 'Vision Test, Dental Check, Oral Hygiene', max_capacity: 80, doctor_id: 2, status: 'Upcoming'
        },
        {
          id: 4,
          title: 'Rural Primary Health Outreach',
          description: 'Completed outreach camp providing essential checkups, fever screening, and preventive health guidance.',
          camp_date: dPast, camp_time: '09:00', location: 'Gram Panchayat Hall, Devanahalli',
          services: 'General Checkup, BP, Sugar, Medicine', max_capacity: 40, doctor_id: 3, status: 'Completed'
        },
      ],
      appointments: [
        { id: 1, patient_id: 4, camp_id: 4, token_no: 1, token_code: makeTokenCode(4, 1), status: 'Completed', created_at: addDays(-9) },
        { id: 2, patient_id: 5, camp_id: 4, token_no: 2, token_code: makeTokenCode(4, 2), status: 'Completed', created_at: addDays(-8) },
        { id: 3, patient_id: 6, camp_id: 1, token_no: 1, token_code: makeTokenCode(1, 1), status: 'Checked In', created_at: addDays(-1) },
        { id: 4, patient_id: 4, camp_id: 1, token_no: 2, token_code: makeTokenCode(1, 2), status: 'Booked', created_at: todayISO() },
        { id: 5, patient_id: 5, camp_id: 2, token_no: 1, token_code: makeTokenCode(2, 1), status: 'Booked', created_at: todayISO() },
      ],
      records: [
        {
          id: 1, appointment_id: 1, blood_pressure: '118/78', heart_rate: 74, blood_sugar: '92 mg/dL (Fasting)',
          temperature: 36.7, weight: 66.0, height: 173.0, bmi: 22.1, bmi_category: 'Normal',
          notes: 'All vitals are within normal range. Maintain regular exercise and hydration.',
          prescription: 'Multivitamin OD for 15 days. Drink 2.5-3L water daily.',
          follow_up_date: addDays(60), doctor_id: 3, updated_at: addDays(-7)
        },
        {
          id: 2, appointment_id: 2, blood_pressure: '126/82', heart_rate: 82, blood_sugar: '114 mg/dL (Random)',
          temperature: 36.8, weight: 68.5, height: 160.0, bmi: 26.8, bmi_category: 'Overweight',
          notes: 'Slightly elevated BMI. Recommended brisk walking 30 mins daily and balanced low-sugar diet.',
          prescription: 'No medication required. Repeat BMI & BP check at next camp.',
          follow_up_date: addDays(30), doctor_id: 3, updated_at: addDays(-7)
        },
      ],
      feedback: [
        { id: 1, camp_id: 4, patient_id: 4, rating: 5, comments: 'Very well organized camp! Token queue saved a lot of waiting time.', created_at: addDays(-6) },
        { id: 2, camp_id: 4, patient_id: 5, rating: 4, comments: 'Helpful doctors and clear digital report. Would appreciate more seating.', created_at: addDays(-6) },
      ],
    };
  }

  function loadDB() {
    try {
      const raw = localStorage.getItem(STORAGE_KEY);
      if (raw) {
        const parsed = JSON.parse(raw);
        if (parsed && Array.isArray(parsed.users) && Array.isArray(parsed.camps)) {
          return parsed;
        }
      }
    } catch (_) { /* ignore */ }
    const seed = createSeedData();
    saveDB(seed);
    return seed;
  }

  function saveDB(db) {
    localStorage.setItem(STORAGE_KEY, JSON.stringify(db));
  }

  function currentUser() {
    try {
      const uid = JSON.parse(localStorage.getItem(SESSION_KEY) || 'null');
      if (!uid) return null;
      const db = loadDB();
      return db.users.find(u => u.id === uid) || null;
    } catch (_) {
      return null;
    }
  }

  function setSession(userId) {
    if (userId === null) localStorage.removeItem(SESSION_KEY);
    else localStorage.setItem(SESSION_KEY, JSON.stringify(userId));
  }

  function dashboardRouteFor(user) {
    if (!user) return 'login';
    if (user.role === 'admin') return 'admin';
    if (user.role === 'doctor') return 'doctor';
    return 'patient';
  }

  // -------------------- Flash & Modal --------------------
  let flashState = null;

  function showFlash(type, message) {
    flashState = { type, message };
    renderFlash();
  }

  function renderFlash() {
    const el = document.getElementById('flashBanner');
    if (!flashState) {
      el.className = 'hidden';
      el.textContent = '';
      return;
    }
    el.className = `alert alert-${flashState.type === 'error' ? 'error' : 'success'}`;
    el.textContent = flashState.message;
  }

  function openModal(html) {
    const root = document.getElementById('modalRoot');
    const box = document.getElementById('modalBox');
    box.innerHTML = html;
    root.classList.remove('hidden');
    root.setAttribute('aria-hidden', 'false');
  }

  function closeModal() {
    const root = document.getElementById('modalRoot');
    const box = document.getElementById('modalBox');
    box.innerHTML = '';
    root.classList.add('hidden');
    root.setAttribute('aria-hidden', 'true');
  }

  // -------------------- Queries --------------------
  function getCampBookedCount(db, campId) {
    return db.appointments.filter(a => a.camp_id === campId && a.status !== 'Cancelled').length;
  }

  function findUser(db, id) {
    return db.users.find(u => u.id === id) || null;
  }

  function findCamp(db, id) {
    return db.camps.find(c => c.id === id) || null;
  }

  function findRecordByAppt(db, apptId) {
    return db.records.find(r => r.appointment_id === apptId) || null;
  }

  // -------------------- Navigation --------------------
  function renderNav(route) {
    const nav = document.getElementById('siteNav');
    const user = currentUser();
    let html = `
      <a href="#home" class="${route === 'home' ? 'active' : ''}">Home</a>
      <a href="#camps" class="${route === 'camps' ? 'active' : ''}">Health Camps</a>
    `;
    if (user) {
      const dash = dashboardRouteFor(user);
      const label = user.role.charAt(0).toUpperCase() + user.role.slice(1) + ' Dashboard';
      html += `
        <a href="#${dash}" class="${route === dash ? 'active' : ''}">${esc(label)}</a>
        <span class="nav-user">
          <span class="role-dot role-${esc(user.role)}"></span>
          ${esc(user.name)}
        </span>
        <a href="#logout" id="logoutLink" class="nav-btn nav-btn-outline">Logout</a>
      `;
    } else {
      html += `
        <a href="#login" class="${route === 'login' ? 'active' : ''}">Login</a>
        <a href="#register" class="nav-btn">Register</a>
      `;
    }
    nav.innerHTML = html;

    const logoutLink = document.getElementById('logoutLink');
    if (logoutLink) {
      logoutLink.addEventListener('click', (e) => {
        e.preventDefault();
        setSession(null);
        showFlash('success', 'Logged out successfully.');
        navigate('home');
      });
    }
  }

  // -------------------- Views --------------------
  function renderHome() {
    const db = loadDB();
    const user = currentUser();
    const activeCampsCount = db.camps.filter(c => c.status !== 'Cancelled').length;
    const patientCount = db.users.filter(u => u.role === 'patient').length;
    const doctorCount = db.users.filter(u => u.role === 'doctor').length;
    const recordCount = db.records.length;

    const today = todayISO();
    const featured = db.camps
      .filter(c => c.camp_date >= today && (c.status === 'Upcoming' || c.status === 'Ongoing'))
      .sort((a, b) => a.camp_date.localeCompare(b.camp_date))
      .slice(0, 3);

    const app = document.getElementById('app');
    app.innerHTML = `
      <section class="hero">
        <div>
          <span class="hero-eyebrow">Community Healthcare Portal</span>
          <h1>Smarter Health Camps. Healthier Communities.</h1>
          <p>
            Digitize camp registration, automate token-based queues, track patient vitals &amp; BMI,
            and print verified appointment slips — all running right in your browser.
          </p>
          <div class="hero-actions">
            <a class="btn btn-light" href="#camps">Explore Health Camps</a>
            ${user
              ? `<a class="btn btn-outline-light" href="#${dashboardRouteFor(user)}">Open My Dashboard</a>`
              : `<a class="btn btn-outline-light" href="#register">Patient Registration</a>`}
          </div>
        </div>
        <div class="hero-panel">
          <div class="hero-panel-grid">
            <div class="hero-stat"><strong>${activeCampsCount}</strong><span>Health Camps</span></div>
            <div class="hero-stat"><strong>${patientCount}</strong><span>Registered Patients</span></div>
            <div class="hero-stat"><strong>${doctorCount}</strong><span>Verified Doctors</span></div>
            <div class="hero-stat"><strong>${recordCount}</strong><span>Digital Checkups</span></div>
          </div>
        </div>
      </section>

      <div class="grid mb-16">
        <div class="card step-card mb-0">
          <div class="step-num">1</div>
          <h3>Register &amp; Book Online</h3>
          <p class="muted mb-0">Patients create an account, search camps by location or service, and book a slot with real-time capacity tracking.</p>
        </div>
        <div class="card step-card mb-0">
          <div class="step-num">2</div>
          <h3>Token Slip &amp; Queue</h3>
          <p class="muted mb-0">Every booking generates a sequential token number and printable barcode pass to eliminate long camp queues.</p>
        </div>
        <div class="card step-card mb-0">
          <div class="step-num">3</div>
          <h3>Digital Vitals &amp; Reports</h3>
          <p class="muted mb-0">Assigned doctors record BP, heart rate, blood sugar, BMI, and prescriptions. Patients view or print reports anytime.</p>
        </div>
      </div>

      <section class="mt-16">
        <div class="card-header">
          <h2>Upcoming Health Camps</h2>
          <a href="#camps" class="btn btn-outline btn-sm">View All Camps</a>
        </div>
        ${featured.length === 0
          ? `<div class="card"><p class="mb-0">No upcoming camps published yet.</p></div>`
          : `<div class="grid">${featured.map(c => renderCampCardHTML(db, c, user)).join('')}</div>`}
      </section>
    `;
    bindCampCardActions();
  }

  function renderCampCardHTML(db, c, user) {
    const booked = getCampBookedCount(db, c.id);
    const cap = Math.max(1, c.max_capacity);
    const pct = Math.min(100, Math.round((booked / cap) * 100));
    const doc = c.doctor_id ? findUser(db, c.doctor_id) : null;
    const services = (c.services || '').split(',').map(s => s.trim()).filter(Boolean);
    const isBookable = (c.status === 'Upcoming' || c.status === 'Ongoing') && c.camp_date >= todayISO() && booked < cap;
    const alreadyBooked = user && db.appointments.some(a => a.camp_id === c.id && a.patient_id === user.id && a.status !== 'Cancelled');

    let actionHTML = `<span class="badge badge-neutral">${booked >= cap ? 'Full' : esc(c.status)}</span>`;
    if (alreadyBooked) {
      actionHTML = `<span class="badge badge-success">Booked</span>`;
    } else if (isBookable) {
      if (user && user.role === 'patient') {
        actionHTML = `<button type="button" class="btn-sm js-book-camp" data-camp-id="${c.id}">Book Now</button>`;
      } else if (!user) {
        actionHTML = `<a class="btn btn-sm" href="#login">Login to Book</a>`;
      }
    }

    return `
      <article class="camp-card">
        <div class="card-header" style="margin-bottom:6px">
          <span class="badge ${badgeClass(c.status)}">${esc(c.status)}</span>
          <span class="muted text-sm">${esc(formatDate(c.camp_date))}</span>
        </div>
        <h3>${esc(c.title)}</h3>
        ${c.description ? `<p class="muted text-sm" style="margin:4px 0 10px">${esc(c.description)}</p>` : ''}
        <div class="camp-meta">
          <span><strong>Time:</strong> ${esc(formatTime(c.camp_time))}</span>
          <span><strong>Location:</strong> ${esc(c.location)}</span>
          ${doc ? `<span><strong>Doctor:</strong> ${esc(doc.name)}${doc.specialization ? ` (${esc(doc.specialization)})` : ''}</span>` : ''}
        </div>
        ${services.length ? `<div class="service-tags">${services.map(s => `<span class="service-tag">${esc(s)}</span>`).join('')}</div>` : ''}
        <div class="progress-wrap">
          <div class="progress-label"><span>Seats Filled</span><span>${booked} / ${cap}</span></div>
          <div class="progress-bar"><div class="progress-fill ${booked >= cap ? 'full' : ''}" style="width:${pct}%"></div></div>
        </div>
        <div class="camp-footer">
          <span class="muted text-sm">${Math.max(0, cap - booked)} slots left</span>
          ${actionHTML}
        </div>
      </article>
    `;
  }

  let campSearchQuery = '';
  let campStatusFilter = 'active';

  function renderCamps() {
    const db = loadDB();
    const user = currentUser();
    const today = todayISO();

    const filtered = db.camps.filter(c => {
      if (campStatusFilter === 'active') {
        if (!(c.camp_date >= today && (c.status === 'Upcoming' || c.status === 'Ongoing'))) return false;
      } else if (campStatusFilter !== 'all' && c.status !== campStatusFilter) {
        return false;
      }
      if (campSearchQuery.trim() !== '') {
        const q = campSearchQuery.trim().toLowerCase();
        const hay = `${c.title} ${c.location} ${c.services || ''}`.toLowerCase();
        if (!hay.includes(q)) return false;
      }
      return true;
    }).sort((a, b) => a.camp_date.localeCompare(b.camp_date));

    document.getElementById('app').innerHTML = `
      <div class="page-head">
        <div>
          <h1>Health Camps Directory</h1>
          <p>Browse available community health camps, services offered, and remaining slots.</p>
        </div>
        ${user && user.role === 'admin' ? `<a href="#admin" class="btn">+ Manage Camps</a>` : ''}
      </div>

      <form id="campFilterForm" class="card filter-bar" style="padding:14px 16px">
        <input type="search" id="campSearchInput" value="${esc(campSearchQuery)}" placeholder="Search by camp name, location, or service (e.g. eye, BP, sugar)...">
        <select id="campStatusSelect">
          <option value="active" ${campStatusFilter === 'active' ? 'selected' : ''}>Active / Upcoming</option>
          <option value="all" ${campStatusFilter === 'all' ? 'selected' : ''}>All Camps</option>
          <option value="Upcoming" ${campStatusFilter === 'Upcoming' ? 'selected' : ''}>Upcoming</option>
          <option value="Ongoing" ${campStatusFilter === 'Ongoing' ? 'selected' : ''}>Ongoing</option>
          <option value="Completed" ${campStatusFilter === 'Completed' ? 'selected' : ''}>Completed</option>
          <option value="Cancelled" ${campStatusFilter === 'Cancelled' ? 'selected' : ''}>Cancelled</option>
        </select>
        <button type="submit">Filter</button>
        ${(campSearchQuery || campStatusFilter !== 'active') ? `<button type="button" id="resetCampFilter" class="btn btn-outline">Reset</button>` : ''}
      </form>

      ${filtered.length === 0
        ? `<div class="card"><p class="mb-0">No health camps matched your search criteria.</p></div>`
        : `<div class="grid">${filtered.map(c => renderCampCardHTML(db, c, user)).join('')}</div>`}
    `;

    document.getElementById('campFilterForm').addEventListener('submit', (e) => {
      e.preventDefault();
      campSearchQuery = document.getElementById('campSearchInput').value;
      campStatusFilter = document.getElementById('campStatusSelect').value;
      renderCamps();
    });
    const resetBtn = document.getElementById('resetCampFilter');
    if (resetBtn) {
      resetBtn.addEventListener('click', () => {
        campSearchQuery = '';
        campStatusFilter = 'active';
        renderCamps();
      });
    }
    bindCampCardActions();
  }

  function bookCamp(campId) {
    const user = currentUser();
    if (!user || user.role !== 'patient') {
      showFlash('error', 'Please log in as a patient to book a camp.');
      navigate('login');
      return;
    }
    const db = loadDB();
    const camp = findCamp(db, campId);
    if (!camp || camp.camp_date < todayISO() || (camp.status !== 'Upcoming' && camp.status !== 'Ongoing')) {
      showFlash('error', 'This health camp is no longer open for booking.');
      renderCurrentRoute();
      return;
    }
    const existing = db.appointments.find(a => a.camp_id === campId && a.patient_id === user.id);
    const bookedCount = getCampBookedCount(db, campId);

    if (existing && existing.status !== 'Cancelled') {
      showFlash('error', 'You already have an active appointment for this camp.');
      renderCurrentRoute();
      return;
    }
    if (bookedCount >= camp.max_capacity) {
      showFlash('error', 'Sorry, this health camp has reached maximum capacity.');
      renderCurrentRoute();
      return;
    }

    if (existing && existing.status === 'Cancelled') {
      existing.status = 'Booked';
      saveDB(db);
      showFlash('success', `Booking re-activated! Token #${existing.token_no} (${existing.token_code}).`);
    } else {
      const maxTok = db.appointments
        .filter(a => a.camp_id === campId)
        .reduce((m, a) => Math.max(m, a.token_no), 0);
      const tokenNo = maxTok + 1;
      const tokenCode = makeTokenCode(campId, tokenNo);
      db.appointments.push({
        id: db.nextIds.appointment++,
        patient_id: user.id,
        camp_id: campId,
        token_no: tokenNo,
        token_code: tokenCode,
        status: 'Booked',
        created_at: todayISO(),
      });
      saveDB(db);
      showFlash('success', `Booked! Your token is #${tokenNo} (${tokenCode}).`);
    }
    navigate('patient');
  }

  function bindCampCardActions() {
    document.querySelectorAll('.js-book-camp').forEach(btn => {
      btn.addEventListener('click', () => bookCamp(parseInt(btn.dataset.campId, 10)));
    });
  }

  // -------------------- Auth Views --------------------
  function renderLogin() {
    if (currentUser()) {
      navigate(dashboardRouteFor(currentUser()));
      return;
    }
    document.getElementById('app').innerHTML = `
      <div class="auth-wrap">
        <div class="card">
          <h1>Sign In</h1>
          <p class="muted">Access your Admin, Doctor, or Patient dashboard.</p>
          <div id="loginErr"></div>
          <form id="loginForm">
            <div class="form-group">
              <label for="loginEmail">Email Address</label>
              <input id="loginEmail" type="email" required placeholder="name@example.com">
            </div>
            <div class="form-group">
              <label for="loginPassword">Password</label>
              <input id="loginPassword" type="password" required placeholder="Enter your password">
            </div>
            <button type="submit" style="width:100%">Login</button>
          </form>

          <p class="muted text-sm mt-16 mb-0" style="text-align:center">
            New patient? <a href="#register"><strong>Create an account</strong></a>
          </p>

          <div class="demo-box">
            <strong>One-Click Demo Login (Academic Prototype)</strong>
            <div class="quick-demo-btns">
              <button type="button" class="btn-navy btn-sm js-quick-login" data-email="admin@healthcamp.local">Admin Demo</button>
              <button type="button" class="btn-sm js-quick-login" data-email="ananya@healthcamp.local">Doctor Demo</button>
              <button type="button" class="btn-outline btn-sm js-quick-login" data-email="gagan@healthcamp.local">Patient Demo</button>
            </div>
            <table>
              <thead><tr><th>Role</th><th>Email</th><th>Password</th></tr></thead>
              <tbody>
                <tr><td>Admin</td><td><code>admin@healthcamp.local</code></td><td><code>Admin@123</code></td></tr>
                <tr><td>Doctor</td><td><code>ananya@healthcamp.local</code></td><td><code>Doctor@123</code></td></tr>
                <tr><td>Patient</td><td><code>gagan@healthcamp.local</code></td><td><code>Patient@123</code></td></tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    `;

    document.getElementById('loginForm').addEventListener('submit', (e) => {
      e.preventDefault();
      const email = document.getElementById('loginEmail').value.trim().toLowerCase();
      const pass = document.getElementById('loginPassword').value;
      const db = loadDB();
      const user = db.users.find(u => u.email.toLowerCase() === email && u.password === pass);
      if (!user) {
        document.getElementById('loginErr').innerHTML = `<div class="alert alert-error">Incorrect email or password.</div>`;
        return;
      }
      setSession(user.id);
      showFlash('success', `Welcome back, ${user.name}!`);
      navigate(dashboardRouteFor(user));
    });

    document.querySelectorAll('.js-quick-login').forEach(btn => {
      btn.addEventListener('click', () => {
        const db = loadDB();
        const user = db.users.find(u => u.email === btn.dataset.email);
        if (user) {
          setSession(user.id);
          showFlash('success', `Signed in as ${user.name} (${user.role}).`);
          navigate(dashboardRouteFor(user));
        }
      });
    });
  }

  function renderRegister() {
    if (currentUser()) {
      navigate(dashboardRouteFor(currentUser()));
      return;
    }
    document.getElementById('app').innerHTML = `
      <div class="auth-wrap wide">
        <div class="card">
          <h1>Create Patient Account</h1>
          <p class="muted">Register once to book health camps, download token slips, and view your digital checkup reports.</p>
          <div id="regErr"></div>
          <form id="registerForm">
            <div class="form-group">
              <label for="regName">Full Name *</label>
              <input id="regName" required placeholder="e.g. Gagan Deep">
            </div>
            <div class="form-grid">
              <div class="form-group">
                <label for="regEmail">Email Address *</label>
                <input id="regEmail" type="email" required placeholder="name@example.com">
              </div>
              <div class="form-group">
                <label for="regPhone">Phone Number</label>
                <input id="regPhone" placeholder="e.g. 9876543210">
              </div>
            </div>
            <div class="form-grid">
              <div class="form-group">
                <label for="regGender">Gender</label>
                <select id="regGender">
                  <option value="">Prefer not to say</option>
                  <option value="Male">Male</option>
                  <option value="Female">Female</option>
                  <option value="Other">Other</option>
                </select>
              </div>
              <div class="form-group">
                <label for="regAge">Age</label>
                <input id="regAge" type="number" min="1" max="120" placeholder="e.g. 21">
              </div>
            </div>
            <div class="form-grid">
              <div class="form-group">
                <label for="regPass">Password (min. 8 characters) *</label>
                <input id="regPass" type="password" minlength="8" required>
              </div>
              <div class="form-group">
                <label for="regConfirm">Confirm Password *</label>
                <input id="regConfirm" type="password" minlength="8" required>
              </div>
            </div>
            <button type="submit" style="width:100%">Create Account</button>
          </form>
          <p class="muted text-sm mt-16 mb-0" style="text-align:center">
            Already have an account? <a href="#login"><strong>Login here</strong></a>
          </p>
        </div>
      </div>
    `;

    document.getElementById('registerForm').addEventListener('submit', (e) => {
      e.preventDefault();
      const name = document.getElementById('regName').value.trim();
      const email = document.getElementById('regEmail').value.trim().toLowerCase();
      const phone = document.getElementById('regPhone').value.trim();
      const gender = document.getElementById('regGender').value || null;
      const ageRaw = document.getElementById('regAge').value.trim();
      const age = ageRaw ? parseInt(ageRaw, 10) : null;
      const pass = document.getElementById('regPass').value;
      const confirm = document.getElementById('regConfirm').value;

      const errBox = document.getElementById('regErr');
      if (name.length < 2) {
        errBox.innerHTML = `<div class="alert alert-error">Please enter your full name.</div>`;
        return;
      }
      if (pass.length < 8 || pass !== confirm) {
        errBox.innerHTML = `<div class="alert alert-error">Password must be at least 8 characters and match confirmation.</div>`;
        return;
      }
      const db = loadDB();
      if (db.users.some(u => u.email.toLowerCase() === email)) {
        errBox.innerHTML = `<div class="alert alert-error">An account with this email is already registered.</div>`;
        return;
      }
      db.users.push({
        id: db.nextIds.user++,
        name, email, password: pass, role: 'patient',
        phone: phone || null, gender, age, specialization: null,
      });
      saveDB(db);
      showFlash('success', 'Registration successful! Please log in.');
      navigate('login');
    });
  }

  // -------------------- Modals: Token Slip & Health Report --------------------
  function openSlipModal(apptId) {
    const db = loadDB();
    const a = db.appointments.find(x => x.id === apptId);
    if (!a) return;
    const c = findCamp(db, a.camp_id);
    const p = findUser(db, a.patient_id);
    const d = c && c.doctor_id ? findUser(db, c.doctor_id) : null;
    const services = ((c && c.services) || '').split(',').map(s => s.trim()).filter(Boolean);

    openModal(`
      <div class="card-header no-print">
        <h2 style="margin:0">Appointment Token Slip</h2>
        <div class="btn-group">
          <button type="button" class="btn-navy btn-sm" onclick="window.print()">Print Slip</button>
          <button type="button" class="modal-close" id="closeModalBtn">Close</button>
        </div>
      </div>
      <div class="slip-card" style="margin:0 auto">
        <div class="slip-head">
          <div>
            <h2>HealthCamp+ — Camp Pass</h2>
            <div style="font-size:0.82rem;opacity:0.85">${esc(c ? c.title : '')}</div>
          </div>
          <span class="badge ${badgeClass(a.status)}">${esc(a.status)}</span>
        </div>
        <div class="slip-body">
          <div class="slip-token-row">
            <div class="muted text-sm" style="text-transform:uppercase;letter-spacing:0.6px;font-weight:700">Queue Token Number</div>
            <div class="big-token">#${a.token_no}</div>
            <div style="font-family:Consolas,monospace;font-weight:700;color:var(--navy);margin-top:4px">${esc(a.token_code)}</div>
          </div>
          <div class="slip-details">
            <div><strong>Patient Name</strong>${esc(p ? p.name : '')}</div>
            <div><strong>Age / Gender</strong>${p && p.age ? p.age + ' yrs' : '—'} / ${esc((p && p.gender) || '—')}</div>
            <div><strong>Date</strong>${esc(formatDate(c ? c.camp_date : ''))}</div>
            <div><strong>Start Time</strong>${esc(formatTime(c ? c.camp_time : ''))}</div>
            <div><strong>Venue</strong>${esc(c ? c.location : '')}</div>
            <div><strong>Lead Doctor</strong>${esc(d ? d.name : 'TBA')}</div>
          </div>
          ${services.length ? `<div class="mt-16"><strong class="muted text-sm" style="text-transform:uppercase">Services</strong><div class="service-tags">${services.map(s => `<span class="service-tag">${esc(s)}</span>`).join('')}</div></div>` : ''}
          <div class="slip-barcode">
            ${renderCode39SVG(a.token_code, 54, 2)}
            <div class="muted text-sm" style="margin-top:6px">Booked on ${esc(formatDate(a.created_at))} &bull; Code-39 Barcode Pass</div>
          </div>
        </div>
      </div>
    `);
    document.getElementById('closeModalBtn').addEventListener('click', closeModal);
  }

  function openReportModal(apptId) {
    const db = loadDB();
    const a = db.appointments.find(x => x.id === apptId);
    if (!a) return;
    const c = findCamp(db, a.camp_id);
    const p = findUser(db, a.patient_id);
    const rec = findRecordByAppt(db, apptId);
    const d = rec && rec.doctor_id ? findUser(db, rec.doctor_id) : null;

    openModal(`
      <div class="card-header no-print">
        <h2 style="margin:0">Digital Health Checkup Report</h2>
        <div class="btn-group">
          <button type="button" class="btn-navy btn-sm" onclick="window.print()">Print / Save PDF</button>
          <button type="button" class="modal-close" id="closeModalBtn">Close</button>
        </div>
      </div>

      <div style="border-bottom:2px solid var(--navy);padding-bottom:12px;margin-bottom:14px;display:flex;justify-content:space-between;align-items:center;gap:10px">
        <div>
          <strong style="color:var(--navy);font-size:1.1rem">Smart Health Camp Management System</strong>
          <div class="muted text-sm">Checkup Summary Report</div>
        </div>
        <div style="text-align:right">
          <span class="token-pill">${esc(a.token_code)}</span><br>
          <span class="muted text-sm">${esc(formatDate(c ? c.camp_date : ''))}</span>
        </div>
      </div>

      <div class="slip-details mb-16">
        <div><strong>Patient</strong>${esc(p ? p.name : '')}</div>
        <div><strong>Camp</strong>${esc(c ? c.title : '')}</div>
        <div><strong>Age / Gender</strong>${p && p.age ? p.age + ' yrs' : '—'} / ${esc((p && p.gender) || '—')}</div>
        <div><strong>Location</strong>${esc(c ? c.location : '')}</div>
      </div>

      ${!rec ? `<div class="alert alert-info mb-0">Doctor has not added vitals for this appointment yet.</div>` : `
        <h3>Recorded Vitals</h3>
        <div class="vitals-grid">
          <div class="vital-box"><div class="v-label">Blood Pressure</div><div class="v-value">${esc(rec.blood_pressure || '—')}</div><div class="muted text-sm">mmHg</div></div>
          <div class="vital-box"><div class="v-label">Heart Rate</div><div class="v-value">${rec.heart_rate ?? '—'}</div><div class="muted text-sm">bpm</div></div>
          <div class="vital-box"><div class="v-label">Blood Sugar</div><div class="v-value" style="font-size:1.05rem">${esc(rec.blood_sugar || '—')}</div><div class="muted text-sm">glucose</div></div>
          <div class="vital-box"><div class="v-label">Temperature</div><div class="v-value">${rec.temperature ?? '—'}</div><div class="muted text-sm">°C</div></div>
          <div class="vital-box"><div class="v-label">Weight / Height</div><div class="v-value" style="font-size:1.05rem">${rec.weight ?? '—'} kg / ${rec.height ?? '—'} cm</div><div class="muted text-sm">anthropometry</div></div>
          <div class="vital-box"><div class="v-label">BMI</div><div class="v-value">${rec.bmi ?? '—'}</div><div>${rec.bmi_category ? `<span class="badge ${badgeClass(rec.bmi_category)}">${esc(rec.bmi_category)}</span>` : '—'}</div></div>
        </div>
        ${rec.notes ? `<div class="mt-16"><h3>Doctor Notes</h3><p>${esc(rec.notes)}</p></div>` : ''}
        ${rec.prescription ? `<div class="mt-16" style="background:#f5faf9;border-left:4px solid var(--teal);padding:12px 14px;border-radius:6px"><h3 style="margin-bottom:4px">Prescription / Advice</h3><p class="mb-0">${esc(rec.prescription)}</p></div>` : ''}
        ${rec.follow_up_date ? `<p class="mt-16"><strong>Follow-up Date:</strong> ${esc(formatDate(rec.follow_up_date))}</p>` : ''}
        <div class="mt-16 muted text-sm" style="border-top:1px solid var(--border);padding-top:10px;display:flex;justify-content:space-between;flex-wrap:wrap;gap:8px">
          <span><strong>Examined by:</strong> ${esc(d ? d.name : 'Doctor')}</span>
          <span><strong>Updated:</strong> ${esc(formatDate(rec.updated_at))}</span>
        </div>
      `}
    `);
    document.getElementById('closeModalBtn').addEventListener('click', closeModal);
  }

  // -------------------- Patient Dashboard --------------------
  function renderPatientDashboard() {
    const user = currentUser();
    if (!user || user.role !== 'patient') {
      navigate('login');
      return;
    }
    const db = loadDB();
    const today = todayISO();
    const available = db.camps
      .filter(c => c.camp_date >= today && (c.status === 'Upcoming' || c.status === 'Ongoing'))
      .sort((a, b) => a.camp_date.localeCompare(b.camp_date));

    const myAppts = db.appointments
      .filter(a => a.patient_id === user.id)
      .sort((a, b) => b.id - a.id);

    const bookedCampIds = new Set(myAppts.filter(a => a.status !== 'Cancelled').map(a => a.camp_id));
    const statTotal = myAppts.length;
    const statUpcoming = myAppts.filter(a => a.status === 'Booked' || a.status === 'Checked In').length;
    const completedCamps = [];
    const seenCamp = new Set();
    myAppts.forEach(a => {
      if (a.status === 'Completed' && !seenCamp.has(a.camp_id)) {
        seenCamp.add(a.camp_id);
        const c = findCamp(db, a.camp_id);
        if (c) completedCamps.push(c);
      }
    });

    document.getElementById('app').innerHTML = `
      <div class="page-head">
        <div>
          <h1>Welcome, ${esc(user.name)}</h1>
          <p>Book upcoming health camps, download your token slip, and access checkup reports.</p>
        </div>
        <a href="#camps" class="btn btn-outline">Browse All Camps</a>
      </div>

      <div class="stats-grid">
        <div class="stat-card accent-navy"><div class="stat-label">Total Bookings</div><div class="stat-value">${statTotal}</div></div>
        <div class="stat-card accent-info"><div class="stat-label">Active / Upcoming</div><div class="stat-value">${statUpcoming}</div></div>
        <div class="stat-card accent-success"><div class="stat-label">Completed Checkups</div><div class="stat-value">${completedCamps.length}</div></div>
      </div>

      <section class="card">
        <h2>Book a Health Camp</h2>
        ${available.length === 0 ? `<p class="muted mb-0">No upcoming camps are currently open for booking.</p>` : `
          <div class="table-wrap">
            <table>
              <thead><tr><th>Camp</th><th>Date &amp; Time</th><th>Location</th><th>Lead Doctor</th><th>Seats</th><th>Action</th></tr></thead>
              <tbody>
                ${available.map(c => {
                  const booked = getCampBookedCount(db, c.id);
                  const doc = c.doctor_id ? findUser(db, c.doctor_id) : null;
                  const already = bookedCampIds.has(c.id);
                  return `
                    <tr>
                      <td><strong>${esc(c.title)}</strong><br><span class="muted text-sm">${esc(c.services || '')}</span></td>
                      <td>${esc(formatDate(c.camp_date))}<br><span class="muted text-sm">${esc(formatTime(c.camp_time))}</span></td>
                      <td>${esc(c.location)}</td>
                      <td>${esc(doc ? doc.name : 'TBA')}</td>
                      <td>${booked} / ${c.max_capacity}</td>
                      <td>
                        ${already ? `<span class="badge badge-success">Booked</span>`
                          : (booked >= c.max_capacity ? `<span class="badge badge-danger">Full</span>`
                          : `<button type="button" class="btn-sm js-book-camp" data-camp-id="${c.id}">Book Slot</button>`)}
                      </td>
                    </tr>
                  `;
                }).join('')}
              </tbody>
            </table>
          </div>
        `}
      </section>

      <section class="card">
        <h2>My Appointments &amp; Health Records</h2>
        ${myAppts.length === 0 ? `<p class="muted mb-0">You haven't booked any health camps yet.</p>` : `
          <div class="table-wrap">
            <table>
              <thead><tr><th>Token</th><th>Camp</th><th>Date &amp; Location</th><th>Status</th><th>BMI</th><th>Actions</th></tr></thead>
              <tbody>
                ${myAppts.map(a => {
                  const c = findCamp(db, a.camp_id);
                  const rec = findRecordByAppt(db, a.id);
                  return `
                    <tr>
                      <td><span class="token-pill">#${a.token_no}</span><br><span class="muted text-sm">${esc(a.token_code)}</span></td>
                      <td><strong>${esc(c ? c.title : '')}</strong></td>
                      <td>${esc(formatDate(c ? c.camp_date : ''))}<br><span class="muted text-sm">${esc(c ? c.location : '')}</span></td>
                      <td><span class="badge ${badgeClass(a.status)}">${esc(a.status)}</span></td>
                      <td>${rec && rec.bmi !== null ? `<strong>${rec.bmi}</strong> <span class="badge ${badgeClass(rec.bmi_category)}">${esc(rec.bmi_category)}</span>` : `<span class="muted">—</span>`}</td>
                      <td>
                        <div class="btn-group">
                          ${a.status !== 'Cancelled' ? `<button type="button" class="btn btn-outline btn-sm js-open-slip" data-id="${a.id}">Token Slip</button>` : ''}
                          ${rec ? `<button type="button" class="btn btn-sm js-open-report" data-id="${a.id}">View Report</button>` : ''}
                          ${a.status === 'Booked' ? `<button type="button" class="btn-danger btn-sm js-cancel-appt" data-id="${a.id}">Cancel</button>` : ''}
                        </div>
                      </td>
                    </tr>
                  `;
                }).join('')}
              </tbody>
            </table>
          </div>
        `}
      </section>

      ${completedCamps.length ? `
        <section class="card">
          <h2>Share Camp Feedback</h2>
          <p class="muted">Rate your experience for completed camps to help organizers improve future events.</p>
          <form id="feedbackForm">
            <div class="form-grid">
              <div class="form-group">
                <label for="fbCamp">Completed Camp</label>
                <select id="fbCamp">${completedCamps.map(c => `<option value="${c.id}">${esc(c.title)}</option>`).join('')}</select>
              </div>
              <div class="form-group">
                <label for="fbRating">Rating</label>
                <select id="fbRating">
                  <option value="5">★★★★★ (5 — Excellent)</option>
                  <option value="4">★★★★☆ (4 — Good)</option>
                  <option value="3">★★★☆☆ (3 — Average)</option>
                  <option value="2">★★☆☆☆ (2 — Fair)</option>
                  <option value="1">★☆☆☆☆ (1 — Poor)</option>
                </select>
              </div>
            </div>
            <div class="form-group">
              <label for="fbComments">Comments (optional)</label>
              <textarea id="fbComments" placeholder="How was the camp organization, queue waiting time, and checkup?"></textarea>
            </div>
            <button type="submit">Submit Feedback</button>
          </form>
        </section>
      ` : ''}
    `;

    bindCampCardActions();
    document.querySelectorAll('.js-open-slip').forEach(b => b.addEventListener('click', () => openSlipModal(parseInt(b.dataset.id, 10))));
    document.querySelectorAll('.js-open-report').forEach(b => b.addEventListener('click', () => openReportModal(parseInt(b.dataset.id, 10))));
    document.querySelectorAll('.js-cancel-appt').forEach(b => b.addEventListener('click', () => {
      if (!confirm('Cancel this appointment?')) return;
      const db2 = loadDB();
      const appt = db2.appointments.find(x => x.id === parseInt(b.dataset.id, 10) && x.patient_id === user.id && x.status === 'Booked');
      if (appt) {
        appt.status = 'Cancelled';
        saveDB(db2);
        showFlash('success', 'Appointment cancelled.');
        renderPatientDashboard();
      }
    }));

    const fbForm = document.getElementById('feedbackForm');
    if (fbForm) {
      fbForm.addEventListener('submit', (e) => {
        e.preventDefault();
        const campId = parseInt(document.getElementById('fbCamp').value, 10);
        const rating = parseInt(document.getElementById('fbRating').value, 10);
        const comments = document.getElementById('fbComments').value.trim() || null;
        const db2 = loadDB();
        const existing = db2.feedback.find(f => f.camp_id === campId && f.patient_id === user.id);
        if (existing) {
          existing.rating = rating;
          existing.comments = comments;
          existing.created_at = todayISO();
        } else {
          db2.feedback.push({ id: db2.nextIds.feedback++, camp_id: campId, patient_id: user.id, rating, comments, created_at: todayISO() });
        }
        saveDB(db2);
        showFlash('success', 'Thank you! Your feedback has been saved.');
        renderPatientDashboard();
      });
    }
  }

  // -------------------- Doctor Dashboard & Record Modal --------------------
  let docFilterCamp = 0;
  let docFilterStatus = '';
  let docSearch = '';

  function openRecordModal(apptId) {
    const db = loadDB();
    const user = currentUser();
    const a = db.appointments.find(x => x.id === apptId);
    if (!a) return;
    const p = findUser(db, a.patient_id);
    const c = findCamp(db, a.camp_id);
    const rec = findRecordByAppt(db, apptId) || {};

    openModal(`
      <div class="card-header">
        <div>
          <h2 style="margin:0">Patient Checkup Record</h2>
          <p class="muted text-sm mb-0">${esc(p ? p.name : '')} (${esc(a.token_code)}) — ${esc(c ? c.title : '')}</p>
        </div>
        <button type="button" class="modal-close" id="closeModalBtn">Close</button>
      </div>
      <form id="recordForm">
        <div class="form-grid">
          <div class="form-group">
            <label for="recBP">Blood Pressure (mmHg)</label>
            <input id="recBP" value="${esc(rec.blood_pressure || '')}" placeholder="e.g. 120/80">
          </div>
          <div class="form-group">
            <label for="recHR">Heart Rate (bpm)</label>
            <input id="recHR" type="number" min="30" max="240" value="${rec.heart_rate ?? ''}" placeholder="e.g. 72">
          </div>
          <div class="form-group">
            <label for="recSugar">Blood Sugar</label>
            <input id="recSugar" value="${esc(rec.blood_sugar || '')}" placeholder="e.g. 95 mg/dL">
          </div>
          <div class="form-group">
            <label for="recTemp">Temperature (°C)</label>
            <input id="recTemp" type="number" step="0.1" min="30" max="45" value="${rec.temperature ?? ''}" placeholder="e.g. 36.8">
          </div>
          <div class="form-group">
            <label for="recWeight">Weight (kg)</label>
            <input id="recWeight" type="number" step="0.1" min="1" max="400" value="${rec.weight ?? ''}" placeholder="e.g. 65.5">
          </div>
          <div class="form-group">
            <label for="recHeight">Height (cm)</label>
            <input id="recHeight" type="number" step="0.1" min="30" max="260" value="${rec.height ?? ''}" placeholder="e.g. 170">
          </div>
        </div>

        <div class="bmi-preview">
          <div><strong>Auto-Calculated BMI:</strong> <span id="bmiVal">—</span></div>
          <span id="bmiCat" class="badge badge-neutral">Enter weight &amp; height</span>
        </div>

        <div class="form-group">
          <label for="recNotes">Doctor Observations / Notes</label>
          <textarea id="recNotes" placeholder="Checkup findings and lifestyle advice...">${esc(rec.notes || '')}</textarea>
        </div>
        <div class="form-group">
          <label for="recRx">Prescription / Recommendations</label>
          <textarea id="recRx" placeholder="Recommended medicines or steps...">${esc(rec.prescription || '')}</textarea>
        </div>
        <div class="form-group" style="max-width:240px">
          <label for="recFollow">Follow-up Date</label>
          <input id="recFollow" type="date" value="${esc(rec.follow_up_date || '')}">
        </div>
        <div class="btn-group">
          <button type="submit">Save Health Record</button>
          <button type="button" class="btn-outline" id="cancelModalBtn">Cancel</button>
        </div>
      </form>
    `);

    const wEl = document.getElementById('recWeight');
    const hEl = document.getElementById('recHeight');
    const vEl = document.getElementById('bmiVal');
    const cEl = document.getElementById('bmiCat');
    function refreshBMI() {
      const res = calcBMI(wEl.value, hEl.value);
      if (res.bmi === null) {
        vEl.textContent = '—';
        cEl.textContent = 'Enter weight & height';
        cEl.className = 'badge badge-neutral';
      } else {
        vEl.textContent = res.bmi + ' kg/m²';
        cEl.textContent = res.category;
        cEl.className = 'badge ' + badgeClass(res.category);
      }
    }
    wEl.addEventListener('input', refreshBMI);
    hEl.addEventListener('input', refreshBMI);
    refreshBMI();

    document.getElementById('closeModalBtn').addEventListener('click', closeModal);
    document.getElementById('cancelModalBtn').addEventListener('click', closeModal);
    document.getElementById('recordForm').addEventListener('submit', (e) => {
      e.preventDefault();
      const db2 = loadDB();
      const w = wEl.value ? parseFloat(wEl.value) : null;
      const h = hEl.value ? parseFloat(hEl.value) : null;
      const bmiInfo = calcBMI(w, h);
      const payload = {
        blood_pressure: document.getElementById('recBP').value.trim() || null,
        heart_rate: document.getElementById('recHR').value ? parseInt(document.getElementById('recHR').value, 10) : null,
        blood_sugar: document.getElementById('recSugar').value.trim() || null,
        temperature: document.getElementById('recTemp').value ? parseFloat(document.getElementById('recTemp').value) : null,
        weight: w,
        height: h,
        bmi: bmiInfo.bmi,
        bmi_category: bmiInfo.category,
        notes: document.getElementById('recNotes').value.trim() || null,
        prescription: document.getElementById('recRx').value.trim() || null,
        follow_up_date: document.getElementById('recFollow').value || null,
        doctor_id: user.id,
        updated_at: todayISO(),
      };
      const existing = db2.records.find(r => r.appointment_id === apptId);
      if (existing) Object.assign(existing, payload);
      else db2.records.push(Object.assign({ id: db2.nextIds.record++, appointment_id: apptId }, payload));

      const ap = db2.appointments.find(x => x.id === apptId);
      if (ap) ap.status = 'Completed';
      saveDB(db2);
      closeModal();
      showFlash('success', 'Health record saved and appointment marked Completed.');
      renderDoctorDashboard();
    });
  }

  function renderDoctorDashboard() {
    const user = currentUser();
    if (!user || user.role !== 'doctor') {
      navigate('login');
      return;
    }
    const db = loadDB();
    const assignedCount = db.camps.filter(c => c.doctor_id === user.id).length;
    const bookedCount = db.appointments.filter(a => a.status === 'Booked').length;
    const checkedCount = db.appointments.filter(a => a.status === 'Checked In').length;
    const myRecCount = db.records.filter(r => r.doctor_id === user.id).length;

    const rows = db.appointments
      .filter(a => a.status !== 'Cancelled')
      .filter(a => !docFilterCamp || a.camp_id === docFilterCamp)
      .filter(a => !docFilterStatus || a.status === docFilterStatus)
      .filter(a => {
        if (!docSearch.trim()) return true;
        const p = findUser(db, a.patient_id);
        const q = docSearch.trim().toLowerCase();
        const hay = `${p ? p.name : ''} ${p ? p.phone || '' : ''} ${a.token_code}`.toLowerCase();
        return hay.includes(q);
      })
      .sort((a, b) => {
        const ca = findCamp(db, a.camp_id);
        const cb = findCamp(db, b.camp_id);
        const aMine = ca && ca.doctor_id === user.id ? 1 : 0;
        const bMine = cb && cb.doctor_id === user.id ? 1 : 0;
        if (bMine !== aMine) return bMine - aMine;
        return a.token_no - b.token_no;
      });

    document.getElementById('app').innerHTML = `
      <div class="page-head">
        <div>
          <h1>Doctor Dashboard</h1>
          <p>Manage patient queue check-ins, record vitals &amp; BMI, and issue checkup reports.</p>
        </div>
      </div>

      <div class="stats-grid">
        <div class="stat-card accent-navy"><div class="stat-label">Assigned Camps</div><div class="stat-value">${assignedCount}</div></div>
        <div class="stat-card accent-warning"><div class="stat-label">Waiting (Booked)</div><div class="stat-value">${bookedCount}</div></div>
        <div class="stat-card accent-info"><div class="stat-label">Checked In</div><div class="stat-value">${checkedCount}</div></div>
        <div class="stat-card accent-success"><div class="stat-label">Records by Me</div><div class="stat-value">${myRecCount}</div></div>
      </div>

      <form id="docFilterForm" class="card filter-bar" style="padding:14px 16px">
        <input type="search" id="docSearchInput" value="${esc(docSearch)}" placeholder="Search patient name, phone, or token code (e.g. SHC-001-002)...">
        <select id="docCampSelect">
          <option value="0">All Camps</option>
          ${db.camps.map(c => `<option value="${c.id}" ${docFilterCamp === c.id ? 'selected' : ''}>${esc(c.title)}${c.doctor_id === user.id ? ' ★' : ''}</option>`).join('')}
        </select>
        <select id="docStatusSelect">
          <option value="">All Statuses</option>
          <option value="Booked" ${docFilterStatus === 'Booked' ? 'selected' : ''}>Booked</option>
          <option value="Checked In" ${docFilterStatus === 'Checked In' ? 'selected' : ''}>Checked In</option>
          <option value="Completed" ${docFilterStatus === 'Completed' ? 'selected' : ''}>Completed</option>
        </select>
        <button type="submit">Filter</button>
        ${(docFilterCamp || docFilterStatus || docSearch) ? `<button type="button" id="docResetBtn" class="btn btn-outline">Reset</button>` : ''}
      </form>

      <section class="card">
        <h2>Patient Queue</h2>
        ${rows.length === 0 ? `<p class="muted mb-0">No active appointments match the current filter.</p>` : `
          <div class="table-wrap">
            <table>
              <thead><tr><th>Token</th><th>Patient</th><th>Camp &amp; Date</th><th>Status</th><th>BMI</th><th>Actions</th></tr></thead>
              <tbody>
                ${rows.map(a => {
                  const p = findUser(db, a.patient_id);
                  const c = findCamp(db, a.camp_id);
                  const rec = findRecordByAppt(db, a.id);
                  return `
                    <tr>
                      <td><span class="token-pill">#${a.token_no}</span><br><span class="muted text-sm">${esc(a.token_code)}</span></td>
                      <td>
                        <strong>${esc(p ? p.name : '')}</strong><br>
                        <span class="muted text-sm">${esc((p && p.phone) || 'No phone')}${p && p.age ? ' &bull; ' + p.age + 'y' : ''}${p && p.gender ? ' &bull; ' + esc(p.gender) : ''}</span>
                      </td>
                      <td>
                        ${esc(c ? c.title : '')}
                        ${c && c.doctor_id === user.id ? `<span class="badge badge-primary">Assigned</span>` : ''}
                        <br><span class="muted text-sm">${esc(formatDate(c ? c.camp_date : ''))}</span>
                      </td>
                      <td><span class="badge ${badgeClass(a.status)}">${esc(a.status)}</span></td>
                      <td>${rec && rec.bmi !== null ? `<strong>${rec.bmi}</strong> <span class="badge ${badgeClass(rec.bmi_category)}">${esc(rec.bmi_category)}</span>` : `<span class="muted">—</span>`}</td>
                      <td>
                        <div class="btn-group">
                          ${a.status === 'Booked' ? `<button type="button" class="btn-navy btn-sm js-checkin" data-id="${a.id}">Check In</button>` : ''}
                          <button type="button" class="btn btn-sm js-edit-record" data-id="${a.id}">${rec ? 'Edit Record' : 'Add Record'}</button>
                          ${rec ? `<button type="button" class="btn btn-outline btn-sm js-open-report" data-id="${a.id}">Report</button>` : ''}
                        </div>
                      </td>
                    </tr>
                  `;
                }).join('')}
              </tbody>
            </table>
          </div>
        `}
      </section>
    `;

    document.getElementById('docFilterForm').addEventListener('submit', (e) => {
      e.preventDefault();
      docSearch = document.getElementById('docSearchInput').value;
      docFilterCamp = parseInt(document.getElementById('docCampSelect').value, 10) || 0;
      docFilterStatus = document.getElementById('docStatusSelect').value;
      renderDoctorDashboard();
    });
    const resetBtn = document.getElementById('docResetBtn');
    if (resetBtn) {
      resetBtn.addEventListener('click', () => {
        docSearch = ''; docFilterCamp = 0; docFilterStatus = '';
        renderDoctorDashboard();
      });
    }
    document.querySelectorAll('.js-checkin').forEach(b => b.addEventListener('click', () => {
      const db2 = loadDB();
      const ap = db2.appointments.find(x => x.id === parseInt(b.dataset.id, 10) && x.status === 'Booked');
      if (ap) {
        ap.status = 'Checked In';
        saveDB(db2);
        showFlash('success', 'Patient marked as Checked In.');
        renderDoctorDashboard();
      }
    }));
    document.querySelectorAll('.js-edit-record').forEach(b => b.addEventListener('click', () => openRecordModal(parseInt(b.dataset.id, 10))));
    document.querySelectorAll('.js-open-report').forEach(b => b.addEventListener('click', () => openReportModal(parseInt(b.dataset.id, 10))));
  }

  // -------------------- Admin Dashboard & CSV Export --------------------
  let adminUserQuery = '';

  function downloadCSV(filename, headers, rows) {
    const csvSafe = (v) => {
      let s = String(v ?? '');
      if (s && ['=', '+', '-', '@', '\t', '\r'].includes(s[0])) s = "'" + s;
      return '"' + s.replace(/"/g, '""') + '"';
    };
    const lines = [headers.map(csvSafe).join(',')].concat(rows.map(r => r.map(csvSafe).join(',')));
    const blob = new Blob(['\uFEFF' + lines.join('\r\n')], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = filename;
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    URL.revokeObjectURL(url);
  }

  function openEditCampModal(campId) {
    const db = loadDB();
    const c = findCamp(db, campId);
    if (!c) return;
    const doctors = db.users.filter(u => u.role === 'doctor');

    openModal(`
      <div class="card-header">
        <h2 style="margin:0">Edit Health Camp</h2>
        <button type="button" class="modal-close" id="closeModalBtn">Close</button>
      </div>
      <form id="editCampForm">
        <div class="form-grid">
          <div class="form-group"><label>Camp Title *</label><input id="ecTitle" value="${esc(c.title)}" required></div>
          <div class="form-group"><label>Location *</label><input id="ecLocation" value="${esc(c.location)}" required></div>
          <div class="form-group"><label>Date *</label><input id="ecDate" type="date" value="${esc(c.camp_date)}" required></div>
          <div class="form-group"><label>Start Time</label><input id="ecTime" type="time" value="${esc(c.camp_time || '')}"></div>
          <div class="form-group"><label>Max Capacity</label><input id="ecCap" type="number" min="1" max="5000" value="${c.max_capacity}" required></div>
          <div class="form-group">
            <label>Lead Doctor</label>
            <select id="ecDoc">
              <option value="">— Unassigned —</option>
              ${doctors.map(d => `<option value="${d.id}" ${c.doctor_id === d.id ? 'selected' : ''}>${esc(d.name)}</option>`).join('')}
            </select>
          </div>
          <div class="form-group">
            <label>Status</label>
            <select id="ecStatus">
              ${['Upcoming', 'Ongoing', 'Completed', 'Cancelled'].map(st => `<option value="${st}" ${c.status === st ? 'selected' : ''}>${st}</option>`).join('')}
            </select>
          </div>
        </div>
        <div class="form-group"><label>Services</label><input id="ecServices" value="${esc(c.services || '')}"></div>
        <div class="form-group"><label>Description</label><textarea id="ecDesc">${esc(c.description || '')}</textarea></div>
        <div class="btn-group">
          <button type="submit">Save Changes</button>
          <button type="button" class="btn-outline" id="cancelModalBtn">Cancel</button>
        </div>
      </form>
    `);

    document.getElementById('closeModalBtn').addEventListener('click', closeModal);
    document.getElementById('cancelModalBtn').addEventListener('click', closeModal);
    document.getElementById('editCampForm').addEventListener('submit', (e) => {
      e.preventDefault();
      const db2 = loadDB();
      const camp = findCamp(db2, campId);
      if (camp) {
        camp.title = document.getElementById('ecTitle').value.trim();
        camp.location = document.getElementById('ecLocation').value.trim();
        camp.camp_date = document.getElementById('ecDate').value;
        camp.camp_time = document.getElementById('ecTime').value || null;
        camp.max_capacity = Math.max(1, parseInt(document.getElementById('ecCap').value, 10) || 100);
        camp.doctor_id = parseInt(document.getElementById('ecDoc').value, 10) || null;
        camp.status = document.getElementById('ecStatus').value;
        camp.services = document.getElementById('ecServices').value.trim();
        camp.description = document.getElementById('ecDesc').value.trim();
        saveDB(db2);
      }
      closeModal();
      showFlash('success', 'Health camp updated.');
      renderAdminDashboard();
    });
  }

  function renderAdminDashboard() {
    const user = currentUser();
    if (!user || user.role !== 'admin') {
      navigate('login');
      return;
    }
    const db = loadDB();
    const doctors = db.users.filter(u => u.role === 'doctor');
    const patientsCount = db.users.filter(u => u.role === 'patient').length;
    const activeBookings = db.appointments.filter(a => a.status !== 'Cancelled').length;
    const avgRating = db.feedback.length
      ? (db.feedback.reduce((s, f) => s + f.rating, 0) / db.feedback.length).toFixed(1) + '/5'
      : '—';

    const statusCounts = { Booked: 0, 'Checked In': 0, Completed: 0, Cancelled: 0 };
    db.appointments.forEach(a => { statusCounts[a.status] = (statusCounts[a.status] || 0) + 1; });
    const maxStatus = Math.max(1, ...Object.values(statusCounts));

    const campsSorted = [...db.camps].sort((a, b) => b.camp_date.localeCompare(a.camp_date));
    const maxCampBook = Math.max(1, ...campsSorted.map(c => getCampBookedCount(db, c.id)));

    const filteredUsers = db.users.filter(u => {
      if (!adminUserQuery.trim()) return true;
      const q = adminUserQuery.trim().toLowerCase();
      return `${u.name} ${u.email} ${u.role}`.toLowerCase().includes(q);
    });

    document.getElementById('app').innerHTML = `
      <div class="page-head">
        <div>
          <h1>Admin Dashboard</h1>
          <p>Oversee health camps, assign doctors, monitor registrations, and export reports.</p>
        </div>
        <div class="btn-group">
          <button type="button" class="btn btn-outline btn-sm" id="expCampsBtn">Export Camps CSV</button>
          <button type="button" class="btn btn-outline btn-sm" id="expApptsBtn">Export Bookings CSV</button>
          <button type="button" class="btn btn-navy btn-sm" id="expRecsBtn">Export Records CSV</button>
        </div>
      </div>

      <div class="stats-grid">
        <div class="stat-card accent-navy"><div class="stat-label">Total Camps</div><div class="stat-value">${db.camps.length}</div></div>
        <div class="stat-card"><div class="stat-label">Patients</div><div class="stat-value">${patientsCount}</div></div>
        <div class="stat-card accent-info"><div class="stat-label">Doctors</div><div class="stat-value">${doctors.length}</div></div>
        <div class="stat-card accent-warning"><div class="stat-label">Active Bookings</div><div class="stat-value">${activeBookings}</div></div>
        <div class="stat-card accent-success"><div class="stat-label">Health Records</div><div class="stat-value">${db.records.length}</div></div>
        <div class="stat-card"><div class="stat-label">Avg Rating</div><div class="stat-value">${avgRating}</div></div>
      </div>

      <div class="grid-2">
        <section class="card">
          <h2>Bookings per Camp</h2>
          ${campsSorted.slice(0, 6).map(c => {
            const b = getCampBookedCount(db, c.id);
            const pct = Math.round((b / maxCampBook) * 100);
            return `<div class="chart-row"><div class="chart-label" title="${esc(c.title)}">${esc(c.title)}</div><div class="chart-track"><div class="chart-bar" style="width:${b > 0 ? Math.max(4, pct) : 0}%"></div></div><div class="chart-num">${b}</div></div>`;
          }).join('')}
        </section>
        <section class="card">
          <h2>Appointment Status Breakdown</h2>
          ${Object.entries(statusCounts).map(([label, cnt]) => {
            const pct = Math.round((cnt / maxStatus) * 100);
            return `<div class="chart-row"><div class="chart-label"><span class="badge ${badgeClass(label)}">${esc(label)}</span></div><div class="chart-track"><div class="chart-bar" style="width:${cnt > 0 ? Math.max(4, pct) : 0}%"></div></div><div class="chart-num">${cnt}</div></div>`;
          }).join('')}
        </section>
      </div>

      <section class="card">
        <h2>Create New Health Camp</h2>
        <form id="createCampForm">
          <div class="form-grid">
            <div class="form-group"><label>Camp Title *</label><input id="ccTitle" required placeholder="e.g. Annual Blood Donation & Checkup Camp"></div>
            <div class="form-group"><label>Location *</label><input id="ccLocation" required placeholder="e.g. College Auditorium"></div>
            <div class="form-group"><label>Date *</label><input id="ccDate" type="date" min="${todayISO()}" required></div>
            <div class="form-group"><label>Start Time</label><input id="ccTime" type="time"></div>
            <div class="form-group"><label>Max Capacity</label><input id="ccCap" type="number" min="1" max="5000" value="100" required></div>
            <div class="form-group">
              <label>Assign Lead Doctor</label>
              <select id="ccDoc">
                <option value="">— Assign later —</option>
                ${doctors.map(d => `<option value="${d.id}">${esc(d.name)}${d.specialization ? ' (' + esc(d.specialization) + ')' : ''}</option>`).join('')}
              </select>
            </div>
          </div>
          <div class="form-group"><label>Services Offered (comma-separated)</label><input id="ccServices" placeholder="e.g. BP Check, BMI, Blood Sugar, Eye Checkup"></div>
          <div class="form-group"><label>Description</label><textarea id="ccDesc" placeholder="Brief overview of the camp..."></textarea></div>
          <button type="submit">Create Health Camp</button>
        </form>
      </section>

      <section class="card">
        <h2>Manage Health Camps</h2>
        <div class="table-wrap">
          <table>
            <thead><tr><th>Camp</th><th>Date &amp; Time</th><th>Lead Doctor</th><th>Bookings</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
              ${campsSorted.map(c => {
                const doc = c.doctor_id ? findUser(db, c.doctor_id) : null;
                const b = getCampBookedCount(db, c.id);
                return `
                  <tr>
                    <td><strong>${esc(c.title)}</strong><br><span class="muted text-sm">${esc(c.location)}</span></td>
                    <td>${esc(formatDate(c.camp_date))}<br><span class="muted text-sm">${esc(formatTime(c.camp_time))}</span></td>
                    <td>${esc(doc ? doc.name : 'Unassigned')}</td>
                    <td>${b} / ${c.max_capacity}</td>
                    <td>
                      <select class="js-camp-status" data-id="${c.id}" style="width:auto;padding:5px 8px;font-size:0.83rem">
                        ${['Upcoming', 'Ongoing', 'Completed', 'Cancelled'].map(st => `<option value="${st}" ${c.status === st ? 'selected' : ''}>${st}</option>`).join('')}
                      </select>
                    </td>
                    <td>
                      <div class="btn-group">
                        <button type="button" class="btn btn-outline btn-sm js-edit-camp" data-id="${c.id}">Edit</button>
                        <button type="button" class="btn-danger btn-sm js-del-camp" data-id="${c.id}">Delete</button>
                      </div>
                    </td>
                  </tr>
                `;
              }).join('')}
            </tbody>
          </table>
        </div>
      </section>

      <section class="card">
        <div class="card-header">
          <h2>User Accounts &amp; Roles</h2>
          <form id="userSearchForm" class="btn-group">
            <input type="search" id="userSearchInput" value="${esc(adminUserQuery)}" placeholder="Search users..." style="width:200px;padding:6px 10px">
            <button type="submit" class="btn-sm">Search</button>
            ${adminUserQuery ? `<button type="button" id="userSearchClear" class="btn btn-outline btn-sm">Clear</button>` : ''}
          </form>
        </div>
        <div class="table-wrap">
          <table>
            <thead><tr><th>Name</th><th>Email &amp; Phone</th><th>Role</th><th>Manage Role</th></tr></thead>
            <tbody>
              ${filteredUsers.map(u => `
                <tr>
                  <td><strong>${esc(u.name)}</strong>${u.specialization ? `<br><span class="muted text-sm">${esc(u.specialization)}</span>` : ''}</td>
                  <td>${esc(u.email)}<br><span class="muted text-sm">${esc(u.phone || '—')}</span></td>
                  <td><span class="badge ${u.role === 'admin' ? 'badge-warning' : (u.role === 'doctor' ? 'badge-info' : 'badge-neutral')}">${esc(u.role.charAt(0).toUpperCase() + u.role.slice(1))}</span></td>
                  <td>
                    ${u.role === 'patient' ? `
                      <div class="btn-group">
                        <input type="text" id="spec_${u.id}" placeholder="Specialization" style="width:135px;padding:5px 8px;font-size:0.82rem">
                        <button type="button" class="btn-sm js-make-doctor" data-id="${u.id}">Make Doctor</button>
                      </div>
                    ` : u.role === 'doctor' ? `<button type="button" class="btn-outline btn-sm js-make-patient" data-id="${u.id}">Set as Patient</button>`
                    : `<span class="muted text-sm">Protected</span>`}
                  </td>
                </tr>
              `).join('')}
            </tbody>
          </table>
        </div>
      </section>

      <section class="card">
        <h2>Recent Patient Feedback</h2>
        ${db.feedback.length === 0 ? `<p class="muted mb-0">No feedback submitted yet.</p>` : `
          <div class="table-wrap">
            <table>
              <thead><tr><th>Camp</th><th>Patient</th><th>Rating</th><th>Comments</th><th>Date</th></tr></thead>
              <tbody>
                ${[...db.feedback].reverse().map(f => {
                  const c = findCamp(db, f.camp_id);
                  const p = findUser(db, f.patient_id);
                  return `
                    <tr>
                      <td>${esc(c ? c.title : '')}</td>
                      <td>${esc(p ? p.name : '')}</td>
                      <td><span class="stars">${'★'.repeat(f.rating)}${'☆'.repeat(5 - f.rating)}</span></td>
                      <td>${esc(f.comments || '—')}</td>
                      <td class="muted text-sm">${esc(formatDate(f.created_at))}</td>
                    </tr>
                  `;
                }).join('')}
              </tbody>
            </table>
          </div>
        `}
      </section>
    `;

    document.getElementById('createCampForm').addEventListener('submit', (e) => {
      e.preventDefault();
      const db2 = loadDB();
      db2.camps.push({
        id: db2.nextIds.camp++,
        title: document.getElementById('ccTitle').value.trim(),
        location: document.getElementById('ccLocation').value.trim(),
        camp_date: document.getElementById('ccDate').value,
        camp_time: document.getElementById('ccTime').value || null,
        max_capacity: Math.max(1, parseInt(document.getElementById('ccCap').value, 10) || 100),
        doctor_id: parseInt(document.getElementById('ccDoc').value, 10) || null,
        services: document.getElementById('ccServices').value.trim(),
        description: document.getElementById('ccDesc').value.trim(),
        status: 'Upcoming',
      });
      saveDB(db2);
      showFlash('success', 'Health camp created successfully.');
      renderAdminDashboard();
    });

    document.querySelectorAll('.js-camp-status').forEach(sel => sel.addEventListener('change', () => {
      const db2 = loadDB();
      const camp = findCamp(db2, parseInt(sel.dataset.id, 10));
      if (camp) { camp.status = sel.value; saveDB(db2); showFlash('success', 'Camp status updated.'); renderAdminDashboard(); }
    }));
    document.querySelectorAll('.js-edit-camp').forEach(b => b.addEventListener('click', () => openEditCampModal(parseInt(b.dataset.id, 10))));
    document.querySelectorAll('.js-del-camp').forEach(b => b.addEventListener('click', () => {
      if (!confirm('Delete this camp and all its bookings?')) return;
      const cid = parseInt(b.dataset.id, 10);
      const db2 = loadDB();
      const apptIds = new Set(db2.appointments.filter(a => a.camp_id === cid).map(a => a.id));
      db2.camps = db2.camps.filter(c => c.id !== cid);
      db2.appointments = db2.appointments.filter(a => a.camp_id !== cid);
      db2.records = db2.records.filter(r => !apptIds.has(r.appointment_id));
      db2.feedback = db2.feedback.filter(f => f.camp_id !== cid);
      saveDB(db2);
      showFlash('success', 'Health camp deleted.');
      renderAdminDashboard();
    }));

    document.getElementById('userSearchForm').addEventListener('submit', (e) => {
      e.preventDefault();
      adminUserQuery = document.getElementById('userSearchInput').value;
      renderAdminDashboard();
    });
    const clearBtn = document.getElementById('userSearchClear');
    if (clearBtn) clearBtn.addEventListener('click', () => { adminUserQuery = ''; renderAdminDashboard(); });

    document.querySelectorAll('.js-make-doctor').forEach(b => b.addEventListener('click', () => {
      const uid = parseInt(b.dataset.id, 10);
      const spec = (document.getElementById('spec_' + uid)?.value || '').trim() || 'General Medicine';
      const db2 = loadDB();
      const u = findUser(db2, uid);
      if (u && u.role === 'patient') { u.role = 'doctor'; u.specialization = spec; saveDB(db2); showFlash('success', `${u.name} promoted to Doctor.`); renderAdminDashboard(); }
    }));
    document.querySelectorAll('.js-make-patient').forEach(b => b.addEventListener('click', () => {
      if (!confirm('Change this doctor back to Patient?')) return;
      const uid = parseInt(b.dataset.id, 10);
      const db2 = loadDB();
      const u = findUser(db2, uid);
      if (u && u.role === 'doctor') { u.role = 'patient'; u.specialization = null; saveDB(db2); showFlash('success', `${u.name} set to Patient.`); renderAdminDashboard(); }
    }));

    // CSV Exports
    document.getElementById('expCampsBtn').addEventListener('click', () => {
      const db2 = loadDB();
      downloadCSV('health_camps.csv',
        ['Camp ID', 'Title', 'Date', 'Time', 'Location', 'Services', 'Capacity', 'Bookings', 'Doctor', 'Status'],
        db2.camps.map(c => {
          const d = c.doctor_id ? findUser(db2, c.doctor_id) : null;
          return [c.id, c.title, c.camp_date, c.camp_time || '', c.location, c.services || '', c.max_capacity, getCampBookedCount(db2, c.id), d ? d.name : 'Unassigned', c.status];
        }));
    });
    document.getElementById('expApptsBtn').addEventListener('click', () => {
      const db2 = loadDB();
      downloadCSV('health_camp_bookings.csv',
        ['ID', 'Token Code', 'Token No', 'Patient', 'Email', 'Phone', 'Camp', 'Date', 'Status'],
        db2.appointments.map(a => {
          const p = findUser(db2, a.patient_id);
          const c = findCamp(db2, a.camp_id);
          return [a.id, a.token_code, a.token_no, p ? p.name : '', p ? p.email : '', p ? p.phone || '' : '', c ? c.title : '', c ? c.camp_date : '', a.status];
        }));
    });
    document.getElementById('expRecsBtn').addEventListener('click', () => {
      const db2 = loadDB();
      downloadCSV('health_camp_records.csv',
        ['Token Code', 'Patient', 'Camp', 'Date', 'BP', 'Heart Rate', 'Blood Sugar', 'Temp (C)', 'Weight (kg)', 'Height (cm)', 'BMI', 'BMI Category', 'Doctor', 'Follow-up', 'Notes', 'Prescription'],
        db2.records.map(r => {
          const a = db2.appointments.find(x => x.id === r.appointment_id);
          const p = a ? findUser(db2, a.patient_id) : null;
          const c = a ? findCamp(db2, a.camp_id) : null;
          const d = r.doctor_id ? findUser(db2, r.doctor_id) : null;
          return [a ? a.token_code : '', p ? p.name : '', c ? c.title : '', c ? c.camp_date : '', r.blood_pressure || '', r.heart_rate ?? '', r.blood_sugar || '', r.temperature ?? '', r.weight ?? '', r.height ?? '', r.bmi ?? '', r.bmi_category || '', d ? d.name : '', r.follow_up_date || '', r.notes || '', r.prescription || ''];
        }));
    });
  }

  // -------------------- Router --------------------
  function getRoute() {
    const h = (window.location.hash || '#home').replace(/^#/, '');
    return h || 'home';
  }

  function navigate(route) {
    window.location.hash = '#' + route;
  }

  function renderCurrentRoute() {
    const route = getRoute();
    renderNav(route);
    renderFlash();
    flashState = null; // clear after one view render

    if (route === 'camps') renderCamps();
    else if (route === 'login') renderLogin();
    else if (route === 'register') renderRegister();
    else if (route === 'patient') renderPatientDashboard();
    else if (route === 'doctor') renderDoctorDashboard();
    else if (route === 'admin') renderAdminDashboard();
    else renderHome();
  }

  // Global listeners
  window.addEventListener('hashchange', renderCurrentRoute);
  document.getElementById('modalRoot').addEventListener('click', (e) => {
    if (e.target.id === 'modalRoot') closeModal();
  });
  document.getElementById('resetDemoBtn').addEventListener('click', () => {
    if (!confirm('Reset all demo accounts, camps, and records back to defaults?')) return;
    localStorage.removeItem(STORAGE_KEY);
    localStorage.removeItem(SESSION_KEY);
    loadDB();
    showFlash('success', 'Demo data restored to defaults.');
    navigate('home');
    renderCurrentRoute();
  });

  // Boot
  loadDB();
  renderCurrentRoute();
})();
