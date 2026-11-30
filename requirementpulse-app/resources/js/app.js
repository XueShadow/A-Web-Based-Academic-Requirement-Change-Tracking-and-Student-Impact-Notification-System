import { api, clearToken, getToken, setToken } from './requirementpulse/api.js';
import {
    renderAuditLogs,
    renderComparison,
    renderDashboard,
    renderError,
    renderLogin,
    renderLoading,
    renderMonitoring,
    renderNotificationDetail,
    renderNotifications,
    renderProfile,
    renderRequirementDetail,
    renderRequirementForm,
    renderRequirements,
    renderSections,
    renderShell,
    renderVersionSnapshotDetails,
    renderUsers,
} from './requirementpulse/views.js';
import { esc, icon, setLoading } from './requirementpulse/ui.js';

const root = document.querySelector('#app');
const state = {
    user: null,
    requirements: [],
    pendingToasts: [],
    savingNewUser: false,
    savingNewSection: false,
};
let renderId = 0;

function parseRoute() {
    const raw = location.hash.startsWith('#') ? location.hash.slice(1) : '';
    const [path = '/dashboard', query = ''] = raw.split('?');
    return {
        path: path || '/dashboard',
        parts: (path || '/dashboard').split('/').filter(Boolean),
        query: new URLSearchParams(query),
    };
}

function navigate(path) {
    const normalized = path.startsWith('#') ? path.slice(1) : path;
    const next = `#${normalized.startsWith('/') ? normalized : `/${normalized}`}`;
    if (location.hash === next) {
        renderRoute();
    } else {
        location.hash = next;
    }
}

function makeQuery(values) {
    const params = new URLSearchParams();
    Object.entries(values).forEach(([key, value]) => {
        if (value !== '' && value !== null && value !== undefined) params.set(key, value);
    });
    const query = params.toString();
    return query ? `?${query}` : '';
}

function showToast(message, type = 'success') {
    state.pendingToasts.push({ message, type });
    const region = root.querySelector('.toast-region');
    if (region) flushToasts();
}

function confirmInModal(title, message, confirmLabel, confirmButtonStyle = 'danger') {
    const modalElement = root.querySelector('#confirm-action-modal');
    const Modal = window.bootstrap?.Modal;
    const titleElement = modalElement?.querySelector('#confirm-action-title');
    const messageElement = modalElement?.querySelector('#confirm-action-message');
    const confirmButton = modalElement?.querySelector('[data-confirm-action]');
    if (!modalElement || !Modal || !titleElement || !messageElement || !confirmButton) {
        throw new Error('The confirmation dialog could not be opened.');
    }

    titleElement.textContent = title;
    messageElement.textContent = message;
    confirmButton.textContent = confirmLabel;
    confirmButton.classList.toggle('btn-danger', confirmButtonStyle === 'danger');
    confirmButton.classList.toggle('btn-primary', confirmButtonStyle === 'primary');
    const instance = Modal.getOrCreateInstance(modalElement);

    return new Promise((resolve) => {
        let confirmed = false;
        const onConfirm = () => {
            confirmed = true;
            confirmButton.disabled = true;
            instance.hide();
        };
        const onHidden = () => {
            confirmButton.removeEventListener('click', onConfirm);
            confirmButton.disabled = false;
            resolve(confirmed);
        };
        confirmButton.addEventListener('click', onConfirm, { once: true });
        modalElement.addEventListener('hidden.bs.modal', onHidden, { once: true });
        instance.show();
    });
}

async function hideModalAndWait(modalElement, errorMessage) {
    const Modal = window.bootstrap?.Modal;
    if (!modalElement || !Modal) throw new Error(errorMessage);
    if (!modalElement.classList.contains('show')) return;

    await new Promise((resolve) => {
        modalElement.addEventListener('hidden.bs.modal', resolve, { once: true });
        Modal.getOrCreateInstance(modalElement).hide();
    });
}

function auditFieldLabel(key) {
    return String(key)
        .replace(/([a-z0-9])([A-Z])/g, '$1 $2')
        .replace(/[_-]+/g, ' ')
        .replace(/\s+/g, ' ')
        .trim()
        .replace(/\b\w/g, (letter) => letter.toUpperCase());
}

