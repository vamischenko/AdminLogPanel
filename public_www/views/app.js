const API_BASE = '/api';

let currentUser = null;
let currentTab = 'logs';
let currentAccountId = null;
let csrfToken = null;

// Loading Overlay
function showLoading() {
    document.getElementById('loading-overlay').classList.add('active');
}

function hideLoading() {
    document.getElementById('loading-overlay').classList.remove('active');
}

// Toast Notifications
function showToast(message, type = 'info', duration = 3000) {
    const container = document.getElementById('toast-container');
    const toast = document.createElement('div');
    toast.className = `toast ${type}`;
    toast.innerHTML = `
        <span>${message}</span>
        <button class="toast-close" onclick="this.parentElement.remove()">&times;</button>
    `;

    container.appendChild(toast);

    if (duration > 0) {
        setTimeout(() => {
            toast.style.animation = 'slideOut 0.3s ease-in';
            setTimeout(() => toast.remove(), 300);
        }, duration);
    }
}

// Debounce function
function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

async function api(endpoint, options = {}) {
    showLoading();

    try {
        const headers = {
            'Content-Type': 'application/json',
            ...options.headers
        };

        if (csrfToken && (options.method === 'POST' || options.method === 'PUT' || options.method === 'DELETE')) {
            headers['X-CSRF-Token'] = csrfToken;
        }

        const response = await fetch(API_BASE + endpoint, {
            ...options,
            headers
        });

        const data = await response.json();

        if (!response.ok) {
            throw new Error(data.error || 'API request failed');
        }

        if (data.csrf_token) {
            csrfToken = data.csrf_token;
        }

        return data;
    } finally {
        hideLoading();
    }
}

async function login(event) {
    event.preventDefault();

    const login = document.getElementById('login').value;
    const password = document.getElementById('password').value;

    try {
        const result = await api('/auth/login', {
            method: 'POST',
            body: JSON.stringify({ login, password })
        });

        currentUser = result.account;
        csrfToken = result.csrf_token;
        showToast('Login successful', 'success');
        showApp();
    } catch (error) {
        showToast(error.message, 'error');
        showError('login-error', error.message);
    }
}

async function logout() {
    try {
        await api('/auth/logout', { method: 'POST' });
    } catch (error) {
        console.error('Logout error:', error);
    }

    currentUser = null;
    document.getElementById('app').classList.add('hidden');
    document.getElementById('login-page').classList.remove('hidden');
}

function showApp() {
    document.getElementById('login-page').classList.add('hidden');
    document.getElementById('app').classList.remove('hidden');
    document.getElementById('current-user').textContent = currentUser.login;

    if (currentUser.is_admin) {
        document.getElementById('admin-panel').classList.remove('hidden');
        document.getElementById('user-panel').classList.add('hidden');
        loadAdminLogs();
    } else {
        document.getElementById('admin-panel').classList.add('hidden');
        document.getElementById('user-panel').classList.remove('hidden');
        loadUserLogs();
    }
}

function switchTab(tab) {
    currentTab = tab;

    document.querySelectorAll('.tab').forEach(el => el.classList.remove('active'));
    document.querySelectorAll('.tab-content').forEach(el => el.classList.remove('active'));

    event.target.classList.add('active');
    document.getElementById('tab-' + tab).classList.add('active');

    if (tab === 'logs') loadAdminLogs();
    if (tab === 'accounts') loadAccounts();
    if (tab === 'stats') loadStatistics();
}

async function loadAdminLogs(page = 1) {
    const search = document.getElementById('admin-search').value;
    const dateFrom = document.getElementById('admin-date-from').value;
    const dateTo = document.getElementById('admin-date-to').value;
    const orderBy = document.getElementById('admin-order-by').value;
    const orderDir = document.getElementById('admin-order-dir').value;

    try {
        const params = new URLSearchParams({
            page,
            search,
            date_from: dateFrom,
            date_to: dateTo,
            order_by: orderBy,
            order_dir: orderDir
        });
        const data = await api(`/admin/logs?${params}`);
        renderLogs('admin-logs-content', data, page, loadAdminLogs, true);
    } catch (error) {
        document.getElementById('admin-logs-content').innerHTML = `<div class="error">${error.message}</div>`;
        showToast(error.message, 'error');
    }
}

async function loadUserLogs(page = 1) {
    const search = document.getElementById('user-search').value;
    const dateFrom = document.getElementById('user-date-from').value;
    const dateTo = document.getElementById('user-date-to').value;
    const orderBy = document.getElementById('user-order-by').value;
    const orderDir = document.getElementById('user-order-dir').value;

    try {
        const params = new URLSearchParams({
            page,
            search,
            date_from: dateFrom,
            date_to: dateTo,
            order_by: orderBy,
            order_dir: orderDir
        });
        const data = await api(`/user/logs?${params}`);
        renderLogs('user-logs-content', data, page, loadUserLogs, false);
    } catch (error) {
        document.getElementById('user-logs-content').innerHTML = `<div class="error">${error.message}</div>`;
        showToast(error.message, 'error');
    }
}

