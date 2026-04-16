<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue';
import * as XLSX from 'xlsx';

const search = ref('');
const loading = ref(false);
const saving = ref(false);
const exporting = ref(false);
const error = ref('');
const validationErrors = ref({});
const rows = ref([]);
const total = ref(0);
const found = ref(0);
const currentPage = ref(1);
const lastPage = ref(1);
const perPage = ref(10);
const selected = ref(null);
const currentView = ref('list');
const showModal = ref(false);
const editingId = ref(null);
const activeTab = ref('basic');
const showSectionMenu = ref(false);
const sectionDropdownRef = ref(null);
let debounceTimer;

const tabs = [
    { key: 'basic', label: 'Basic' },
    { key: 'personal', label: 'Personal' },
    { key: 'emergency', label: 'Emergency' },
    { key: 'statutory', label: 'Statutory' },
    { key: 'job', label: 'Job' },
    { key: 'family', label: 'Family' },
    { key: 'children', label: 'Children' },
    { key: 'salary', label: 'Salary' },
    { key: 'academic', label: 'Academic' },
];

const sexOptions = ['Male', 'Female'];
const maritalOptions = ['Single', 'Married', 'Divorced', 'Widowed'];
const jobStatusOptions = ['Permanent', 'Contract', 'Probation', 'Intern', 'Resigned'];
const yesNoOptions = [
    { label: 'Yes', value: true },
    { label: 'No', value: false },
];

const sectionFields = {
    basic: ['no', 'staff_no', 'name', 'nric', 'date_of_birth', 'sex'],
    personal: ['place_of_birth', 'phone_mobile', 'phone_home', 'email_work', 'email_personal', 'race', 'nationality', 'religion', 'permanent_address', 'current_address', 'mailing_address'],
    emergency: ['emergency_name', 'emergency_relationship', 'emergency_phone_mobile', 'emergency_phone_home', 'emergency_address'],
    statutory: ['bank_name', 'bank_branch', 'account_no', 'kwsp_no', 'kwsp_employee_contribution', 'income_tax_no', 'socso_no'],
    job: ['division', 'department', 'position', 'job_status', 'hire_date_mtsb', 'hire_date_msb', 'confirmation_of_appointment', 'end_duty', 'passport_no', 'passport_expired_date', 'employment_pass_no', 'employment_pass_expired_date'],
    family: ['marital_status', 'spouse_name', 'spouse_nationality', 'spouse_working', 'spouse_ic_no', 'spouse_income_tax_no', 'total_children', 'total_children_below_18', 'total_children_above_18', 'father_name', 'mother_name'],
    children: ['children'],
    salary: ['salaries'],
    academic: ['qualification_level', 'course_name', 'institution_name', 'graduation_year', 'cgpa', 'declaration_correct'],
};

const blank = () => ({
    no: '', staff_no: '', name: '',
    nric: '', date_of_birth: '', place_of_birth: '', permanent_address: '', current_address: '', mailing_address: '',
    phone_mobile: '', phone_home: '', email_work: '', email_personal: '', sex: '', race: '', nationality: '', religion: '',
    emergency_name: '', emergency_relationship: '', emergency_phone_mobile: '', emergency_phone_home: '', emergency_address: '',
    bank_name: '', bank_branch: '', account_no: '', kwsp_no: '', kwsp_employee_contribution: '', income_tax_no: '', socso_no: '',
    passport_no: '', passport_expired_date: '', employment_pass_no: '', employment_pass_expired_date: '',
    division: '', department: '', position: '', job_status: '', hire_date_mtsb: '', hire_date_msb: '', confirmation_of_appointment: '', end_duty: '',
    marital_status: '', spouse_name: '', spouse_nationality: '', spouse_working: false, spouse_ic_no: '', spouse_income_tax_no: '',
    total_children: 0, total_children_below_18: 0, total_children_above_18: 0,
    father_name: '', mother_name: '',
    qualification_level: '', course_name: '', institution_name: '', graduation_year: '', cgpa: '',
    declaration_correct: false,
    children: [],
    salaries: [{ year: 2024, amount: '' }, { year: 2025, amount: '' }, { year: 2026, amount: '' }],
});

const form = reactive(blank());

const formatValue = (value) => (value === '' || value === null || value === undefined ? '—' : value);

const activeTabConfig = computed(() => tabs.find((tab) => tab.key === activeTab.value) || tabs[0]);

const selectSection = (key) => {
  activeTab.value = key;
  showSectionMenu.value = false;
};

const detailSections = computed(() => {
  if (!selected.value) return [];

  return [
    {
      title: 'Basic Information',
      fields: [
        ['NO', selected.value.no],
        ['Staff No', selected.value.staff_no],
        ['Name', selected.value.name],
        ['NRIC', selected.value.nric],
        ['Date of Birth', selected.value.date_of_birth],
        ['Sex', selected.value.sex],
        ['Place of Birth', selected.value.place_of_birth],
      ],
    },
    {
      title: 'Contact & Address',
      fields: [
        ['Mobile Phone', selected.value.phone_mobile],
        ['Home Phone', selected.value.phone_home],
        ['Work Email', selected.value.email_work],
        ['Personal Email', selected.value.email_personal],
        ['Permanent Address', selected.value.permanent_address],
        ['Current Address', selected.value.current_address],
        ['Mailing Address', selected.value.mailing_address],
      ],
    },
    {
      title: 'Job Information',
      fields: [
        ['Division', selected.value.division],
        ['Department', selected.value.department],
        ['Position', selected.value.position],
        ['Job Status', selected.value.job_status],
        ['Hire Date (MTSB)', selected.value.hire_date_mtsb],
        ['Hire Date (MSB)', selected.value.hire_date_msb],
        ['Confirmation Date', selected.value.confirmation_of_appointment],
        ['End Duty', selected.value.end_duty],
      ],
    },
    {
      title: 'Emergency Contact',
      fields: [
        ['Emergency Name', selected.value.emergency_name],
        ['Relationship', selected.value.emergency_relationship],
        ['Emergency Mobile', selected.value.emergency_phone_mobile],
        ['Emergency Home', selected.value.emergency_phone_home],
        ['Emergency Address', selected.value.emergency_address],
      ],
    },
    {
      title: 'Statutory & Banking',
      fields: [
        ['Bank Name', selected.value.bank_name],
        ['Bank Branch', selected.value.bank_branch],
        ['Account No', selected.value.account_no],
        ['KWSP No', selected.value.kwsp_no],
        ['KWSP Contribution', selected.value.kwsp_employee_contribution],
        ['Income Tax No', selected.value.income_tax_no],
        ['SOCSO No', selected.value.socso_no],
      ],
    },
    {
      title: 'Family Information',
      fields: [
        ['Marital Status', selected.value.marital_status],
        ['Spouse Name', selected.value.spouse_name],
        ['Spouse Nationality', selected.value.spouse_nationality],
        ['Spouse Working', selected.value.spouse_working ? 'Yes' : 'No'],
        ['Spouse IC No', selected.value.spouse_ic_no],
        ['Spouse Income Tax No', selected.value.spouse_income_tax_no],
        ['Total Children', selected.value.total_children],
        ['Children Below 18', selected.value.total_children_below_18],
        ['Children Above 18', selected.value.total_children_above_18],
        ['Father Name', selected.value.father_name],
        ['Mother Name', selected.value.mother_name],
      ],
    },
    {
      title: 'Academic Information',
      fields: [
        ['Qualification Level', selected.value.qualification_level],
        ['Course Name', selected.value.course_name],
        ['Institution Name', selected.value.institution_name],
        ['Graduation Year', selected.value.graduation_year],
        ['CGPA', selected.value.cgpa],
        ['Declaration Correct', selected.value.declaration_correct ? 'Yes' : 'No'],
      ],
    },
  ];
});