function auditDetailsMarkup(details) {
    const entries = Array.isArray(details)
        ? details.map((value, index) => [String(index + 1), value])
        : details && typeof details === 'object'
            ? Object.entries(details)
            : [['Details', details]];
    if (!entries.length) return '<p class="audit-detail-empty">No additional details were recorded for this event.</p>';

    return `<dl class="audit-detail-list">${entries.map(([key, value]) => {
        const isStructured = value !== null && typeof value === 'object';
        const formatted = value === null || value === undefined || value === ''
            ? '—'
            : typeof value === 'boolean'
                ? value ? 'Yes' : 'No'
                : isStructured
                    ? JSON.stringify(value, null, 2)
                    : String(value);
        return `<div class="audit-detail-item"><dt>${esc(auditFieldLabel(key))}</dt><dd>${isStructured ? `<pre>${esc(formatted)}</pre>` : esc(formatted)}</dd></div>`;
    }).join('')}</dl>`;
}

function showAuditDetails(button) {
    const modalElement = root.querySelector('#audit-detail-modal');
    const Modal = window.bootstrap?.Modal;
    const content = modalElement?.querySelector('#audit-detail-content');
    const fields = {
        action: modalElement?.querySelector('#audit-detail-action'),
        createdAt: modalElement?.querySelector('#audit-detail-created-at'),
        actor: modalElement?.querySelector('#audit-detail-actor'),
        role: modalElement?.querySelector('#audit-detail-role'),
        entity: modalElement?.querySelector('#audit-detail-entity'),
        entityId: modalElement?.querySelector('#audit-detail-entity-id'),
    };
    if (!modalElement || !Modal || !content || Object.values(fields).some((field) => !field)) {
        throw new Error('Audit details could not be opened.');
    }

    let details;
    try {
        details = JSON.parse(button.dataset.details || '{}');
    } catch (error) {
        throw new Error(`Audit details are invalid: ${error.message}`);
    }
    fields.action.textContent = button.dataset.logAction || '—';
    fields.createdAt.textContent = button.dataset.logCreatedAt || '—';
    fields.actor.textContent = button.dataset.logActor || 'System';
    fields.role.textContent = button.dataset.logRole || '';
    fields.entity.textContent = button.dataset.logEntity || '—';
    fields.entityId.textContent = button.dataset.logEntityId ? `ID ${button.dataset.logEntityId}` : '';
    content.innerHTML = auditDetailsMarkup(details);
    Modal.getOrCreateInstance(modalElement).show();
}

function flushToasts() {
    const region = root.querySelector('.toast-region');
    if (!region) return;
    while (state.pendingToasts.length) {
        const { message, type } = state.pendingToasts.shift();
        const item = document.createElement('div');
        item.className = `toast ${type}`;
        item.setAttribute('role', type === 'error' ? 'alert' : 'status');
        item.innerHTML = `${icon(type === 'error' ? 'warning' : 'check', 16)}<span>${esc(message)}</span>`;
        region.append(item);
        window.setTimeout(() => item.remove(), 4800);
    }
}

function routeAccess(user, parts) {
    const [section] = parts;
    if (section === 'notifications') return ['student', 'class_representative'].includes(user.role);
    if (section === 'monitoring') return ['instructor', 'class_representative', 'coordinator', 'administrator'].includes(user.role);
    if (['users', 'sections', 'audit'].includes(section)) return user.role === 'administrator';
    if (section === 'requirements' && parts[1] === 'new') return user.role === 'instructor';
    if (section === 'requirements' && parts[2] === 'edit') return user.role === 'instructor';
    return true;
}

async function getRequirements() {
    const data = await api('/requirements');
    return Array.isArray(data) ? data : [];
}

