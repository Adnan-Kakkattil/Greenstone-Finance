/**
 * Greenstone Identity Service - Admin Dashboard
 */

const API_BASE = '/api';
let authToken = null;
let currentUser = null;

// Data stores
let applications = [];
let tenants = [];
let companies = [];
let branches = [];
let users = [];

// =====================================================
// INITIALIZATION
// =====================================================

document.addEventListener('DOMContentLoaded', () => {
    // Check for existing session
    const savedToken = localStorage.getItem('auth_token');
    if (savedToken) {
        authToken = savedToken;
        validateSession();
    }

    // Login form handler
    document.getElementById('loginForm').addEventListener('submit', handleLogin);
});

async function validateSession() {
    try {
        const response = await apiRequest('/auth/me');
        if (response.success) {
            currentUser = response.data;
            showDashboard();
        } else {
            logout();
        }
    } catch (error) {
        logout();
    }
}

// =====================================================
// AUTHENTICATION
// =====================================================

async function handleLogin(e) {
    e.preventDefault();
    
    const email = document.getElementById('loginEmail').value;
    const password = document.getElementById('loginPassword').value;
    const errorEl = document.getElementById('loginError');
    
    errorEl.style.display = 'none';
    
    try {
        const response = await fetch(`${API_BASE}/auth/login`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ email, password })
        });
        
        const data = await response.json();
        
        if (data.success) {
            authToken = data.data.access_token;
            currentUser = data.data.user;
            localStorage.setItem('auth_token', authToken);
            showDashboard();
            showToast('Welcome back!', 'success');
        } else {
            errorEl.textContent = data.message || 'Invalid credentials';
            errorEl.style.display = 'block';
        }
    } catch (error) {
        errorEl.textContent = 'Connection error. Please try again.';
        errorEl.style.display = 'block';
    }
}

function logout() {
    authToken = null;
    currentUser = null;
    localStorage.removeItem('auth_token');
    
    document.getElementById('loginScreen').style.display = 'flex';
    document.getElementById('dashboard').classList.remove('active');
    document.getElementById('loginEmail').value = '';
    document.getElementById('loginPassword').value = '';
}

function showDashboard() {
    document.getElementById('loginScreen').style.display = 'none';
    document.getElementById('dashboard').classList.add('active');
    
    // Update user info
    if (currentUser) {
        const name = currentUser.name || currentUser.email.split('@')[0];
        document.getElementById('userName').textContent = name;
        document.getElementById('currentUserEmail').textContent = currentUser.email;
        document.getElementById('userAvatar').textContent = name.charAt(0).toUpperCase();
    }
    
    // Load initial data
    loadDashboardStats();
    loadApplications();
}

// =====================================================
// API HELPERS
// =====================================================

async function apiRequest(endpoint, options = {}) {
    const url = `${API_BASE}${endpoint}`;
    const headers = {
        'Content-Type': 'application/json',
        ...(authToken ? { 'Authorization': `Bearer ${authToken}` } : {})
    };
    
    const response = await fetch(url, {
        ...options,
        headers: { ...headers, ...options.headers }
    });
    
    if (response.status === 401) {
        logout();
        throw new Error('Session expired');
    }
    
    return response.json();
}

// =====================================================
// NAVIGATION
// =====================================================

function showPage(pageName) {
    // Update nav items
    document.querySelectorAll('.nav-item').forEach(item => {
        item.classList.remove('active');
        if (item.dataset.page === pageName) {
            item.classList.add('active');
        }
    });
    
    // Update page content
    document.querySelectorAll('.page-content').forEach(page => {
        page.classList.remove('active');
    });
    document.getElementById(`page-${pageName}`).classList.add('active');
    
    // Load data for the page
    switch (pageName) {
        case 'dashboard':
            loadDashboardStats();
            break;
        case 'applications':
            loadApplications();
            break;
        case 'tenants':
            loadTenants();
            break;
        case 'companies':
            loadCompanies();
            break;
        case 'branches':
            loadBranches();
            break;
        case 'users':
            loadUsers();
            break;
    }
}

// =====================================================
// DASHBOARD
// =====================================================