const fieldError = (key) => validationErrors.value?.[key]?.[0] || '';

const isSectionComplete = (section) => sectionFields[section].some((field) => {
    const value = form[field];
    if (Array.isArray(value)) return value.length > 0;
    if (typeof value === 'boolean') return value === true;
    return value !== '' && value !== null && value !== undefined;
});

const fetchList = async () => {
    loading.value = true;
    error.value = '';
    try {
        const params = new URLSearchParams();
        if (search.value) params.set('q', search.value);
        params.set('page', String(currentPage.value));
        params.set('per_page', String(perPage.value));

        const res = await fetch(`/api/staff?${params.toString()}`);
        if (!res.ok) throw new Error(`List request failed (${res.status})`);
        const payload = await res.json();
        rows.value = payload.data ?? [];
        total.value = payload.total ?? 0;
        found.value = payload.found ?? 0;
        currentPage.value = payload.current_page ?? currentPage.value;
        lastPage.value = payload.last_page ?? 1;
        perPage.value = payload.per_page ?? perPage.value;

        if (selected.value && !rows.value.some((row) => row.id === selected.value.id)) {
          selected.value = null;
        }
    } catch (e) {
        error.value = e.message || 'Failed to load list.';
    } finally {
        loading.value = false;
    }
};

const openDetails = async (id) => {
    const res = await fetch(`/api/staff/${id}`);
    if (!res.ok) return;
    selected.value = await res.json();
};

const goToDetails = async (id) => {
  await openDetails(id);
  if (selected.value) currentView.value = 'detail';
};

const backToList = () => {
  currentView.value = 'list';
};

const resetForm = () => {
    validationErrors.value = {};
    Object.assign(form, blank());
};

const openCreate = () => {
    editingId.value = null;
    activeTab.value = 'basic';
  showSectionMenu.value = false;
    resetForm();
    showModal.value = true;
};

const openEdit = () => {
    if (!selected.value) return;
    editingId.value = selected.value.id;
    activeTab.value = 'basic';
  showSectionMenu.value = false;
    resetForm();
    Object.assign(form, JSON.parse(JSON.stringify(selected.value)));
    form.children = form.children ?? [];
    form.salaries = form.salaries?.length ? form.salaries : [{ year: 2024, amount: '' }, { year: 2025, amount: '' }, { year: 2026, amount: '' }];
    showModal.value = true;
};

const save = async (closeAfter = true) => {
    saving.value = true;
    error.value = '';
    validationErrors.value = {};

    try {
        const method = editingId.value ? 'PUT' : 'POST';
        const url = editingId.value ? `/api/staff/${editingId.value}` : '/api/staff';
        const res = await fetch(url, {
            method,
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            body: JSON.stringify(form),
        });

        if (!res.ok) {
            const payload = await res.json().catch(() => ({}));
            if (res.status === 422) {
                validationErrors.value = payload.errors || {};
                error.value = payload.message || 'Please fix validation errors.';
            } else {
                error.value = payload.message || `Save failed (${res.status})`;
            }
            return;
        }

        const saved = await res.json();
        await fetchList();
        await openDetails(saved.id);
        currentView.value = 'detail';
        if (closeAfter) showModal.value = false;
    } catch (e) {
        error.value = e.message || 'Failed to save.';
    } finally {
        saving.value = false;
    }
};

const removeStaff = async () => {
    if (!selected.value || !confirm(`Delete ${selected.value.name}?`)) return;
    const res = await fetch(`/api/staff/${selected.value.id}`, { method: 'DELETE' });
    if (!res.ok) {
        error.value = `Delete failed (${res.status})`;
        return;
    }
    selected.value = null;
    currentView.value = 'list';
    await fetchList();
};

const addChild = () => form.children.push({ child_no: form.children.length + 1, full_name: '', date_of_birth: '', sex: '', working_education_status: '', marital_status: '' });
const removeChild = (index) => form.children.splice(index, 1);
const addSalary = () => form.salaries.push({ year: '', amount: '' });
const removeSalary = (index) => form.salaries.splice(index, 1);

const exportRows = async () => {
    const params = new URLSearchParams();
    if (search.value) params.set('q', search.value);
    params.set('page', '1');
    params.set('per_page', '1000');
    const res = await fetch(`/api/staff?${params.toString()}`);
    if (!res.ok) throw new Error('Export fetch failed');
    const payload = await res.json();
    return payload.data ?? [];
};

const downloadCsv = async () => {
    exporting.value = true;
    try {
        const data = await exportRows();
        const headers = ['NO', 'STAFF NO', 'NAME AS PER IC', 'DIVISION', 'DEPARTMENT', 'POSITION'];
        const lines = [
            headers.join(','),
            ...data.map((row) => [
                row.no,
                row.staff_no,
                row.name,
                row.division || '',
                row.department || '',
                row.position || '',
            ].map((value) => `"${String(value).replaceAll('"', '""')}"`).join(',')),
        ];
        const blob = new Blob([lines.join('\n')], { type: 'text/csv;charset=utf-8;' });
        const url = URL.createObjectURL(blob);
        const anchor = document.createElement('a');
        anchor.href = url;
        anchor.download = 'employee-data-staff.csv';
        anchor.click();
        URL.revokeObjectURL(url);
    } finally {
        exporting.value = false;
    }
};

const downloadExcel = async () => {
    exporting.value = true;
    try {
        const data = await exportRows();
        const sheet = XLSX.utils.json_to_sheet(data.map((row) => ({
            NO: row.no,
            'STAFF NO': row.staff_no,
            'NAME AS PER IC': row.name,
            DIVISION: row.division || '',
            DEPARTMENT: row.department || '',
            POSITION: row.position || '',
        })));
        const book = XLSX.utils.book_new();
        XLSX.utils.book_append_sheet(book, sheet, 'EmployeeData');
        XLSX.writeFile(book, 'employee-data-staff.xlsx');
    } finally {
        exporting.value = false;
    }
};