async function loadPage(route, user) {
    const { parts, query } = route;
    const [section, first, second] = parts;

    if (section === 'dashboard') {
        const [summary, requirements] = await Promise.all([api('/dashboard'), getRequirements()]);
        state.requirements = requirements;
        return renderDashboard(summary, requirements, user);
    }

    if (section === 'requirements') {
        if (!first) {
            const requirements = await getRequirements();
            state.requirements = requirements;
            return renderRequirements(requirements, user, query.get('search') || '');
        }
        if (first === 'new') {
            state.requirements = await getRequirements();
            return renderRequirementForm(user, state.requirements);
        }

        const requirement = await api(`/requirements/${encodeURIComponent(first)}`);
        if (second === 'edit') {
            state.requirements = await getRequirements();
            state.currentRequirementSection = requirement.section?.section_id;
            return renderRequirementForm(user, state.requirements, requirement);
        }
        if (second === 'compare') {
            const versions = await api(`/requirements/${encodeURIComponent(first)}/versions`);
            if (!versions.length) return renderError('This requirement has no version history.');
            const latest = Math.max(...versions.map((item) => Number(item.version_no)));
            const from = query.get('from') || String(Math.max(latest - 1, 1));
            const to = query.get('to') || String(latest);
            const comparison = await api(`/requirements/${encodeURIComponent(first)}/compare${makeQuery({ from, to })}`);
            return renderComparison(requirement, versions, comparison, from, to);
        }
        const versions = await api(`/requirements/${encodeURIComponent(first)}/versions`);
        if (second === 'versions' && parts[3]) {
            if (!versions.some((item) => String(item.version_no) === String(parts[3]))) {
                throw new Error('That version is not available.');
            }
            return renderRequirementDetail(requirement, versions, user, parts[3]);
        }
        return renderRequirementDetail(requirement, versions, user);
    }

    if (section === 'notifications') {
        if (first) {
            const result = await api(`/notifications/${encodeURIComponent(first)}/open`, { method: 'POST' });
            return renderNotificationDetail(result, first);
        }
        const unread = query.get('unread') === '1';
        const notifications = await api(`/notifications${unread ? '?unread=1' : ''}`);
        return renderNotifications(Array.isArray(notifications) ? notifications : [], unread);
    }

    if (section === 'monitoring') {
        const requirements = await getRequirements();
        if (!requirements.length) return renderMonitoring([], null, [], null, query.get('status') || '', '');
        const selected = first
            ? requirements.find((item) => String(item.requirement_id) === String(first))
            : requirements[0];
        if (!selected) throw new Error('That requirement is not available in your monitoring scope.');
        const versions = await api(`/requirements/${selected.requirement_id}/versions`);
        if (!versions.length) return renderMonitoring(requirements, selected, [], null, query.get('status') || '', '');
        const versionNo = second || String(Math.max(...versions.map((item) => Number(item.version_no))));
        const status = query.get('status') || '';
        const summary = await api(`/requirements/${selected.requirement_id}/versions/${versionNo}/acknowledgments${makeQuery({ status })}`);
        if (!first || !second) {
            navigate(`/monitoring/${selected.requirement_id}/${versionNo}${makeQuery({ status })}`);
        }
        return renderMonitoring(requirements, selected, versions, summary, status, versionNo);
    }

    if (section === 'users') {
        const params = { search: query.get('search') || '', role: query.get('role') || '', page: query.get('page') || '' };
        const [data, nextId] = await Promise.all([
            api(`/admin/users${makeQuery(params)}`),
            api('/admin/users/next-id-number'),
        ]);
        return renderUsers(data, params.role, params.search, first === 'new', nextId.id_number);
    }

    if (section === 'sections') {
        if (!first || first === 'new') {
            const [sections, users] = await Promise.all([
                api('/admin/sections'),
                api('/admin/users?role=instructor'),
            ]);
            return renderSections(Array.isArray(sections) ? sections : [], first === 'new' ? 'new' : null, users.data || []);
        }
        const [detail, users] = await Promise.all([
            api(`/admin/sections/${encodeURIComponent(first)}`),
            api('/admin/users?role=instructor'),
        ]);
        return renderSections([], detail, users.data || []);
    }

    if (section === 'audit') {
        const params = {
            entity_type: query.get('entity_type') || '',
            entity_id: query.get('entity_id') || '',
            page: query.get('page') || '',
        };
        const data = await api(`/admin/audit-logs${makeQuery(params)}`);
        return renderAuditLogs(data, params.entity_type, params.entity_id);
    }

    if (section === 'profile') return renderProfile(user);

    if (section === 'login') return renderLogin();
    return renderDashboard(await api('/dashboard'), await getRequirements(), user);
}