async function loadDashboardStats() {
    try {
        const [appsRes, usersRes] = await Promise.all([
            apiRequest('/applications'),
            apiRequest('/users')
        ]);
        
        document.getElementById('statApps').textContent = appsRes.data?.total || 0;
        document.getElementById('statUsers').textContent = usersRes.data?.total || 0;
        
        // Calculate tenants and companies from apps
        let tenantCount = 0;
        let companyCount = 0;
        
        if (appsRes.data?.data) {
            for (const app of appsRes.data.data) {
                try {
                    const tenantsRes = await apiRequest(`/applications/${app.id}/tenants`);
                    tenantCount += tenantsRes.data?.total || 0;
                    
                    if (tenantsRes.data?.data) {
                        for (const tenant of tenantsRes.data.data) {
                            const companiesRes = await apiRequest(`/tenants/${tenant.id}/companies`);
                            companyCount += companiesRes.data?.total || 0;
                        }
                    }
                } catch (e) {}
            }
        }
        
        document.getElementById('statTenants').textContent = tenantCount;
        document.getElementById('statCompanies').textContent = companyCount;
    } catch (error) {
        console.error('Failed to load stats:', error);
    }
}

// =====================================================
// APPLICATIONS
// =====================================================

async function loadApplications() {
    const tbody = document.getElementById('applicationsTableBody');
    tbody.innerHTML = '<tr><td colspan="5" class="loading"><div class="spinner"></div></td></tr>';
    
    try {
        const response = await apiRequest('/applications');
        applications = response.data?.data || [];
        
        if (applications.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="5">
                        <div class="empty-state">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18"/><path d="M9 21V9"/></svg>
                            <h3>No applications yet</h3>
                            <p>Create your first application to get started</p>
                            <button class="btn btn-primary" onclick="showCreateApplicationModal()">Create Application</button>
                        </div>
                    </td>
                </tr>
            `;
            return;
        }
        
        tbody.innerHTML = applications.map(app => `
            <tr>
                <td>
                    <strong>${escapeHtml(app.name)}</strong>
                    ${app.description ? `<br><small style="color: var(--text-muted);">${escapeHtml(app.description)}</small>` : ''}
                </td>
                <td><code class="code-text">${escapeHtml(app.client_id)}</code></td>
                <td><span class="badge ${app.is_active ? 'badge-success' : 'badge-danger'}">${app.is_active ? 'Active' : 'Inactive'}</span></td>
                <td>${formatDate(app.created_at)}</td>
                <td class="actions-cell">
                    <button class="action-btn" onclick="viewApplication('${app.id}')">View</button>
                    <button class="action-btn" onclick="editApplication('${app.id}')">Edit</button>
                    <button class="action-btn danger" onclick="deleteApplication('${app.id}')">Delete</button>
                </td>
            </tr>
        `).join('');
    } catch (error) {
        showToast('Failed to load applications', 'error');
        tbody.innerHTML = '<tr><td colspan="5" style="text-align: center; color: var(--accent-red);">Failed to load data</td></tr>';
    }
}

function showCreateApplicationModal() {
    showModal('Create Application', `
        <form id="createAppForm">
            <div class="form-group">
                <label>Application Name *</label>
                <input type="text" id="appName" placeholder="My Application" required>
            </div>
            <div class="form-group">
                <label>Description</label>
                <input type="text" id="appDescription" placeholder="Optional description">
            </div>
            <div class="form-group">
                <label>Redirect URIs (one per line)</label>
                <textarea id="appRedirectUris" rows="3" style="width: 100%; padding: 12px; background: var(--bg-tertiary); border: 1px solid var(--border-color); border-radius: var(--radius-md); color: var(--text-primary); font-family: inherit; resize: vertical;" placeholder="https://myapp.com/callback"></textarea>
            </div>
        </form>
    `, [
        { text: 'Cancel', class: 'btn btn-secondary', onclick: 'closeModal()' },
        { text: 'Create Application', class: 'btn btn-primary', onclick: 'createApplication()' }
    ]);
}

async function createApplication() {
    const name = document.getElementById('appName').value;
    const description = document.getElementById('appDescription').value;
    const redirectUris = document.getElementById('appRedirectUris').value
        .split('\n')
        .map(uri => uri.trim())
        .filter(uri => uri);
    
    if (!name) {
        showToast('Application name is required', 'error');
        return;
    }
    
    try {
        const response = await apiRequest('/applications', {
            method: 'POST',
            body: JSON.stringify({ name, description, redirect_uris: redirectUris })
        });
        
        if (response.success) {
            closeModal();
            showCredentialsModal(response.data);
            loadApplications();
            showToast('Application created successfully', 'success');
        } else {
            showToast(response.message || 'Failed to create application', 'error');
        }
    } catch (error) {
        showToast('Failed to create application', 'error');
    }
}

function showCredentialsModal(credentials) {
    showModal('Application Credentials', `
        <div style="margin-bottom: 16px; padding: 12px; background: rgba(234, 179, 8, 0.1); border: 1px solid rgba(234, 179, 8, 0.3); border-radius: var(--radius-md); color: #fcd34d;">
            <strong>⚠️ Important:</strong> Save these credentials now. The client secret will not be shown again!
        </div>
        <div class="credential-display">
            <div class="credential-item">
                <div class="credential-label">Client ID</div>
                <div class="credential-value">
                    <code>${escapeHtml(credentials.client_id)}</code>
                    <button class="copy-btn" onclick="copyToClipboard('${credentials.client_id}')">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
                    </button>
                </div>
            </div>
            <div class="credential-item">
                <div class="credential-label">Client Secret</div>
                <div class="credential-value">
                    <code>${escapeHtml(credentials.client_secret)}</code>
                    <button class="copy-btn" onclick="copyToClipboard('${credentials.client_secret}')">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
                    </button>
                </div>
            </div>
        </div>
    `, [
        { text: 'Done', class: 'btn btn-primary', onclick: 'closeModal()' }
    ]);
}

async function viewApplication(id) {
    try {
        const response = await apiRequest(`/applications/${id}`);
        const app = response.data;
        
        showModal(app.name, `
            <div class="credential-display">
                <div class="credential-item">
                    <div class="credential-label">Application ID</div>
                    <div class="credential-value">
                        <code>${escapeHtml(app.id)}</code>
                    </div>
                </div>
                <div class="credential-item">
                    <div class="credential-label">Client ID</div>
                    <div class="credential-value">
                        <code>${escapeHtml(app.client_id)}</code>
                        <button class="copy-btn" onclick="copyToClipboard('${app.client_id}')">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
                        </button>
                    </div>
                </div>
                <div class="credential-item">
                    <div class="credential-label">Status</div>
                    <div><span class="badge ${app.is_active ? 'badge-success' : 'badge-danger'}">${app.is_active ? 'Active' : 'Inactive'}</span></div>
                </div>
                <div class="credential-item">
                    <div class="credential-label">Token Lifetime</div>
                    <div>${app.token_lifetime} seconds</div>
                </div>
                <div class="credential-item">
                    <div class="credential-label">Redirect URIs</div>
                    <div>${(app.redirect_uris || []).map(uri => `<code style="display: block; margin-top: 4px;">${escapeHtml(uri)}</code>`).join('') || '<em>None configured</em>'}</div>
                </div>
            </div>
        `, [
            { text: 'Regenerate Secret', class: 'btn btn-secondary', onclick: `regenerateSecret('${app.id}')` },
            { text: 'Close', class: 'btn btn-primary', onclick: 'closeModal()' }
        ]);
    } catch (error) {
        showToast('Failed to load application details', 'error');
    }
}

async function regenerateSecret(id) {
    if (!confirm('Are you sure? This will invalidate the current client secret.')) return;
    
    try {
        const response = await apiRequest(`/applications/${id}/regenerate-secret`, { method: 'POST' });
        
        if (response.success) {
            closeModal();
            showCredentialsModal({ client_id: 'See application details', client_secret: response.data.client_secret });
            showToast('Client secret regenerated', 'success');
        } else {
            showToast(response.message || 'Failed to regenerate secret', 'error');
        }
    } catch (error) {
        showToast('Failed to regenerate secret', 'error');
    }
}

async function deleteApplication(id) {
    if (!confirm('Are you sure you want to delete this application? This action cannot be undone.')) return;
    
    try {
        const response = await apiRequest(`/applications/${id}`, { method: 'DELETE' });
        
        if (response.success) {
            loadApplications();
            showToast('Application deleted', 'success');
        } else {
            showToast(response.message || 'Failed to delete application', 'error');
        }
    } catch (error) {
        showToast('Failed to delete application', 'error');
    }
}

// =====================================================
// TENANTS
// =====================================================

async function loadTenants() {
    const tbody = document.getElementById('tenantsTableBody');
    tbody.innerHTML = '<tr><td colspan="5" class="loading"><div class="spinner"></div></td></tr>';
    
    try {
        // Load applications first
        if (applications.length === 0) {
            const appsRes = await apiRequest('/applications');
            applications = appsRes.data?.data || [];
        }
        
        // Load tenants from all applications
        tenants = [];
        for (const app of applications) {
            const response = await apiRequest(`/applications/${app.id}/tenants`);
            const appTenants = (response.data?.data || []).map(t => ({ ...t, application_name: app.name }));
            tenants = [...tenants, ...appTenants];
        }
        
        if (tenants.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="5">
                        <div class="empty-state">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M3 21h18"/><path d="M5 21V7l8-4 8 4v14"/></svg>
                            <h3>No tenants yet</h3>
                            <p>${applications.length === 0 ? 'Create an application first, then add tenants' : 'Create your first tenant'}</p>
                            ${applications.length > 0 ? '<button class="btn btn-primary" onclick="showCreateTenantModal()">Create Tenant</button>' : ''}
                        </div>
                    </td>
                </tr>
            `;
            return;
        }
        
        tbody.innerHTML = tenants.map(tenant => `
            <tr>
                <td><strong>${escapeHtml(tenant.name)}</strong></td>
                <td><code class="code-text">${escapeHtml(tenant.slug)}</code></td>
                <td>${escapeHtml(tenant.application_name)}</td>
                <td><span class="badge ${tenant.is_active ? 'badge-success' : 'badge-danger'}">${tenant.is_active ? 'Active' : 'Inactive'}</span></td>
                <td class="actions-cell">
                    <button class="action-btn" onclick="viewTenant('${tenant.id}')">View</button>
                    <button class="action-btn danger" onclick="deleteTenant('${tenant.id}')">Delete</button>
                </td>
            </tr>
        `).join('');
    } catch (error) {
        showToast('Failed to load tenants', 'error');
        tbody.innerHTML = '<tr><td colspan="5" style="text-align: center; color: var(--accent-red);">Failed to load data</td></tr>';
    }
}