const printSelected = () => {
    if (!selected.value) return;
    const w = window.open('', '_blank', 'width=900,height=700');
    if (!w) return;

  const sectionHtml = detailSections.value.map((section) => {
    const fields = section.fields
      .map(([label, value]) => `<div class="field"><span class="label">${label}</span><span class="value">${formatValue(value)}</span></div>`)
      .join('');
    return `<section class="block"><h3>${section.title}</h3><div class="grid">${fields}</div></section>`;
  }).join('');

  const childrenRows = (selected.value.children || []).map((child) => `
    <tr>
      <td>${formatValue(child.child_no)}</td>
      <td>${formatValue(child.full_name)}</td>
      <td>${formatValue(child.date_of_birth)}</td>
      <td>${formatValue(child.sex)}</td>
      <td>${formatValue(child.working_education_status || child.marital_status)}</td>
    </tr>
  `).join('');

  const salaryRows = (selected.value.salaries || []).map((salary) => `
    <tr>
      <td>${formatValue(salary.year)}</td>
      <td>${Number(salary.amount || 0).toLocaleString('en-MY', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}</td>
    </tr>
  `).join('');

    w.document.write(`
        <html>
        <head>
            <title>${selected.value.name}</title>
            <style>
        *{box-sizing:border-box}
        @page{size:A4;margin:14mm}
        body{font-family:Segoe UI,Arial,sans-serif;color:#0f172a;background:#fff;margin:0}
        .doc{max-width:980px;margin:0 auto}
        .top{border:1px solid #cbd5e1;border-radius:10px;padding:16px;margin-bottom:14px;background:#f8fafc}
        .top h1{margin:0 0 4px;font-size:24px}
        .meta{font-size:13px;color:#475569;margin:2px 0}
        .meta strong{color:#0f172a}
        .block{border:1px solid #e2e8f0;border-radius:10px;padding:12px;margin:0 0 12px;background:#fff}
        .block h3{margin:0 0 10px;font-size:14px;color:#0f172a}
        .grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px}
        .field{border:1px solid #edf2f7;border-radius:8px;padding:8px;background:#fafafa}
        .label{display:block;font-size:10px;color:#64748b;text-transform:uppercase;font-weight:700;letter-spacing:.4px}
        .value{display:block;font-size:12px;color:#0f172a;margin-top:2px;word-break:break-word}
        table{width:100%;border-collapse:collapse}
        th,td{padding:8px;border-bottom:1px solid #e2e8f0;text-align:left;font-size:12px}
        th{background:#f8fafc;color:#334155}
        @media print{.top{break-inside:avoid}.block{break-inside:avoid}}
            </style>
        </head>
        <body>
      <div class="doc">
        <div class="top">
          <h1>${selected.value.name}</h1>
          <p class="meta">Staff No: <strong>${formatValue(selected.value.staff_no)}</strong></p>
          <p class="meta">Division: <strong>${formatValue(selected.value.division)}</strong> • Department: <strong>${formatValue(selected.value.department)}</strong> • Position: <strong>${formatValue(selected.value.position)}</strong></p>
        </div>
        ${sectionHtml}
        <section class="block">
          <h3>Children</h3>
          ${selected.value.children?.length ? `<table><thead><tr><th>No</th><th>Full Name</th><th>Date of Birth</th><th>Sex</th><th>Status</th></tr></thead><tbody>${childrenRows}</tbody></table>` : '<p class="meta">No children record.</p>'}
        </section>
        <section class="block">
          <h3>Salary History</h3>
          ${selected.value.salaries?.length ? `<table><thead><tr><th>Year</th><th>Amount (RM)</th></tr></thead><tbody>${salaryRows}</tbody></table>` : '<p class="meta">No salary record.</p>'}
        </section>
      </div>
            <script>window.onload = () => window.print();</scr${'ipt'}>
        </body>
        </html>
    `);
    w.document.close();
};

const prevPage = async () => {
    if (currentPage.value > 1) {
        currentPage.value -= 1;
        await fetchList();
    }
};

const nextPage = async () => {
    if (currentPage.value < lastPage.value) {
        currentPage.value += 1;
        await fetchList();
    }
};

watch(search, () => {
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(async () => {
        currentPage.value = 1;
        await fetchList();
    }, 250);
});

watch(showModal, (isOpen) => {
  if (!isOpen) showSectionMenu.value = false;
});

const handleClickOutside = (event) => {
  if (sectionDropdownRef.value && !sectionDropdownRef.value.contains(event.target)) {
    showSectionMenu.value = false;
  }
};

onMounted(() => {
  fetchList();
  document.addEventListener('click', handleClickOutside);
});

const onUnmounted = () => {
  document.removeEventListener('click', handleClickOutside);
};
</script>