async function openVersionSnapshot(requirementId, versionNo, modalElement = root.querySelector('#version-snapshot-modal')) {
    const Modal = window.bootstrap?.Modal;
    const title = modalElement?.querySelector('#version-snapshot-title');
    const content = modalElement?.querySelector('#version-snapshot-content');
    if (!modalElement || !Modal || !title || !content) {
        throw new Error('The version snapshot dialog could not be opened.');
    }

    const version = await api(`/requirements/${encodeURIComponent(requirementId)}/versions/${encodeURIComponent(versionNo)}`);
    if (!modalElement.isConnected) return;

    title.textContent = `Version ${version.version_no} snapshot`;
    content.innerHTML = renderVersionSnapshotDetails(version);
    Modal.getOrCreateInstance(modalElement).show();
}

async function renderRoute() {
    const currentRender = ++renderId;
    const route = parseRoute();

    if (!getToken()) {
        state.user = null;
        root.innerHTML = renderLogin();
        flushToasts();
        return;
    }

    root.innerHTML = renderLoading();

    try {
        const user = state.user || await api('/me');
        state.user = user;
        if (!routeAccess(user, route.parts)) {
            navigate('/dashboard');
            showToast('This area is not available for your role.', 'error');
            return;
        }

        const content = await loadPage(route, user);
        if (currentRender !== renderId) return;
        let unread = 0;
        if (['student', 'class_representative'].includes(user.role)) {
            const notifications = await api('/notifications?unread=1');
            unread = Array.isArray(notifications) ? notifications.length : 0;
        }
        if (currentRender !== renderId) return;
        root.innerHTML = renderShell(user, route.path, content, unread);
        const accountModal = root.querySelector('#create-user-modal');
        if (accountModal) root.append(accountModal);
        const sectionModal = root.querySelector('#create-section-modal');
        if (sectionModal) root.append(sectionModal);
        const editSectionModal = root.querySelector('#edit-section-modal');
        if (editSectionModal) root.append(editSectionModal);
        const auditDetailModal = root.querySelector('#audit-detail-modal');
        if (auditDetailModal) root.append(auditDetailModal);
        const versionSnapshotModal = root.querySelector('#version-snapshot-modal');
        if (versionSnapshotModal) {
            root.append(versionSnapshotModal);
            versionSnapshotModal.querySelectorAll('[data-version-snapshot-close]').forEach((button) => {
                button.addEventListener('click', () => {
                    const Modal = window.bootstrap?.Modal;
                    if (!Modal) {
                        toastForError(new Error('The version snapshot dialog could not be closed.'));
                        return;
                    }
                    Modal.getOrCreateInstance(versionSnapshotModal).hide();
                });
            });
            if (versionSnapshotModal.dataset.initialVersion) {
                await openVersionSnapshot(route.parts[1], versionSnapshotModal.dataset.initialVersion, versionSnapshotModal);
            }
        }
        const passwordModal = root.querySelector('#change-password-modal');
        if (passwordModal) root.append(passwordModal);
        if (route.parts[0] === 'users' && route.parts[1] === 'new') {
            const Modal = window.bootstrap?.Modal;
            if (!accountModal || !Modal) throw new Error('The account-creation modal could not be opened.');
            Modal.getOrCreateInstance(accountModal).show();
        }
        if (route.parts[0] === 'sections' && route.parts[1] === 'new') {
            const Modal = window.bootstrap?.Modal;
            if (!sectionModal || !Modal) throw new Error('The section-creation modal could not be opened.');
            Modal.getOrCreateInstance(sectionModal).show();
        }
        flushToasts();
    } catch (error) {
        if (currentRender !== renderId) return;
        if (!getToken()) {
            state.user = null;
            root.innerHTML = renderLogin('Your session expired. Please sign in again.');
            flushToasts();
            return;
        }
        const content = renderError(error.message || 'An unexpected error occurred.');
        root.innerHTML = renderShell(state.user || { full_name: 'User', role: 'student' }, route.path, content, 0);
        flushToasts();
    }
}

function toastForError(error) {
    showToast(error?.message || 'Something went wrong. Please try again.', 'error');
}

function formValues(form) {
    return Object.fromEntries(new FormData(form).entries());
}