function showCreateTenantModal() {
    if (applications.length === 0) {
        showToast('Please create an application first', 'error');
        return;
    }
    
    const appOptions = applications.map(app => 
        `<option value="${app.id}">${escapeHtml(app.name)}</option>`
    ).join('');
    
    showModal('Create Tenant', `
        <form id="createTenantForm">
            <div class="form-group">
                <label>Application *</label>
                <select id="tenantAppId" style="width: 100%; padding: 12px; background: var(--bg-tertiary); border: 1px solid var(--border-color); border-radius: var(--radius-md); color: var(--text-primary);">
                    ${appOptions}
                </select>
            </div>
            <div class="form-group">
                <label>Tenant Name *</label>
                <input type="text" id="tenantName" placeholder="Acme Corporation" required>
            </div>
            <div class="form-group">
                <label>Slug (URL-friendly identifier)</label>
                <input type="text" id="tenantSlug" placeholder="acme-corp">
            </div>
            <div class="form-group">
                <label>Domain (optional)</label>
                <input type="text" id="tenantDomain" placeholder="acme.example.com">
            </div>
        </form>
    `, [
        { text: 'Cancel', class: 'btn btn-secondary', onclick: 'closeModal()' },
        { text: 'Create Tenant', class: 'btn btn-primary', onclick: 'createTenant()' }
    ]);
}