// Debounced versions
const debouncedLoadAdminLogs = debounce(loadAdminLogs, 500);
const debouncedLoadUserLogs = debounce(loadUserLogs, 500);

function renderLogs(containerId, data, currentPage, loadFunction, isAdmin) {
    const container = document.getElementById(containerId);

    let html = '<table><thead><tr>';

    if (isAdmin) {
        html += '<th>ID</th><th>Account</th>';
    }

    html += '<th>Log ID</th><th>IP Address</th><th>Country</th><th>Country Valid</th><th>Info</th><th>Date</th>';

    if (isAdmin) {
        html += '<th>Actions</th>';
    }

    html += '</tr></thead><tbody>';

    data.data.forEach(log => {
        html += '<tr>';

        if (isAdmin) {
            html += `<td>${log.id}</td><td>${log.account_login} (#${log.account_id})</td>`;
        }

        html += `
            <td>${log.account_log_id}</td>
            <td>${log.ip_address}</td>
            <td>${log.country}</td>
            <td><span class="badge ${log.country_true ? 'success' : 'danger'}">${log.country_true ? 'Valid' : 'Invalid'}</span></td>
            <td>${log.info_text ? log.info_text.substring(0, 100) + '...' : ''}</td>
            <td>${new Date(log.created_at).toLocaleString()}</td>
        `;

        if (isAdmin) {
            html += `<td><button class="danger" onclick="deleteLog(${log.id})">Delete</button></td>`;
        }

        html += '</tr>';
    });

    html += '</tbody></table>';

    html += '<div class="pagination">';
    html += `<span>Page ${currentPage} of ${data.pagination.pages} (Total: ${data.pagination.total})</span>`;

    if (currentPage > 1) {
        html += `<button onclick="${loadFunction.name}(${currentPage - 1})">Previous</button>`;
    }

    if (currentPage < data.pagination.pages) {
        html += `<button onclick="${loadFunction.name}(${currentPage + 1})">Next</button>`;
    }

    html += '</div>';

    container.innerHTML = html;
}

async function deleteLog(id) {
    if (!confirm('Are you sure you want to delete this log?')) return;

    try {
        await api(`/admin/logs/${id}`, { method: 'DELETE' });
        loadAdminLogs();
    } catch (error) {
        alert('Error: ' + error.message);
    }
}

async function loadAccounts() {
    try {
        const accounts = await api('/admin/accounts');
        renderAccounts(accounts);
    } catch (error) {
        document.getElementById('accounts-content').innerHTML = `<div class="error">${error.message}</div>`;
    }
}

function renderAccounts(accounts) {
    let html = '<table><thead><tr>';
    html += '<th>ID</th><th>Login</th><th>Admin</th><th>Blocked</th><th>Created</th><th>Actions</th>';
    html += '</tr></thead><tbody>';

    accounts.forEach(account => {
        html += `
            <tr>
                <td>${account.id}</td>
                <td>${account.login}</td>
                <td><span class="badge ${account.is_admin ? 'success' : 'danger'}">${account.is_admin ? 'Yes' : 'No'}</span></td>
                <td><span class="badge ${account.is_blocked ? 'danger' : 'success'}">${account.is_blocked ? 'Yes' : 'No'}</span></td>
                <td>${new Date(account.created_at).toLocaleString()}</td>
                <td class="actions">
                    <button onclick="showEditAccountModal(${account.id})">Edit</button>
                    <button class="danger" onclick="deleteAccount(${account.id})">Delete</button>
                </td>
            </tr>
        `;
    });

    html += '</tbody></table>';
    document.getElementById('accounts-content').innerHTML = html;
}

function showCreateAccountModal() {
    currentAccountId = null;
    document.getElementById('modal-title').textContent = 'Create Account';
    document.getElementById('modal-login').value = '';
    document.getElementById('modal-password').value = '';
    document.getElementById('modal-is-admin').checked = false;
    document.getElementById('modal-is-blocked').checked = false;
    document.getElementById('account-modal').classList.add('active');
}

async function showEditAccountModal(id) {
    currentAccountId = id;

    try {
        const accounts = await api('/admin/accounts');
        const account = accounts.find(a => a.id === id);

        if (!account) throw new Error('Account not found');

        document.getElementById('modal-title').textContent = 'Edit Account';
        document.getElementById('modal-login').value = account.login;
        document.getElementById('modal-password').value = '';
        document.getElementById('modal-is-admin').checked = account.is_admin;
        document.getElementById('modal-is-blocked').checked = account.is_blocked;
        document.getElementById('account-modal').classList.add('active');
    } catch (error) {
        alert('Error: ' + error.message);
    }
}