function parseStudentIdentifiers(value) {
    const ids = String(value || '').split(/[,;\s]+/).map((id) => id.trim()).filter(Boolean);
    if (!ids.length) throw new Error('Enter one or more student institution IDs.');
    return [...new Set(ids)];
}

function getTargets(form, sectionId) {
    const id = Number(sectionId);
    if (!Number.isInteger(id) || id < 1) throw new Error('Enter a valid section ID.');
    const groupMode = form.elements.target_mode?.value === 'group';
    const individualMode = form.elements.target_mode?.value === 'individual';
    if (individualMode) {
        return [{ section_id: id, student_ids: parseStudentIdentifiers(form.elements.student_ids?.value) }];
    }
    if (!groupMode) return [{ section_id: id, group_id: null }];
    const rawIds = String(form.elements.group_ids?.value || '').split(/[,;\s]+/).filter(Boolean);
    const groupIds = rawIds.map(Number);
    if (!groupIds.length || groupIds.some((groupId) => !Number.isInteger(groupId) || groupId < 1)) {
        throw new Error('Enter one or more valid group IDs.');
    }
    return [...new Set(groupIds)].map((groupId) => ({ section_id: id, group_id: groupId }));
}

function buildRequirementPayload(form, editing) {
    const values = formValues(form);
    const sectionId = editing ? Number(state.currentRequirementSection) : Number(values.section_id);
    const targets = getTargets(form, sectionId);
    const deadline = values.deadline ? `${values.deadline.replace('T', ' ')}:00` : '';
    const payload = {
        description: values.description || null,
        instructions: values.instructions,
        deadline,
        submission_format: values.submission_format,
        submission_method: values.submission_method || null,
        targets,
    };
    if (!editing) {
        payload.section_id = sectionId;
        payload.title = values.title;
    } else {
        payload.reason = values.reason;
    }
    return payload;
}

async function previewTargets(buttonElement) {
    const form = buttonElement.closest('form');
    const sectionId = form.dataset.form === 'edit-requirement'
        ? Number(state.currentRequirementSection)
        : Number(form.elements.section_id.value);
    const preview = form.querySelector('#target-preview');
    try {
        const targets = getTargets(form, sectionId);
        setLoading(buttonElement, true, 'Checking…');
        const result = await api('/affected-preview', {
            method: 'POST',
            body: { section_id: sectionId, targets },
        });
        const total = Number(result.total) || 0;
        preview.textContent = total
            ? `${total} active student${total === 1 ? '' : 's'} will receive an in-app notice. Email requires a valid student address and configured mail service.`
            : 'No active students match this audience. No in-app notices or emails will be sent.';
        preview.classList.toggle('preview-success', total > 0);
        preview.classList.toggle('preview-warning', total === 0);
    } catch (error) {
        preview.textContent = error.message;
        preview.classList.remove('preview-success');
        preview.classList.remove('preview-warning');
        toastForError(error);
    } finally {
        setLoading(buttonElement, false);
    }
}

function queryFromForm(form, path, keys) {
    const values = formValues(form);
    const query = Object.fromEntries(keys.map((key) => [key, values[key] || '']));
    navigate(`${path}${makeQuery(query)}`);
}