async function createTenant() {
    const application_id = document.getElementById('tenantAppId').value;
    const name = document.getElementById('tenantName').value;
    const slug = document.getElementById('tenantSlug').value;
    const domain = document.getElementById('tenantDomain').value;
    
    if (!name) {
        showToast('Tenant name is required', 'error');
        return;
    }
    
    try {
        const response = await apiRequest(`/applications/${application_id}/tenants`, {
            method: 'POST',
            body: JSON.stringify({ name, slug, domain })
        });
        
        if (response.success) {
            closeModal();
            loadTenants();
            showToast('Tenant created successfully', 'success');
        } else {
            showToast(response.message || 'Failed to create tenant', 'error');
        }
    } catch (error) {
        showToast('Failed to create tenant', 'error');
    }
}

async function deleteTenant(id) {
    if (!confirm('Are you sure you want to delete this tenant?')) return;
    
    try {
        const response = await apiRequest(`/tenants/${id}`, { method: 'DELETE' });
        
        if (response.success) {
            loadTenants();
            showToast('Tenant deleted', 'success');
        } else {
            showToast(response.message || 'Failed to delete tenant', 'error');
        }
    } catch (error) {
        showToast('Failed to delete tenant', 'error');
    }
}

// =====================================================
// COMPANIES
// =====================================================