<template>
    <div class="app-container">
        <!-- Modern Header -->
        <header class="modern-header">
            <div class="header-top">
                <div class="logo-section">
                    <div class="logo">👥</div>
                    <div class="header-text">
                        <h1>Employee Management</h1>
                        <p>HR Database System</p>
                    </div>
                </div>
            </div>
        </header>

        <!-- Main Content -->
        <div class="main-wrapper">
            <!-- Toolbar -->
            <div class="toolbar-section">
                <div class="search-bar">
                    <span class="search-icon">🔍</span>
                    <input v-model="search" type="text" placeholder="Search by NO, STAFF NO, or NAME..." class="search-input" />
                </div>
                
                <div class="toolbar-right">
                    <div class="stats-box">
                        <div class="stat-item">
                            <span class="stat-label">Total</span>
                            <span class="stat-value">{{ total }}</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-label">Found</span>
                            <span class="stat-value">{{ found }}</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-label">Page</span>
                            <span class="stat-value">{{ currentPage }}/{{ lastPage }}</span>
                        </div>
                    </div>

                    <div class="action-buttons">
                        <button class="btn btn-primary" @click="openCreate">
                            <span class="icon">➕</span> New
                        </button>
                        <button class="btn btn-secondary" :disabled="!selected" @click="openEdit">
                            <span class="icon">✏️</span> Edit
                        </button>
                        <button class="btn btn-danger" :disabled="!selected" @click="removeStaff">
                            <span class="icon">🗑️</span> Delete
                        </button>
                        <div class="dropdown-menu">
                            <button class="btn btn-secondary">
                                <span class="icon">📤</span> Export
                            </button>
                            <div class="dropdown-content">
                                <button @click="downloadCsv" :disabled="exporting">
                                    <span class="icon">📊</span> CSV
                                </button>
                                <button @click="downloadExcel" :disabled="exporting">
                                    <span class="icon">📈</span> Excel
                                </button>
                                <button :disabled="!selected" @click="printSelected">
                                    <span class="icon">🖨️</span> Print
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Error Alert -->
            <div v-if="error" class="alert-error">
                <span class="alert-icon">⚠️</span>
                <span>{{ error }}</span>
            </div>

            <!-- List View -->
            <div v-if="currentView === 'list'" class="content-grid">
              <div class="table-container">
                <div class="table-section">
                  <table class="modern-table">
                    <thead>
                      <tr>
                        <th class="col-no">NO</th>
                        <th class="col-staff-no">STAFF NO</th>
                        <th class="col-name">NAME</th>
                        <th class="col-division">DIVISION</th>
                        <th class="col-position">POSITION</th>
                      </tr>
                    </thead>
                    <tbody>
                      <tr v-if="loading" class="row-loading">
                        <td colspan="5" class="cell-empty">⏳ Loading...</td>
                      </tr>
                      <tr v-else-if="rows.length===0" class="row-empty">
                        <td colspan="5" class="cell-empty">📭 No employees found</td>
                      </tr>
                      <tr
                        v-for="r in rows"
                        :key="r.id"
                        :class="['row-item', { 'row-active': selected?.id===r.id }]"
                        @click="goToDetails(r.id)"
                      >
                        <td class="col-no">{{ r.no }}</td>
                        <td class="col-staff-no">{{ r.staff_no }}</td>
                        <td class="col-name">{{ r.name }}</td>
                        <td class="col-division">{{ r.division || '—' }}</td>
                        <td class="col-position">{{ r.position || '—' }}</td>
                      </tr>
                    </tbody>
                  </table>

                  <div class="pagination">
                    <button class="btn btn-small" :disabled="currentPage <= 1" @click="prevPage">
                      ◀ Previous
                    </button>
                    <button class="btn btn-small" :disabled="currentPage >= lastPage" @click="nextPage">
                      Next ▶
                    </button>
                  </div>
                </div>
              </div>
            </div>

            <!-- Detail Page View -->
            <div v-else class="detail-page-wrap">
              <div class="detail-page-header">
                <button class="btn btn-secondary" @click="backToList">← Back to list</button>
                <div class="detail-page-actions">
                  <button class="btn btn-secondary" :disabled="!selected" @click="openEdit">✏️ Edit</button>
                  <button class="btn btn-danger" :disabled="!selected" @click="removeStaff">🗑️ Delete</button>
                  <button class="btn btn-secondary" :disabled="!selected" @click="printSelected">🖨️ Print</button>
                </div>
              </div>

              <div v-if="selected" class="detail-page-card">
                <div class="detail-page-title-row">
                  <h2>{{ selected.name }}</h2>
                  <p>Staff No: <strong>{{ selected.staff_no }}</strong></p>
                  <div class="detail-page-meta">
                    <span class="meta-chip">Division: {{ formatValue(selected.division) }}</span>
                    <span class="meta-chip">Department: {{ formatValue(selected.department) }}</span>
                    <span class="meta-chip">Position: {{ formatValue(selected.position) }}</span>
                    <span class="meta-chip">Job Status: {{ formatValue(selected.job_status) }}</span>
                  </div>
                </div>

                <div class="detail-grid-section" v-for="section in detailSections" :key="section.title">
                  <h3>{{ section.title }}</h3>
                  <div class="detail-grid">
                    <div class="detail-item" v-for="([label, value], idx) in section.fields" :key="`${section.title}-${idx}`">
                      <span class="detail-label">{{ label }}</span>
                      <span class="detail-value">{{ formatValue(value) }}</span>
                    </div>
                  </div>
                </div>

                <div class="detail-grid-section">
                  <h3>Children</h3>
                  <div v-if="selected.children?.length" class="embedded-table-wrap">
                    <table class="embedded-table">
                      <thead>
                        <tr><th>No</th><th>Full Name</th><th>Date of Birth</th><th>Sex</th><th>Status</th></tr>
                      </thead>
                      <tbody>
                        <tr v-for="(child, i) in selected.children" :key="i">
                          <td>{{ child.child_no }}</td>
                          <td>{{ child.full_name || '—' }}</td>
                          <td>{{ child.date_of_birth || '—' }}</td>
                          <td>{{ child.sex || '—' }}</td>
                          <td>{{ child.working_education_status || child.marital_status || '—' }}</td>
                        </tr>
                      </tbody>
                    </table>
                  </div>
                  <p v-else class="section-stat">No children record.</p>
                </div>

                <div class="detail-grid-section">
                  <h3>Salary History</h3>
                  <div v-if="selected.salaries?.length" class="embedded-table-wrap">
                    <table class="embedded-table">
                      <thead>
                        <tr><th>Year</th><th>Amount (RM)</th></tr>
                      </thead>
                      <tbody>
                        <tr v-for="(salary, i) in selected.salaries" :key="i">
                          <td>{{ salary.year }}</td>
                          <td>{{ parseFloat(salary.amount || 0).toLocaleString('en-MY', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) }}</td>
                        </tr>
                      </tbody>
                    </table>
                  </div>
                  <p v-else class="section-stat">No salary record.</p>
                </div>
              </div>

              <div v-else class="table-container">
                <div class="cell-empty">No details selected.</div>
              </div>
            </div>
        </div>

        <!-- Modern Modal -->
        <transition name="modal-fade">
            <div v-if="showModal" class="modal-overlay">
                <div class="modal-dialog">
                    <!-- Modal Header -->
                    <div class="modal-header">
                        <div>
                            <h2 class="modal-title">{{ editingId ? '✏️ Edit Staff Member' : '➕ Add New Staff' }}</h2>
                        </div>
                        <button class="btn-close" @click="showModal = false">✕</button>
                    </div>

                    <!-- Subsection Dropdown -->
                    <div class="tabs-container">
                      <div class="section-dropdown" :class="{ complete: isSectionComplete(activeTab) }" ref="sectionDropdownRef">
                        <button
                          type="button"
                          class="section-trigger"
                          @click="showSectionMenu = !showSectionMenu"
                          :aria-expanded="showSectionMenu"
                        >
                          <span class="section-trigger-label">Section: {{ activeTabConfig.label }}</span>
                          <span v-if="isSectionComplete(activeTab)" class="section-trigger-badge">✓</span>
                          <span class="section-trigger-caret">{{ showSectionMenu ? '▲' : '▼' }}</span>
                        </button>

                        <div v-if="showSectionMenu" class="section-menu">
                          <button
                            v-for="tab in tabs"
                            :key="tab.key"
                            type="button"
                            :class="['section-option', { active: activeTab === tab.key, complete: isSectionComplete(tab.key) }]"
                            @click="selectSection(tab.key)"
                          >
                            <span>{{ tab.label }}</span>
                            <span v-if="isSectionComplete(tab.key)" class="section-option-badge">✓</span>
                          </button>
                        </div>
                      </div>
                    </div>

                    <!-- Form Content -->
                    <div class="modal-body">
                        <!-- Basic Info Tab -->
                        <div v-if="activeTab === 'basic'" class="form-grid">
                            <div class="form-group">
                                <label class="form-label">NO *</label>
                                <input v-model.number="form.no" type="number" class="form-input" />
                                <span v-if="fieldError('no')" class="form-error">{{ fieldError('no') }}</span>
                            </div>
                            <div class="form-group">
                                <label class="form-label">STAFF NO *</label>
                                <input v-model="form.staff_no" class="form-input" />
                                <span v-if="fieldError('staff_no')" class="form-error">{{ fieldError('staff_no') }}</span>
                            </div>
                            <div class="form-group full">
                                <label class="form-label">NAME AS PER IC *</label>
                                <input v-model="form.name" class="form-input" />
                                <span v-if="fieldError('name')" class="form-error">{{ fieldError('name') }}</span>
                            </div>
                            <div class="form-group">
                                <label class="form-label">NRIC</label>
                                <input v-model="form.nric" class="form-input" />
                            </div>
                            <div class="form-group">
                                <label class="form-label">Date of Birth</label>
                                <input v-model="form.date_of_birth" type="date" class="form-input" />
                            </div>
                            <div class="form-group">
                                <label class="form-label">Sex</label>
                                <select v-model="form.sex" class="form-select">
                                    <option value="">Select...</option>
                                    <option v-for="opt in sexOptions" :key="opt" :value="opt">{{ opt }}</option>
                                </select>
                            </div>
                        </div>

                        <!-- Personal Info Tab -->
                        <div v-if="activeTab === 'personal'" class="form-grid">
                            <div class="form-group">
                                <label class="form-label">Place of Birth</label>
                                <input v-model="form.place_of_birth" class="form-input" />
                            </div>
                            <div class="form-group">
                                <label class="form-label">Phone Mobile</label>
                                <input v-model="form.phone_mobile" class="form-input" />
                            </div>
                            <div class="form-group">
                                <label class="form-label">Phone Home</label>
                                <input v-model="form.phone_home" class="form-input" />
                            </div>
                            <div class="form-group">
                                <label class="form-label">Email Work</label>
                                <input v-model="form.email_work" type="email" class="form-input" />
                            </div>
                            <div class="form-group">
                                <label class="form-label">Email Personal</label>
                                <input v-model="form.email_personal" type="email" class="form-input" />
                            </div>
                            <div class="form-group">
                                <label class="form-label">Race</label>
                                <input v-model="form.race" class="form-input" />
                            </div>
                            <div class="form-group">
                                <label class="form-label">Nationality</label>
                                <input v-model="form.nationality" class="form-input" />
                            </div>
                            <div class="form-group">
                                <label class="form-label">Religion</label>
                                <input v-model="form.religion" class="form-input" />
                            </div>
                            <div class="form-group full">
                                <label class="form-label">Permanent Address</label>
                                <textarea v-model="form.permanent_address" class="form-textarea" rows="3"></textarea>
                            </div>
                            <div class="form-group full">
                                <label class="form-label">Current Address</label>
                                <textarea v-model="form.current_address" class="form-textarea" rows="3"></textarea>
                            </div>
                            <div class="form-group full">
                                <label class="form-label">Mailing Address</label>
                                <textarea v-model="form.mailing_address" class="form-textarea" rows="3"></textarea>
                            </div>
                        </div>

                        <!-- Emergency Tab -->
                        <div v-if="activeTab === 'emergency'" class="form-grid">
                            <div class="form-group full">
                                <label class="form-label">Emergency Name</label>
                                <input v-model="form.emergency_name" class="form-input" />
                            </div>
                            <div class="form-group">
                                <label class="form-label">Relationship</label>
                                <input v-model="form.emergency_relationship" class="form-input" />
                            </div>
                            <div class="form-group">
                                <label class="form-label">Mobile</label>
                                <input v-model="form.emergency_phone_mobile" class="form-input" />
                            </div>
                            <div class="form-group">
                                <label class="form-label">Home</label>
                                <input v-model="form.emergency_phone_home" class="form-input" />
                            </div>
                            <div class="form-group full">
                                <label class="form-label">Address</label>
                                <textarea v-model="form.emergency_address" class="form-textarea" rows="3"></textarea>
                            </div>
                        </div>

                        <!-- Statutory Tab -->
                        <div v-if="activeTab === 'statutory'" class="form-grid">
                            <div class="form-group">
                                <label class="form-label">Bank Name</label>
                                <input v-model="form.bank_name" class="form-input" />
                            </div>
                            <div class="form-group">
                                <label class="form-label">Branch</label>
                                <input v-model="form.bank_branch" class="form-input" />
                            </div>
                            <div class="form-group">
                                <label class="form-label">Account No</label>
                                <input v-model="form.account_no" class="form-input" />
                            </div>
                            <div class="form-group">
                                <label class="form-label">KWSP No</label>
                                <input v-model="form.kwsp_no" class="form-input" />
                            </div>
                            <div class="form-group">
                                <label class="form-label">KWSP Employee Contribution</label>
                                <input v-model.number="form.kwsp_employee_contribution" type="number" step="0.01" class="form-input" />
                            </div>
                            <div class="form-group">
                                <label class="form-label">Income Tax No</label>
                                <input v-model="form.income_tax_no" class="form-input" />
                            </div>
                            <div class="form-group">
                                <label class="form-label">SOCSO No</label>
                                <input v-model="form.socso_no" class="form-input" />
                            </div>
                        </div>

                        <!-- Job Tab -->
                        <div v-if="activeTab === 'job'" class="form-grid">
                            <div class="form-group">
                                <label class="form-label">Division</label>
                                <input v-model="form.division" class="form-input" />
                            </div>
                            <div class="form-group">
                                <label class="form-label">Department</label>
                                <input v-model="form.department" class="form-input" />
                            </div>
                            <div class="form-group">
                                <label class="form-label">Position</label>
                                <input v-model="form.position" class="form-input" />
                            </div>
                            <div class="form-group">
                                <label class="form-label">Job Status</label>
                                <select v-model="form.job_status" class="form-select">
                                    <option value="">Select...</option>
                                    <option v-for="opt in jobStatusOptions" :key="opt" :value="opt">{{ opt }}</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Hire Date (MTSB)</label>
                                <input v-model="form.hire_date_mtsb" type="date" class="form-input" />
                            </div>
                            <div class="form-group">
                                <label class="form-label">Hire Date (MSB)</label>
                                <input v-model="form.hire_date_msb" type="date" class="form-input" />
                            </div>
                            <div class="form-group">
                                <label class="form-label">Confirmation Date</label>
                                <input v-model="form.confirmation_of_appointment" type="date" class="form-input" />
                            </div>
                            <div class="form-group">
                                <label class="form-label">End Duty</label>
                                <input v-model="form.end_duty" type="date" class="form-input" />
                            </div>
                            <div class="form-group">
                                <label class="form-label">Passport No</label>
                                <input v-model="form.passport_no" class="form-input" />
                            </div>
                            <div class="form-group">
                                <label class="form-label">Passport Expiry</label>
                                <input v-model="form.passport_expired_date" type="date" class="form-input" />
                            </div>
                            <div class="form-group">
                                <label class="form-label">Employment Pass No</label>
                                <input v-model="form.employment_pass_no" class="form-input" />
                            </div>
                            <div class="form-group">
                                <label class="form-label">Employment Pass Expiry</label>
                                <input v-model="form.employment_pass_expired_date" type="date" class="form-input" />
                            </div>
                        </div>

                        <!-- Family Tab -->
                        <div v-if="activeTab === 'family'" class="form-grid">
                            <div class="form-group">
                                <label class="form-label">Marital Status</label>
                                <select v-model="form.marital_status" class="form-select">
                                    <option value="">Select...</option>
                                    <option v-for="opt in maritalOptions" :key="opt" :value="opt">{{ opt }}</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Spouse Name</label>
                                <input v-model="form.spouse_name" class="form-input" />
                            </div>
                            <div class="form-group">
                                <label class="form-label">Spouse Nationality</label>
                                <input v-model="form.spouse_nationality" class="form-input" />
                            </div>
                            <div class="form-group">
                                <label class="form-label">Spouse IC No</label>
                                <input v-model="form.spouse_ic_no" class="form-input" />
                            </div>
                            <div class="form-group">
                                <label class="form-label">Spouse Income Tax No</label>
                                <input v-model="form.spouse_income_tax_no" class="form-input" />
                            </div>
                            <div class="form-group">
                                <label class="form-label">Spouse Working</label>
                                <select v-model="form.spouse_working" class="form-select">
                                    <option v-for="opt in yesNoOptions" :key="String(opt.value)" :value="opt.value">{{ opt.label }}</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Total Children</label>
                                <input v-model.number="form.total_children" type="number" class="form-input" />
                            </div>
                            <div class="form-group">
                                <label class="form-label">Below 18</label>
                                <input v-model.number="form.total_children_below_18" type="number" class="form-input" />
                            </div>
                            <div class="form-group">
                                <label class="form-label">Above 18</label>
                                <input v-model.number="form.total_children_above_18" type="number" class="form-input" />
                            </div>
                            <div class="form-group">
                                <label class="form-label">Father Name</label>
                                <input v-model="form.father_name" class="form-input" />
                            </div>
                            <div class="form-group">
                                <label class="form-label">Mother Name</label>
                                <input v-model="form.mother_name" class="form-input" />
                            </div>
                        </div>

                        <!-- Children Tab -->
                        <div v-if="activeTab === 'children'" class="modal-content-section">
                            <button class="btn btn-primary btn-sm" @click="addChild">
                                ➕ Add Child
                            </button>
                            <div class="children-list">
                                <div v-for="(c, idx) in form.children" :key="idx" class="child-row">
                                    <input v-model.number="c.child_no" type="number" placeholder="No" class="form-input" style="width: 60px;" />
                                    <input v-model="c.full_name" placeholder="Full name" class="form-input" />
                                    <input v-model="c.date_of_birth" type="date" class="form-input" />
                                    <button type="button" class="btn btn-danger btn-sm" @click="removeChild(idx)">🗑️</button>
                                </div>
                            </div>
                        </div>

                        <!-- Salary Tab -->
                        <div v-if="activeTab === 'salary'" class="modal-content-section">
                            <button class="btn btn-primary btn-sm" @click="addSalary">
                                ➕ Add Salary
                            </button>
                            <div class="salary-list">
                                <div v-for="(s, idx) in form.salaries" :key="idx" class="salary-row">
                                    <input v-model.number="s.year" type="number" placeholder="Year" class="form-input" style="width: 100px;" />
                                    <input v-model.number="s.amount" type="number" step="0.01" placeholder="Amount" class="form-input" />
                                    <button type="button" class="btn btn-danger btn-sm" @click="removeSalary(idx)">🗑️</button>
                                </div>
                            </div>
                        </div>

                        <!-- Academic Tab -->
                        <div v-if="activeTab === 'academic'" class="form-grid">
                            <div class="form-group">
                                <label class="form-label">Qualification Level</label>
                                <input v-model="form.qualification_level" class="form-input" />
                            </div>
                            <div class="form-group">
                                <label class="form-label">Course Name</label>
                                <input v-model="form.course_name" class="form-input" />
                            </div>
                            <div class="form-group">
                                <label class="form-label">Institution Name</label>
                                <input v-model="form.institution_name" class="form-input" />
                            </div>
                            <div class="form-group">
                                <label class="form-label">Graduation Year</label>
                                <input v-model.number="form.graduation_year" type="number" class="form-input" />
                            </div>
                            <div class="form-group">
                                <label class="form-label">CGPA</label>
                                <input v-model.number="form.cgpa" type="number" step="0.01" min="0" max="4" class="form-input" />
                            </div>
                            <div class="form-group">
                                <label class="form-label">Declaration Correct</label>
                                <select v-model="form.declaration_correct" class="form-select">
                                    <option v-for="opt in yesNoOptions" :key="String(opt.value)" :value="opt.value">{{ opt.label }}</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Modal Footer -->
                    <div class="modal-footer">
                        <button class="btn btn-outline" @click="showModal = false">Cancel</button>
                        <button class="btn btn-secondary" @click="save(false)" :disabled="saving">
                            💾 Save Section
                        </button>
                        <button class="btn btn-primary" @click="save(true)" :disabled="saving">
                            💾 Save & Close
                        </button>
                    </div>
                </div>
            </div>
        </transition>
    </div>