async function handleSubmit(event) {
    const form = event.target.closest('form[data-form]');
    if (!form) return;
    event.preventDefault();
    const kind = form.dataset.form;
    const submitButton = event.submitter || form.querySelector('button[type="submit"]');

    try {
        if (kind === 'login') {
            const values = formValues(form);
            setLoading(submitButton, true, 'Signing in…');
            const result = await api('/login', {
                method: 'POST',
                auth: false,
                body: { id_number: values.id_number.trim(), password: values.password },
            });
            setToken(result.token);
            state.user = result.user;
            showToast(`Welcome, ${result.user.full_name.split(' ')[0]}.`);
            navigate('/dashboard');
            return;
        }
        if (kind === 'change-password') {
            const values = formValues(form);
            const formError = form.querySelector('.form-error');
            formError?.classList.remove('visible');
            if (formError) formError.textContent = '';
            setLoading(submitButton, true, 'Changing password…');
            await api('/me/password', {
                method: 'PATCH',
                body: {
                    current_password: values.current_password,
                    new_password: values.new_password,
                    new_password_confirmation: values.new_password_confirmation,
                },
            });
            const modal = form.closest('.modal');
            const Modal = window.bootstrap?.Modal;
            if (!modal || !Modal) throw new Error('The password dialog could not be closed.');
            modal.addEventListener('hidden.bs.modal', () => {
                clearToken();
                state.user = null;
                state.pendingToasts.push({ message: 'Password changed. Sign in with your new password.', type: 'success' });
                navigate('/login');
            }, { once: true });
            Modal.getOrCreateInstance(modal).hide();
            return;
        }
        if (kind === 'global-search') {
            const value = formValues(form).search.trim();
            navigate(`/requirements${makeQuery({ search: value })}`);
            return;
        }
        if (kind === 'create-requirement') {
            setLoading(submitButton, true, 'Publishing…');
            const result = await api('/requirements', { method: 'POST', body: buildRequirementPayload(form, false) });
            const affectedTotal = Number(result.affected_total) || 0;
            showToast(affectedTotal
                ? `Requirement published for ${affectedTotal} active student${affectedTotal === 1 ? '' : 's'}. In-app notices are ready; email delivery depends on mail settings.`
                : 'Requirement published, but no active students matched the audience. Check section enrollment and target selection.',
            affectedTotal ? 'success' : 'error');
            navigate(`/requirements/${result.requirement.requirement_id}`);
            return;
        }
        if (kind === 'edit-requirement') {
            setLoading(submitButton, true, 'Saving version…');
            const result = await api(`/requirements/${form.dataset.id}`, { method: 'PUT', body: buildRequirementPayload(form, true) });
            const affectedTotal = Number(result.affected_total) || 0;
            showToast(affectedTotal
                ? `Version ${result.version.version_no} created for ${affectedTotal} active student${affectedTotal === 1 ? '' : 's'}. In-app notices are ready; email delivery depends on mail settings.`
                : `Version ${result.version.version_no} created, but no active students matched the audience. Check section enrollment and target selection.`,
            affectedTotal ? 'success' : 'error');
            navigate(`/requirements/${form.dataset.id}`);
            return;
        }
        if (kind === 'compare-select') {
            const values = formValues(form);
            navigate(`/requirements/${form.dataset.id}/compare${makeQuery({ from: values.from, to: values.to })}`);
            return;
        }
        if (kind === 'monitor-filter') {
            const values = formValues(form);
            navigate(`/monitoring/${values.requirement_id}/${values.version_no}${makeQuery({ status: values.status })}`);
            return;
        }
        if (kind === 'user-filter') {
            queryFromForm(form, '/users', ['search', 'role']);
            return;
        }
        if (kind === 'create-user') {
            setLoading(submitButton, true, 'Creating…');
            const values = formValues(form);
            const user = await api('/admin/users', {
                method: 'POST',
                body: {
                    full_name: values.full_name.trim(),
                    email: values.email.trim(),
                    password: values.password,
                    role: values.role,
                },
            });
            const cameFromCreateRoute = parseRoute().parts[1] === 'new';
            state.savingNewUser = true;
            try {
                await hideModalAndWait(form.closest('.modal'), 'The account-creation modal could not be closed.');
            } finally {
                state.savingNewUser = false;
            }
            state.pendingToasts.push({ message: `Account created. ID: ${user.id_number}`, type: 'success' });
            if (cameFromCreateRoute) {
                navigate('/users');
            } else {
                renderRoute();
            }
            return;
        }
        if (kind === 'update-user') {
            const values = formValues(form);
            const passwordNote = values.password ? ' The password will also be updated.' : '';
            if (!await confirmInModal('Save account changes?', `Save the changes for ${values.full_name.trim()}?${passwordNote}`, 'Save changes', 'primary')) return;
            setLoading(submitButton, true, 'Saving…');
            const payload = {
                full_name: values.full_name.trim(),
                email: values.email.trim(),
                role: values.role,
                is_active: values.is_active === 'true',
            };
            if (values.password) payload.password = values.password;
            await api(`/admin/users/${form.dataset.id}`, { method: 'PATCH', body: payload });
            showToast('Account updated.');
            renderRoute();
            return;
        }
        if (kind === 'create-section') {
            setLoading(submitButton, true, 'Creating…');
            const values = formValues(form);
            await api('/admin/sections', {
                method: 'POST',
                body: {
                    instructor_id: Number(values.instructor_id),
                    section_code: values.section_code.trim(),
                    subject_title: values.subject_title.trim(),
                    term: values.term.trim(),
                },
            });
            const cameFromCreateRoute = parseRoute().parts[1] === 'new';
            state.savingNewSection = true;
            try {
                await hideModalAndWait(form.closest('.modal'), 'The section-creation modal could not be closed.');
            } finally {
                state.savingNewSection = false;
            }
            state.pendingToasts.push({ message: 'Section created.', type: 'success' });
            if (cameFromCreateRoute) {
                navigate('/sections');
            } else {
                renderRoute();
            }
            return;
        }
        if (kind === 'update-section') {
            setLoading(submitButton, true, 'Saving…');
            const values = formValues(form);
            await api(`/admin/sections/${form.dataset.id}`, {
                method: 'PATCH',
                body: {
                    instructor_id: Number(values.instructor_id),
                    section_code: values.section_code.trim(),
                    subject_title: values.subject_title.trim(),
                    term: values.term.trim(),
                },
            });
            showToast('Section updated.');
            const editModal = form.closest('.modal');
            if (editModal?.classList.contains('show')) {
                const Modal = window.bootstrap?.Modal;
                if (!Modal) throw new Error('The section edit modal could not be closed.');
                await new Promise((resolve) => {
                    editModal.addEventListener('hidden.bs.modal', resolve, { once: true });
                    Modal.getOrCreateInstance(editModal).hide();
                });
            }
            renderRoute();
            return;
        }
        if (kind === 'create-group') {
            setLoading(submitButton, true, 'Creating…');
            const values = formValues(form);
            await api(`/admin/sections/${form.dataset.id}/groups`, { method: 'POST', body: { group_name: values.group_name.trim() } });
            showToast('Group created.');
            renderRoute();
            return;
        }
        if (kind === 'add-section-members') {
            setLoading(submitButton, true, 'Adding…');
            const values = formValues(form);
            await api(`/admin/sections/${form.dataset.id}/members`, { method: 'POST', body: { student_ids: parseStudentIdentifiers(values.student_ids) } });
            showToast('Section members added.');
            renderRoute();
            return;
        }
        if (kind === 'add-group-members') {
            setLoading(submitButton, true, 'Adding…');
            const values = formValues(form);
            await api(`/admin/sections/${form.dataset.section}/groups/${form.dataset.group}/members`, { method: 'POST', body: { student_ids: parseStudentIdentifiers(values.student_ids) } });
            showToast('Group members added.');
            renderRoute();
            return;
        }
        if (kind === 'audit-filter') {
            queryFromForm(form, '/audit', ['entity_type', 'entity_id']);
        }
    } catch (error) {
        const formError = form.querySelector('.login-error, .form-error');
        if (formError) {
            formError.textContent = error.message;
            formError.classList.add('visible');
        } else {
            toastForError(error);
        }
    } finally {
        setLoading(submitButton, false);
    }
}