async function loadCompanies() {
    const tbody = document.getElementById('companiesTableBody');
    tbody.innerHTML = '<tr><td colspan="5" class="loading"><div class="spinner"></div></td></tr>';
    
    try {
        // Ensure tenants are loaded
        if (tenants.length === 0) {
            await loadTenants();
        }
        
        companies = [];
        for (const tenant of tenants) {
            const response = await apiRequest(`/tenants/${tenant.id}/companies`);
            const tenantCompanies = (response.data?.data || []).map(c => ({ ...c, tenant_name: tenant.name }));
            companies = [...companies, ...tenantCompanies];
        }
        
        if (companies.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="5">
                        <div class="empty-state">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M3 21h18"/><path d="M5 21V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v16"/></svg>
                            <h3>No companies yet</h3>
                            <p>${tenants.length === 0 ? 'Create a tenant first' : 'Add companies to your tenants'}</p>
                        </div>
                    </td>
                </tr>
            `;
            return;
        }
        
        tbody.innerHTML = companies.map(company => `
            <tr>
                <td><strong>${escapeHtml(company.name)}</strong></td>
                <td><code class="code-text">${escapeHtml(company.code)}</code></td>
                <td>${escapeHtml(company.tenant_name)}</td>
                <td><span class="badge ${company.is_active ? 'badge-success' : 'badge-danger'}">${company.is_active ? 'Active' : 'Inactive'}</span></td>
                <td class="actions-cell">
                    <button class="action-btn" onclick="viewCompany('${company.id}')">View</button>
                    <button class="action-btn danger" onclick="deleteCompany('${company.id}')">Delete</button>
                </td>
            </tr>
        `).join('');
    } catch (error) {
        showToast('Failed to load companies', 'error');
    }
}

function showCreateCompanyModal() {
    if (tenants.length === 0) {
        showToast('Please create a tenant first', 'error');
        return;
    }
    
    const tenantOptions = tenants.map(t => 
        `<option value="${t.id}">${escapeHtml(t.name)}</option>`
    ).join('');
    
    showModal('Create Company', `
        <form id="createCompanyForm">
            <div class="form-group">
                <label>Tenant *</label>
                <select id="companyTenantId" style="width: 100%; padding: 12px; background: var(--bg-tertiary); border: 1px solid var(--border-color); border-radius: var(--radius-md); color: var(--text-primary);">
                    ${tenantOptions}
                </select>
            </div>
            <div class="form-group">
                <label>Company Name *</label>
                <input type="text" id="companyName" placeholder="Acme Inc." required>
            </div>
            <div class="form-group">
                <label>Company Code *</label>
                <input type="text" id="companyCode" placeholder="ACME" required>
            </div>
            <div class="form-group">
                <label>Email</label>
                <input type="email" id="companyEmail" placeholder="contact@acme.com">
            </div>
            <div class="form-group">
                <label>Phone</label>
                <input type="text" id="companyPhone" placeholder="+1 234 567 890">
            </div>
        </form>
    `, [
        { text: 'Cancel', class: 'btn btn-secondary', onclick: 'closeModal()' },
        { text: 'Create Company', class: 'btn btn-primary', onclick: 'createCompany()' }
    ]);
}

async function createCompany() {
    const tenant_id = document.getElementById('companyTenantId').value;
    const name = document.getElementById('companyName').value;
    const code = document.getElementById('companyCode').value;
    const email = document.getElementById('companyEmail').value;
    const phone = document.getElementById('companyPhone').value;
    
    if (!name || !code) {
        showToast('Company name and code are required', 'error');
        return;
    }
    
    try {
        const response = await apiRequest(`/tenants/${tenant_id}/companies`, {
            method: 'POST',
            body: JSON.stringify({ name, code, email, phone })
        });
        
        if (response.success) {
            closeModal();
            loadCompanies();
            showToast('Company created successfully', 'success');
        } else {
            showToast(response.message || 'Failed to create company', 'error');
        }
    } catch (error) {
        showToast('Failed to create company', 'error');
    }
}

async function deleteCompany(id) {
    if (!confirm('Are you sure you want to delete this company?')) return;
    
    try {
        const response = await apiRequest(`/companies/${id}`, { method: 'DELETE' });
        
        if (response.success) {
            loadCompanies();
            showToast('Company deleted', 'success');
        } else {
            showToast(response.message || 'Failed to delete company', 'error');
        }
    } catch (error) {
        showToast('Failed to delete company', 'error');
    }
}

// =====================================================
// BRANCHES
// =====================================================

async function loadBranches() {
    const tbody = document.getElementById('branchesTableBody');
    tbody.innerHTML = '<tr><td colspan="5" class="loading"><div class="spinner"></div></td></tr>';
    
    try {
        if (companies.length === 0) {
            await loadCompanies();
        }
        
        branches = [];
        for (const company of companies) {
            const response = await apiRequest(`/companies/${company.id}/branches`);
            const companyBranches = (response.data?.data || []).map(b => ({ ...b, company_name: company.name }));
            branches = [...branches, ...companyBranches];
        }
        
        if (branches.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="5">
                        <div class="empty-state">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="12" cy="12" r="10"/><path d="M12 2v20"/><path d="M2 12h20"/></svg>
                            <h3>No branches yet</h3>
                            <p>${companies.length === 0 ? 'Create a company first' : 'Add branches to your companies'}</p>
                        </div>
                    </td>
                </tr>
            `;
            return;
        }
        
        tbody.innerHTML = branches.map(branch => `
            <tr>
                <td><strong>${escapeHtml(branch.name)}</strong></td>
                <td><code class="code-text">${escapeHtml(branch.code)}</code></td>
                <td>${escapeHtml(branch.company_name)}</td>
                <td><span class="badge ${branch.is_headquarters ? 'badge-info' : 'badge-secondary'}">${branch.is_headquarters ? 'HQ' : 'Branch'}</span></td>
                <td class="actions-cell">
                    <button class="action-btn" onclick="viewBranch('${branch.id}')">View</button>
                    <button class="action-btn danger" onclick="deleteBranch('${branch.id}')">Delete</button>
                </td>
            </tr>
        `).join('');
    } catch (error) {
        showToast('Failed to load branches', 'error');
    }
}