</template>

<style scoped>
* { box-sizing: border-box; }

/* Corporate Color Palette */
:root {
  --primary: #1e40af;
  --primary-light: #3b82f6;
  --primary-dark: #1e3a8a;
  --secondary: #6b7280;
  --success: #059669;
  --error: #dc2626;
  --warning: #d97706;
  --danger: #dc2626;
  --bg: #f5f5f5;
  --bg-light: #ffffff;
  --bg-card: #ffffff;
  --text-primary: #1f2937;
  --text-secondary: #4b5563;
  --text-tertiary: #6b7280;
  --border: #d1d5db;
  --border-light: #e5e7eb;
}

/* App Container */
.app-container {
  min-height: 100vh;
  background: var(--bg);
  display: flex;
  flex-direction: column;
  font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
  color: var(--text-primary);
}

/* Corporate Header */
.modern-header {
  background: #1f2937;
  color: white;
  padding: 24px 40px;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
  border-bottom: 1px solid #111827;
}

.header-top {
  max-width: 1680px;
  margin: 0 auto;
  width: 100%;
}

.logo-section {
  display: flex;
  align-items: center;
  gap: 16px;
}

.logo {
  font-size: 36px;
  display: flex;
  align-items: center;
  justify-content: center;
  background: transparent;
  width: 48px;
  height: 48px;
  border-radius: 0;
}