async function handleAction(button) {
    const { action, id } = button.dataset;
    if (action === 'navigate') {
        navigate(button.dataset.href || '/dashboard');
        return;
    }
    if (action === 'open-sidebar') {
        if (window.matchMedia('(max-width: 991.98px)').matches) {
            root.querySelector('#sidebar')?.classList.add('mobile-open');
            root.querySelector('.mobile-overlay')?.classList.add('visible');
        } else {
            document.body.dataset.sidebarSize = document.body.dataset.sidebarSize === 'sm' ? 'lg' : 'sm';
        }
        return;
    }
    if (action === 'close-sidebar') {
        root.querySelector('#sidebar')?.classList.remove('mobile-open');
        root.querySelector('.mobile-overlay')?.classList.remove('visible');
        return;
    }
    if (action === 'logout') {
        let revokeError = null;
        try {
            await api('/logout', { method: 'POST' });
        } catch (error) {
            revokeError = error;
        }
        clearToken();
        state.user = null;
        navigate('/');
        showToast(revokeError ? `Signed out locally, but the server could not revoke the token: ${revokeError.message}` : 'You have signed out.', revokeError ? 'error' : 'success');
        return;
    }
    if (action === 'preview-targets') {
        await previewTargets(button);
        return;
    }
    if (action === 'read-all') {
        await api('/notifications/read-all', { method: 'POST' });
        showToast('Notifications marked as read.');
        renderRoute();
        return;
    }
    if (action === 'acknowledge-notification') {
        button.disabled = true;
        try {
            const result = await api(`/notifications/${id}/acknowledge`, { method: 'POST' });
            showToast(result.status === 'already_acknowledged' ? 'This update was already acknowledged.' : 'Acknowledgment recorded.');
            renderRoute();
        } finally {
            button.disabled = false;
        }
        return;
    }
    if (action === 'archive-requirement') {
        if (!await confirmInModal('Archive requirement?', 'Archive this requirement? It will remain in the version history.', 'Archive requirement')) return;
        await api(`/requirements/${id}/archive`, { method: 'PATCH' });
        showToast('Requirement archived.');
        navigate(`/requirements/${id}`);
        return;
    }
    if (action === 'view-version') {
        button.disabled = true;
        try {
            await openVersionSnapshot(id, button.dataset.version);
        } finally {
            button.disabled = false;
        }
        return;
    }
    if (action === 'view-audit-details') {
        showAuditDetails(button);
        return;
    }
    if (action === 'remove-section-member') {
        if (!await confirmInModal('Remove student?', 'Remove this student from the section?', 'Remove student')) return;
        await api(`/admin/sections/${button.dataset.section}/members/${button.dataset.student}`, { method: 'DELETE' });
        showToast('Section membership removed.');
        renderRoute();
        return;
    }
    if (action === 'remove-group-member') {
        if (!await confirmInModal('Remove student?', 'Remove this student from the group?', 'Remove student')) return;
        await api(`/admin/sections/${button.dataset.section}/groups/${button.dataset.group}/members/${button.dataset.student}`, { method: 'DELETE' });
        showToast('Group membership removed.');
        renderRoute();
        return;
    }
    if (action === 'retry') {
        renderRoute();
    }
}