function showCreateBranchModal() {
    if (companies.length === 0) {
        showToast('Please create a company first', 'error');
        return;
    }
    
    const companyOptions = companies.map(c => 
        `<option value="${c.id}">${escapeHtml(c.name)}</option>`
    ).join('');
    
    showModal('Create Branch', `
        <form id="createBranchForm">
            <div class="form-group">
                <label>Company *</label>
                <select id="branchCompanyId" style="width: 100%; padding: 12px; background: var(--bg-tertiary); border: 1px solid var(--border-color); border-radius: var(--radius-md); color: var(--text-primary);">
                    ${companyOptions}
                </select>
            </div>
            <div class="form-group">
                <label>Branch Name *</label>
                <input type="text" id="branchName" placeholder="Main Office" required>
            </div>
            <div class="form-group">
                <label>Branch Code *</label>
                <input type="text" id="branchCode" placeholder="MAIN" required>
            </div>
            <div class="form-group">
                <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
                    <input type="checkbox" id="branchIsHQ" style="width: auto;">
                    <span>This is the headquarters</span>
                </label>
            </div>
            <div class="form-group">
                <label>Address</label>
                <textarea id="branchAddress" rows="2" style="width: 100%; padding: 12px; background: var(--bg-tertiary); border: 1px solid var(--border-color); border-radius: var(--radius-md); color: var(--text-primary); font-family: inherit; resize: vertical;" placeholder="123 Main Street, City"></textarea>
            </div>
        </form>
    `, [
        { text: 'Cancel', class: 'btn btn-secondary', onclick: 'closeModal()' },
        { text: 'Create Branch', class: 'btn btn-primary', onclick: 'createBranch()' }
    ]);
}

async function createBranch() {
    const company_id = document.getElementById('branchCompanyId').value;
    const name = document.getElementById('branchName').value;
    const code = document.getElementById('branchCode').value;
    const is_headquarters = document.getElementById('branchIsHQ').checked ? 1 : 0;
    const address = document.getElementById('branchAddress').value;
    
    if (!name || !code) {
        showToast('Branch name and code are required', 'error');
        return;
    }
    
    try {
        const response = await apiRequest(`/companies/${company_id}/branches`, {
            method: 'POST',
            body: JSON.stringify({ name, code, is_headquarters, address })
        });
        
        if (response.success) {
            closeModal();
            loadBranches();
            showToast('Branch created successfully', 'success');
        } else {
            showToast(response.message || 'Failed to create branch', 'error');
        }
    } catch (error) {
        showToast('Failed to create branch', 'error');
    }
}