function closeAccountModal() {
    document.getElementById('account-modal').classList.remove('active');
}

async function saveAccount() {
    const login = document.getElementById('modal-login').value;
    const password = document.getElementById('modal-password').value;
    const isAdmin = document.getElementById('modal-is-admin').checked;
    const isBlocked = document.getElementById('modal-is-blocked').checked;

    const data = { login, is_admin: isAdmin, is_blocked: isBlocked };

    if (password) {
        data.password = password;
    }

    try {
        if (currentAccountId) {
            await api(`/admin/accounts/${currentAccountId}`, {
                method: 'PUT',
                body: JSON.stringify(data)
            });
        } else {
            if (!password) {
                alert('Password is required for new accounts');
                return;
            }
            await api('/admin/accounts', {
                method: 'POST',
                body: JSON.stringify(data)
            });
        }

        closeAccountModal();
        loadAccounts();
    } catch (error) {
        alert('Error: ' + error.message);
    }
}

async function deleteAccount(id) {
    if (!confirm('Are you sure you want to delete this account? All associated logs will be deleted.')) return;

    try {
        await api(`/admin/accounts/${id}`, { method: 'DELETE' });
        loadAccounts();
    } catch (error) {
        alert('Error: ' + error.message);
    }
}

async function loadStatistics() {
    try {
        const stats = await api('/admin/statistics');
        renderStatistics(stats);
    } catch (error) {
        document.getElementById('stats-content').innerHTML = `<div class="error">${error.message}</div>`;
    }
}

function renderStatistics(stats) {
    let html = '<div class="stats-grid">';

    html += '<div class="stat-card"><h4>Logs by Country</h4>';
    stats.by_country.slice(0, 10).forEach(item => {
        html += `<div class="stat-item"><span>${item.country}</span><strong>${item.count}</strong></div>`;
    });
    html += '</div>';

    html += '<div class="stat-card"><h4>Logs by Account</h4>';
    stats.by_account.forEach(item => {
        html += `<div class="stat-item"><span>${item.login}</span><strong>${item.count}</strong></div>`;
    });
    html += '</div>';

    html += '<div class="stat-card"><h4>Logs by Date (Last 30 Days)</h4>';
    stats.by_date.slice(0, 10).forEach(item => {
        html += `<div class="stat-item"><span>${item.date}</span><strong>${item.count}</strong></div>`;
    });
    html += '</div>';

    html += '</div>';

    document.getElementById('stats-content').innerHTML = html;
}

function showError(elementId, message) {
    const el = document.getElementById(elementId);
    el.textContent = message;
    el.classList.remove('hidden');
    setTimeout(() => el.classList.add('hidden'), 5000);
}

// CSV Export
function exportLogsCSV(type) {
    let params;

    if (type === 'admin') {
        const search = document.getElementById('admin-search').value;
        const dateFrom = document.getElementById('admin-date-from').value;
        const dateTo = document.getElementById('admin-date-to').value;
        const orderBy = document.getElementById('admin-order-by').value;
        const orderDir = document.getElementById('admin-order-dir').value;

        params = new URLSearchParams({
            search,
            date_from: dateFrom,
            date_to: dateTo,
            order_by: orderBy,
            order_dir: orderDir
        });

        window.open(`/api/admin/logs/export?${params}`, '_blank');
    } else {
        const search = document.getElementById('user-search').value;
        const dateFrom = document.getElementById('user-date-from').value;
        const dateTo = document.getElementById('user-date-to').value;
        const orderBy = document.getElementById('user-order-by').value;
        const orderDir = document.getElementById('user-order-dir').value;

        params = new URLSearchParams({
            search,
            date_from: dateFrom,
            date_to: dateTo,
            order_by: orderBy,
            order_dir: orderDir
        });

        window.open(`/api/user/logs/export?${params}`, '_blank');
    }

    showToast('Exporting data...', 'info', 2000);
}

// Setup debounced search listeners
document.addEventListener('DOMContentLoaded', function() {
    const adminSearch = document.getElementById('admin-search');
    const userSearch = document.getElementById('user-search');

    if (adminSearch) {
        adminSearch.addEventListener('input', () => debouncedLoadAdminLogs());
    }

    if (userSearch) {
        userSearch.addEventListener('input', () => debouncedLoadUserLogs());
    }
});

document.getElementById('login-form').addEventListener('submit', login);

async function checkAuth() {
    try {
        currentUser = await api('/auth/me');

        // Get CSRF token
        const csrfData = await api('/auth/csrf');
        csrfToken = csrfData.csrf_token;

        showApp();
    } catch (error) {
        console.log('Not authenticated');
    }
}

checkAuth();