root.addEventListener('click', async (event) => {
    const button = event.target.closest('[data-action]');
    if (!button) return;
    try {
        await handleAction(button);
    } catch (error) {
        toastForError(error);
    }
});

root.addEventListener('submit', (event) => {
    handleSubmit(event);
});

root.addEventListener('hidden.bs.modal', (event) => {
    if (event.target.id === 'change-password-modal') {
        const form = event.target.querySelector('form[data-form="change-password"]');
        form?.reset();
        const formError = form?.querySelector('.form-error');
        formError?.classList.remove('visible');
        if (formError) formError.textContent = '';
    }
    if (event.target.id === 'create-user-modal' && !state.savingNewUser && parseRoute().parts[1] === 'new') {
        navigate('/users');
    }
    if (event.target.id === 'create-section-modal' && !state.savingNewSection && parseRoute().parts[0] === 'sections' && parseRoute().parts[1] === 'new') {
        navigate('/sections');
    }
    if (event.target.id === 'edit-section-modal') {
        event.target.querySelector('form[data-form="update-section"]')?.reset();
    }
});

root.addEventListener('change', (event) => {
    if (event.target.name === 'target_mode') {
        const groupField = root.querySelector('#group-id-field');
        const studentField = root.querySelector('#individual-student-field');
        const groupSelected = event.target.value === 'group';
        const individualSelected = event.target.value === 'individual';
        groupField?.classList.toggle('hidden', !groupSelected);
        studentField?.classList.toggle('hidden', !individualSelected);
        const groupInput = groupField?.querySelector('[name="group_ids"]');
        const studentInput = studentField?.querySelector('[name="student_ids"]');
        if (groupInput) groupInput.required = groupSelected;
        if (studentInput) studentInput.required = individualSelected;
    }
});

window.addEventListener('hashchange', () => {
    root.querySelector('#sidebar')?.classList.remove('mobile-open');
    root.querySelector('.mobile-overlay')?.classList.remove('visible');
    renderRoute();
});

window.addEventListener('requirementpulse:auth-expired', () => {
    state.user = null;
    showToast('Your session expired. Please sign in again.', 'error');
    renderRoute();
});

async function boot() {
    if (!location.hash) location.hash = '/dashboard';
    renderRoute();
}

boot();