async function deleteBranch(id) {
    if (!confirm('Are you sure you want to delete this branch?')) return;
    
    try {
        const response = await apiRequest(`/branches/${id}`, { method: 'DELETE' });
        
        if (response.success) {
            loadBranches();
            showToast('Branch deleted', 'success');
        } else {
            showToast(response.message || 'Failed to delete branch', 'error');
        }
    } catch (error) {
        showToast('Failed to delete branch', 'error');
    }
}

// =====================================================
// USERS
// =====================================================

async function loadUsers() {
    const tbody = document.getElementById('usersTableBody');
    tbody.innerHTML = '<tr><td colspan="6" class="loading"><div class="spinner"></div></td></tr>';
    
    try {
        const response = await apiRequest('/users');
        users = response.data?.data || [];
        
        if (users.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="6">
                        <div class="empty-state">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
                            <h3>No users yet</h3>
                            <p>Create user accounts for your organization</p>
                            <button class="btn btn-primary" onclick="showCreateUserModal()">Create User</button>
                        </div>
                    </td>
                </tr>
            `;
            return;
        }
        
        tbody.innerHTML = users.map(user => `
            <tr>
                <td>
                    <div style="display: flex; align-items: center; gap: 12px;">
                        <div style="width: 36px; height: 36px; background: var(--gradient-primary); border-radius: 10px; display: flex; align-items: center; justify-content: center; font-weight: 600; font-size: 14px;">
                            ${(user.first_name || user.email).charAt(0).toUpperCase()}
                        </div>
                        <div>
                            <strong>${escapeHtml(user.first_name || '')} ${escapeHtml(user.last_name || '')}</strong>
                            ${user.username ? `<br><small style="color: var(--text-muted);">@${escapeHtml(user.username)}</small>` : ''}
                        </div>
                    </div>
                </td>
                <td>${escapeHtml(user.email)}</td>
                <td><span class="badge ${user.is_superuser ? 'badge-warning' : 'badge-info'}">${user.is_superuser ? 'Superuser' : 'User'}</span></td>
                <td><span class="badge ${user.is_active ? 'badge-success' : 'badge-danger'}">${user.is_active ? 'Active' : 'Inactive'}</span></td>
                <td>${user.last_login_at ? formatDate(user.last_login_at) : '<em style="color: var(--text-muted);">Never</em>'}</td>
                <td class="actions-cell">
                    <button class="action-btn" onclick="viewUser('${user.id}')">View</button>
                    <button class="action-btn danger" onclick="deleteUser('${user.id}')">Delete</button>
                </td>
            </tr>
        `).join('');
    } catch (error) {
        showToast('Failed to load users', 'error');
        tbody.innerHTML = '<tr><td colspan="6" style="text-align: center; color: var(--accent-red);">Failed to load data</td></tr>';
    }
}

async function showCreateUserModal() {
    // Load tenants if not already loaded
    if (tenants.length === 0 && applications.length === 0) {
        try {
            const appsRes = await apiRequest('/applications');
            applications = appsRes.data?.data || [];
        } catch (e) {}
    }
    
    if (tenants.length === 0 && applications.length > 0) {
        try {
            for (const app of applications) {
                const response = await apiRequest(`/applications/${app.id}/tenants`);
                const appTenants = (response.data?.data || []).map(t => ({ ...t, application_name: app.name }));
                tenants = [...tenants, ...appTenants];
            }
        } catch (e) {}
    }
    
    const tenantOptions = tenants.length > 0 
        ? tenants.map(t => `<option value="${t.id}">${escapeHtml(t.name)}${t.application_name ? ' (' + escapeHtml(t.application_name) + ')' : ''}</option>`).join('')
        : '<option value="">No tenants available</option>';
    
    showModal('Create User', `
        <form id="createUserForm">
            <div class="form-group">
                <label>Email Address *</label>
                <input type="email" id="userEmail" placeholder="user@example.com" required>
            </div>
            <div class="form-group">
                <label>Password *</label>
                <input type="password" id="userPassword" placeholder="Min 8 chars, uppercase, lowercase, number" required>
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                <div class="form-group">
                    <label>First Name</label>
                    <input type="text" id="userFirstName" placeholder="John">
                </div>
                <div class="form-group">
                    <label>Last Name</label>
                    <input type="text" id="userLastName" placeholder="Doe">
                </div>
            </div>
            <div class="form-group">
                <label>Username</label>
                <input type="text" id="userUsername" placeholder="johndoe">
            </div>
            <div class="form-group">
                <label>Tenant (optional)</label>
                <select id="userTenantId" style="width: 100%; padding: 12px; background: var(--bg-tertiary); border: 1px solid var(--border-color); border-radius: var(--radius-md); color: var(--text-primary);">
                    <option value="">-- No tenant --</option>
                    ${tenantOptions}
                </select>
            </div>
            <div class="form-group">
                <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
                    <input type="checkbox" id="userIsSuperuser" style="width: auto;">
                    <span>Grant superuser privileges</span>
                </label>
            </div>
        </form>
    `, [
        { text: 'Cancel', class: 'btn btn-secondary', onclick: 'closeModal()' },
        { text: 'Create User', class: 'btn btn-primary', onclick: 'createUser()' }
    ]);
}

async function createUser() {
    const email = document.getElementById('userEmail').value;
    const password = document.getElementById('userPassword').value;
    const first_name = document.getElementById('userFirstName').value;
    const last_name = document.getElementById('userLastName').value;
    const username = document.getElementById('userUsername').value;
    const tenant_id = document.getElementById('userTenantId').value || null;
    const is_superuser = document.getElementById('userIsSuperuser').checked ? 1 : 0;
    
    if (!email || !password) {
        showToast('Email and password are required', 'error');
        return;
    }
    
    try {
        const endpoint = is_superuser ? '/users/superuser' : '/users';
        const response = await apiRequest(endpoint, {
            method: 'POST',
            body: JSON.stringify({ email, password, first_name, last_name, username, tenant_id, is_superuser })
        });
        
        if (response.success) {
            closeModal();
            loadUsers();
            showToast('User created successfully', 'success');
        } else {
            // Show specific validation errors if available
            if (response.errors) {
                const errorMessages = Object.values(response.errors).join('. ');
                showToast(errorMessages || response.message || 'Failed to create user', 'error');
            } else {
                showToast(response.message || 'Failed to create user', 'error');
            }
        }
    } catch (error) {
        showToast('Failed to create user: ' + (error.message || 'Unknown error'), 'error');
    }
}

async function deleteUser(id) {
    if (!confirm('Are you sure you want to delete this user?')) return;
    
    try {
        const response = await apiRequest(`/users/${id}`, { method: 'DELETE' });
        
        if (response.success) {
            loadUsers();
            showToast('User deleted', 'success');
        } else {
            showToast(response.message || 'Failed to delete user', 'error');
        }
    } catch (error) {
        showToast('Failed to delete user', 'error');
    }
}

// =====================================================
// MODAL HELPERS
// =====================================================

function showModal(title, body, buttons = []) {
    document.getElementById('modalTitle').textContent = title;
    document.getElementById('modalBody').innerHTML = body;
    
    const footer = document.getElementById('modalFooter');
    footer.innerHTML = buttons.map(btn => 
        `<button class="${btn.class}" onclick="${btn.onclick}">${btn.text}</button>`
    ).join('');
    
    document.getElementById('modalOverlay').classList.add('active');
}

function closeModal(event) {
    if (event && event.target !== event.currentTarget) return;
    document.getElementById('modalOverlay').classList.remove('active');
}

// =====================================================
// UTILITIES
// =====================================================

function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function formatDate(dateStr) {
    if (!dateStr) return '';
    const date = new Date(dateStr);
    return date.toLocaleDateString('en-US', { 
        year: 'numeric', 
        month: 'short', 
        day: 'numeric' 
    });
}

function copyToClipboard(text) {
    navigator.clipboard.writeText(text).then(() => {
        showToast('Copied to clipboard', 'success');
    }).catch(() => {
        showToast('Failed to copy', 'error');
    });
}

function showToast(message, type = 'success') {
    const container = document.getElementById('toastContainer');
    const toast = document.createElement('div');
    toast.className = `toast ${type}`;
    toast.innerHTML = `
        <span class="toast-message">${escapeHtml(message)}</span>
    `;
    container.appendChild(toast);
    
    setTimeout(() => {
        toast.style.animation = 'slideIn 0.3s ease reverse forwards';
        setTimeout(() => toast.remove(), 300);
    }, 3000);
}

// Close modal on escape key
document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
        closeModal();
    }
});