.header-text h1 {
  margin: 0;
  font-size: 24px;
  font-weight: 600;
  letter-spacing: 0;
}

.header-text p {
  margin: 4px 0 0;
  opacity: 0.9;
  font-size: 12px;
  font-weight: 400;
}

/* Main Wrapper */
.main-wrapper {
  flex: 1;
  max-width: 1680px;
  margin: 0 auto;
  width: 100%;
  display: flex;
  flex-direction: column;
  padding: 32px 40px;
  gap: 24px;
}

/* Toolbar Section */
.toolbar-section {
  display: flex;
  gap: 16px;
  align-items: center;
  flex-wrap: wrap;
}

.search-bar {
  flex: 1;
  min-width: 280px;
  position: relative;
  display: flex;
  align-items: center;
}

.search-icon {
  position: absolute;
  left: 14px;
  font-size: 17px;
  color: var(--text-tertiary);
}

.search-input {
  width: 100%;
  padding: 10px 40px 10px 44px;
  border: 1px solid var(--border);
  border-radius: 4px;
  background: white;
  font-size: 14px;
  color: var(--text-primary);
  transition: border-color 0.2s;
}

.search-input:focus {
  outline: none;
  border-color: var(--primary);
  box-shadow: none;
  background: white;
}

.search-input::placeholder {
  color: var(--text-tertiary);
}

.toolbar-right {
  display: flex;
  gap: 16px;
  align-items: center;
  flex-wrap: wrap;
}

/* Stats Box */
.stats-box {
  display: flex;
  gap: 28px;
  padding: 12px 16px;
  background: white;
  border-radius: 4px;
  border: 1px solid var(--border);
  box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
}

.stat-item {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 6px;
}

.stat-label {
  font-size: 10px;
  font-weight: 700;
  color: var(--text-tertiary);
  text-transform: uppercase;
  letter-spacing: 0.8px;
}

.stat-value {
  font-size: 20px;
  font-weight: 700;
  color: var(--primary);
}

/* Action Buttons */
.action-buttons {
  display: flex;
  gap: 8px;
}

.btn {
  padding: 10px 16px;
  border: 1px solid transparent;
  border-radius: 4px;
  cursor: pointer;
  font-size: 13px;
  font-weight: 500;
  display: inline-flex;
  align-items: center;
  gap: 7px;
  transition: all 0.15s;
  white-space: nowrap;
  position: relative;
}

.btn:hover:not(:disabled) {
  transform: none;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
}

.btn:active:not(:disabled) {
  transform: none;
}

.btn:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.btn-primary {
  background: var(--primary);
  color: white;
  box-shadow: none;
}

.btn-primary:hover:not(:disabled) {
  background: var(--primary-dark);
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
}

.btn-secondary {
  background: white;
  color: var(--text-primary);
  border: 1px solid var(--border);
}

.btn-secondary:hover:not(:disabled) {
  background: var(--bg);
  border-color: var(--primary);
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
}

.btn-danger {
  background: white;
  color: #991b1b;
  border: 1px solid #fecaca;
}

.btn-danger:hover:not(:disabled) {
  background: #fef2f2;
  border-color: var(--danger);
}

.btn-outline {
  background: transparent;
  color: var(--text-primary);
  border: 1px solid var(--border);
}

.btn-outline:hover:not(:disabled) {
  background: var(--bg);
  border-color: var(--primary);
}

.btn-small {
  padding: 8px 12px;
  font-size: 12px;
}

.btn-sm {
  padding: 6px 11px;
  font-size: 12px;
}

/* Dropdown Menu */
.dropdown-menu {
  position: relative;
}

.dropdown-content {
  display: none;
  position: absolute;
  top: 100%;
  right: 0;
  background: white;
  border: 1px solid var(--border);
  border-radius: 8px;
  min-width: 140px;
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
  margin-top: 4px;
  z-index: 100;
}

.dropdown-content button {
  width: 100%;
  justify-content: flex-start;
  padding: 11px 14px;
  border: none;
  background: transparent;
  cursor: pointer;
  font-size: 13px;
  text-align: left;
  transition: all 0.2s ease;
  box-shadow: none;
  color: var(--text-primary);
}

.dropdown-content button:hover {
  background: var(--bg);
  transform: none;
  box-shadow: none;
  color: var(--primary);
}

.dropdown-menu:hover .dropdown-content {
  display: block;
}

/* Alert */
.alert-error {
  padding: 14px 16px;
  background: #fef2f2;
  border-left: 4px solid var(--danger);
  border-radius: 7px;
  color: #991b1b;
  font-size: 13px;
  display: flex;
  align-items: center;
  gap: 12px;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
}

.alert-icon {
  font-size: 17px;
}

/* Content Grid */
.content-grid {
  display: block;
  flex: 1;
  min-height: 0;
}

/* Table Container */
.table-container {
  background: white;
  border-radius: 4px;
  box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
  border: 1px solid var(--border);
  overflow: hidden;
  display: flex;
  flex-direction: column;
}

.table-section {
  display: flex;
  flex-direction: column;
  flex: 1;
  min-height: 0;
}

.modern-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 13px;
}

.modern-table thead {
  background: #f9fafb;
  border-bottom: 1px solid var(--border);
  position: sticky;
  top: 0;
  z-index: 10;
}

.modern-table th {
  padding: 15px 16px;
  text-align: left;
  font-weight: 700;
  color: var(--text-primary);
  font-size: 11px;
  text-transform: uppercase;
  letter-spacing: 0.6px;
  background: transparent;
}

.modern-table td {
  padding: 15px 16px;
  border-bottom: 1px solid var(--border-light);
  color: var(--text-secondary);
}

.modern-table tbody {
  overflow-y: auto;
}

.row-item {
  cursor: pointer;
  transition: all 0.18s cubic-bezier(0.4, 0, 0.2, 1);
  background: white;
}

.row-item:hover {
  background: #f3f4f6;
}

.row-active {
  background: #f0f4ff;
  border-left: 2px solid var(--primary);
}

.row-active td:first-child {
  padding-left: 13px;
}

.row-active td {
  color: var(--text-primary);
  font-weight: 600;
}

.row-loading,
.row-empty {
  background: white;
}

.cell-empty {
  text-align: center;
  padding: 40px 16px !important;
  color: var(--text-tertiary);
}

/* Column Widths */
.col-no { width: 60px; }
.col-staff-no { width: 100px; }
.col-name { flex: 1; min-width: 150px; }
.col-division { width: 120px; }
.col-position { width: 150px; }

/* Pagination */
.pagination {
  padding: 16px 16px;
  border-top: 1px solid var(--border);
  display: flex;
  gap: 8px;
  justify-content: flex-end;
  background: linear-gradient(to right, #f8fafc, #f1f5f9);
}

/* Details Container */
.details-container {
  background: white;
  border-radius: 12px;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
  overflow: hidden;
  display: flex;
  flex-direction: column;
}

.details-card {
  padding: 24px;
  overflow-y: auto;
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.details-title {
  margin: 0;
  font-size: 14px;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.5px;
  color: var(--text-secondary);
  padding-bottom: 12px;
  border-bottom: 1px solid var(--border);
}

.details-content {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.detail-header {
  display: flex;
  gap: 12px;
  align-items: flex-start;
}

.avatar {
  width: 48px;
  height: 48px;
  border-radius: 50%;
  background: var(--primary);
  color: white;
  display: flex;
  align-items: center;
  justify-content: center;
  font-weight: 700;
  font-size: 18px;
  flex-shrink: 0;
}

.employee-name {
  margin: 0;
  font-size: 15px;
  font-weight: 700;
  color: var(--text-primary);
}

.employee-meta {
  margin: 4px 0 0;
  font-size: 12px;
  color: var(--text-tertiary);
}

.detail-info {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.info-row {
  display: grid;
  grid-template-columns: 80px 1fr;
  gap: 12px;
  font-size: 13px;
}

.info-label {
  font-weight: 600;
  color: var(--text-secondary);
  text-transform: uppercase;
  font-size: 11px;
  letter-spacing: 0.5px;
}

.info-value {
  color: var(--text-primary);
}

.detail-section {
  padding-top: 12px;
  border-top: 1px solid var(--border);
}

.section-title {
  margin: 0 0 8px;
  font-size: 12px;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.5px;
  color: var(--text-secondary);
}

.job-info {
  display: flex;
  flex-direction: column;
  gap: 6px;
  font-size: 13px;
}

.job-info p {
  margin: 0;
  color: var(--text-secondary);
}

.job-info strong {
  color: var(--text-primary);
}

.section-stat {
  margin: 0;
  font-size: 13px;
  color: var(--text-secondary);
  padding: 8px 0;
}

.salary-preview {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.salary-item {
  display: flex;
  justify-content: space-between;
  padding: 8px 12px;
  background: var(--bg);
  border-radius: 6px;
  font-size: 12px;
}

.year {
  font-weight: 600;
  color: var(--text-primary);
}

.amount {
  color: var(--primary);
  font-weight: 600;
}

.details-empty {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 12px;
  padding: 40px 20px;
  text-align: center;
}

.empty-icon {
  font-size: 36px;
  margin: 0;
}

.empty-text {
  margin: 0;
  font-size: 13px;
  color: var(--text-tertiary);
}

/* Modal */
.modal-fade-enter-active,
.modal-fade-leave-active {
  transition: opacity 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

.modal-fade-enter-from,
.modal-fade-leave-to {
  opacity: 0;
}

.modal-overlay {
  position: fixed;
  inset: 0;
  background: rgba(0, 0, 0, 0.4);
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 20px;
  z-index: 1000;
  backdrop-filter: none;
}

.modal-dialog {
  background: white;
  border-radius: 4px;
  border: 1px solid var(--border);
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
  width: min(900px, 100%);
  height: min(90vh, 780px);
  max-height: 90vh;
  display: flex;
  flex-direction: column;
  overflow: hidden;
}

.modal-header {
  padding: 20px 24px;
  border-bottom: 1px solid var(--border);
  display: flex;
  justify-content: space-between;
  align-items: center;
  background: #f9fafb;
  flex-shrink: 0;
}

.modal-title {
  margin: 0;
  font-size: 16px;
  font-weight: 700;
  color: var(--text-primary);
}

.btn-close {
  width: 32px;
  height: 32px;
  border: none;
  background: transparent;
  font-size: 20px;
  cursor: pointer;
  color: var(--text-secondary);
  display: flex;
  align-items: center;
  justify-content: center;
  transition: all 0.2s;
  padding: 0;
  margin: 0;
  box-shadow: none;
}

.btn-close:hover {
  color: var(--text-primary);
  background: var(--bg);
}

/* Tabs Container */
.tabs-container {
  border-bottom: 1px solid var(--border);
  background: white;
  overflow: visible;
  flex-shrink: 0;
  padding: 10px 20px;
}

.tabs-container {
  position: relative;
  z-index: 25;
}

.section-dropdown {
  position: relative;
  width: min(360px, 100%);
}

@keyframes slideDown {
  from {
    opacity: 0;
    transform: translateY(-4px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

.section-trigger {
  width: 100%;
  height: 46px;
  border: 1px solid var(--border);
  border-radius: 4px;
  background: white;
  color: var(--text-primary);
  padding: 0 14px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  font-size: 13px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.15s;
  box-shadow: none;
}

.section-trigger:hover {
  border-color: var(--primary);
  background: white;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08);
}

.section-trigger:active {
  box-shadow: 0 1px 2px rgba(0, 0, 0, 0.08);
}

.section-trigger-label {
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
  flex: 1;
  font-size: 13px;
  letter-spacing: 0.3px;
}

.section-trigger-caret {
  color: var(--text-tertiary);
  font-size: 12px;
  min-width: 18px;
  text-align: right;
  transition: transform 0.25s cubic-bezier(0.4, 0, 0.2, 1);
}

.section-trigger-badge {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-width: 18px;
  width: 18px;
  height: 18px;
  background: var(--success);
  color: white;
  border-radius: 50%;
  font-size: 10px;
  font-weight: 700;
  box-shadow: none;
}

.section-dropdown.complete .section-trigger {
  border-color: var(--success);
  background: #f0fdf4;
  color: #15803d;
}

.section-dropdown.complete .section-trigger:hover {
  border-color: #059669;
  box-shadow: 0 1px 3px rgba(5, 150, 105, 0.1);
}

.section-menu {
  position: absolute;
  top: calc(100% + 6px);
  left: 0;
  right: 0;
  z-index: 40;
  background: #ffffff;
  border: 1px solid var(--border);
  border-radius: 4px;
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.12);
  padding: 4px;
  max-height: 360px;
  overflow-y: auto;
  animation: slideDown 0.2s cubic-bezier(0.4, 0, 0.2, 1);
}

.section-option {
  width: 100%;
  height: 40px;
  border: 1px solid transparent;
  border-radius: 3px;
  background: #ffffff;
  color: var(--text-secondary);
  padding: 0 12px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  font-size: 13px;
  font-weight: 500;
  cursor: pointer;
  transition: all 0.15s;
  margin-bottom: 1px;
}

.section-option:last-child {
  margin-bottom: 0;
}

.section-option:hover {
  background: #f9fafb;
  border-color: #d1d5db;
  padding-left: 12px;
  color: var(--primary);
}

.section-option.active {
  border-color: var(--primary);
  background: #eff6ff;
  color: var(--primary);
  font-weight: 600;
  box-shadow: none;
}

.section-option.complete {
  color: #15803d;
  background: #f0fdf4;
  border-color: #a7f3d0;
}

.section-option.complete:hover {
  background: #ecfdf5;
  border-color: #6ee7b7;
  padding-left: 12px;
}

.section-option.complete.active {
  border-color: var(--success);
  background: #ecfdf5;
  box-shadow: none;
  color: #15803d;
  font-weight: 600;
}

.section-option-badge {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-width: 18px;
  width: 18px;
  height: 18px;
  background: var(--success);
  color: white;
  border-radius: 50%;
  font-size: 10px;
  font-weight: 700;
  box-shadow: none;
  flex-shrink: 0;
  margin-left: 8px;
}

/* Modal Body */
.modal-body {
  flex: 1;
  overflow-y: auto;
  padding: 28px;
  background: white;
  min-height: 430px;
}

.form-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
  gap: 18px;
  min-height: 430px;
  align-content: start;
}

.form-group {
  display: flex;
  flex-direction: column;
  gap: 7px;
}

.form-group.full {
  grid-column: 1 / -1;
}

.form-label {
  font-size: 11px;
  font-weight: 700;
  color: var(--text-primary);
  text-transform: uppercase;
  letter-spacing: 0.6px;
}

.form-input,
.form-select,
.form-textarea {
  padding: 10px 12px;
  border: 1px solid var(--border);
  border-radius: 4px;
  font-size: 13px;
  font-family: inherit;
  color: var(--text-primary);
  background: white;
  transition: border-color 0.15s;
}

.form-input::placeholder,
.form-textarea::placeholder {
  color: var(--text-tertiary);
}

.form-input:focus,
.form-select:focus,
.form-textarea:focus {
  outline: none;
  border-color: var(--primary);
  box-shadow: none;
  background: white;
}

.form-textarea {
  resize: vertical;
  min-height: 88px;
}

.form-error {
  font-size: 11px;
  color: #b91c1c;
  font-weight: 600;
  min-height: 16px;
}

/* Special Sections */
.modal-content-section {
  display: flex;
  flex-direction: column;
  gap: 12px;
  padding: 0;
  background: white;
  min-height: 430px;
}

.children-list,
.salary-list {
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.child-row,
.salary-row {
  display: grid;
  grid-template-columns: 60px 1fr 120px 60px;
  gap: 10px;
  align-items: center;
}

/* Modal Footer */
.modal-footer {
  padding: 16px 24px;
  border-top: 1px solid var(--border);
  background: #f9fafb;
  display: flex;
  justify-content: flex-end;
  gap: 10px;
  flex-shrink: 0;
}

.modal-footer .btn,
.detail-page-actions .btn {
  border-width: 1px;
  border-style: solid;
}

.modal-footer .btn-primary,
.detail-page-actions .btn-primary {
  border-color: var(--primary);
}

.modal-footer .btn-secondary,
.detail-page-actions .btn-secondary {
  border-color: #cbd5e1;
}

/* Full detail page */
.detail-page-wrap {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.detail-page-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
  flex-wrap: wrap;
}

.detail-page-actions {
  display: flex;
  gap: 8px;
  flex-wrap: wrap;
}

.detail-page-card {
  background: white;
  border: 1px solid var(--border);
  border-radius: 4px;
  box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
  padding: 24px;
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.detail-page-title-row {
  border-bottom: 1px solid var(--border);
  padding-bottom: 18px;
}

.detail-page-title-row h2 {
  margin: 0;
  color: var(--text-primary);
  font-size: 22px;
  letter-spacing: 0;
  font-weight: 600;
}

.detail-page-title-row p {
  margin: 8px 0 0;
  color: var(--text-secondary);
  font-size: 14px;
}

.detail-page-meta {
  margin-top: 14px;
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
}

.meta-chip {
  font-size: 12px;
  color: var(--text-primary);
  border: 1px solid var(--border);
  border-radius: 4px;
  padding: 6px 12px;
  background: var(--bg);
  font-weight: 500;
}

.detail-grid-section {
  border: 1px solid var(--border);
  border-radius: 4px;
  padding: 14px;
  background: white;
}

.detail-grid-section h3 {
  margin: 0 0 14px;
  font-size: 12px;
  color: var(--text-primary);
  text-transform: uppercase;
  letter-spacing: 0.6px;
  font-weight: 700;
}

.detail-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
  gap: 12px;
}

.detail-item {
  display: flex;
  flex-direction: column;
  gap: 4px;
  padding: 10px 11px;
  border: 1px solid var(--border);
  border-radius: 4px;
  background: white;
}

.detail-label {
  font-size: 10px;
  text-transform: uppercase;
  color: var(--text-tertiary);
  font-weight: 700;
  letter-spacing: 0.5px;
}

.detail-value {
  font-size: 13px;
  color: var(--text-primary);
  word-break: break-word;
  font-weight: 500;
}

.embedded-table-wrap {
  overflow: auto;
}

.embedded-table {
  width: 100%;
  border-collapse: collapse;
}

.embedded-table th,
.embedded-table td {
  border-bottom: 1px solid #e5edf5;
  padding: 10px;
  font-size: 13px;
  text-align: left;
}

.embedded-table th {
  background: #f3f8ff;
  color: var(--text-primary);
  font-weight: 600;
}

@media print {
  .modern-header,
  .toolbar-section,
  .alert-error,
  .detail-page-header,
  .modal-overlay {
    display: none !important;
  }

  .app-container,
  .main-wrapper,
  .detail-page-wrap,
  .detail-page-card {
    background: #fff !important;
    box-shadow: none !important;
    margin: 0 !important;
    padding: 0 !important;
    border: none !important;
  }

  .detail-grid-section {
    break-inside: avoid;
    margin-bottom: 8px;
  }

  .embedded-table-wrap {
    overflow: visible !important;
  }
}

/* Responsive Design */
@media (max-width: 1200px) {
  .section-dropdown {
    width: min(320px, 100%);
  }

  .form-grid {
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
  }
  
  .main-wrapper {
    padding: 24px 28px;
  }
  
  .modern-header {
    padding: 24px 28px;
  }
}

@media (max-width: 768px) {
  .main-wrapper {
    padding: 16px 18px;
  }
  
  .modern-header {
    padding: 18px 18px;
  }
  
  .section-dropdown {
    width: 100%;
  }

  .toolbar-section {
    flex-direction: column;
    gap: 12px;
  }
  
  .search-bar {
    min-width: auto;
  }
  
  .toolbar-right {
    width: 100%;
    flex-direction: column;
  }
  
  .stats-box {
    width: 100%;
  }
  
  .action-buttons {
    width: 100%;
    flex-wrap: wrap;
  }

  .detail-page-header {
    flex-direction: column;
    align-items: flex-start;
  }

  .detail-page-actions {
    width: 100%;
  }

  .detail-page-card {
    padding: 16px;
  }

  .detail-page-title-row h2 {
    font-size: 20px;
  }
  
  .modal-dialog {
    width: 100%;
    max-height: none;
    height: 100vh;
  }
  
  .form-grid {
    grid-template-columns: 1fr;
  }
  
  .child-row,
  .salary-row {
    grid-template-columns: 1fr;
  }
  
  .main-wrapper {
    padding: 16px 16px;
    gap: 12px;
  }
  
  .modern-header {
    padding: 16px;
  }
  
  .modern-header h1 {
    font-size: 20px;
  }
}

@media (max-width: 480px) {
  .tabs-container {
    padding: 10px 14px;
  }

  .col-no,
  .col-staff-no,
  .col-division,
  .col-position {
    width: auto;
  }
  
  .stats-box {
    gap: 16px;
  }
  
  .stat-value {
    font-size: 16px;
  }
}
</style>
