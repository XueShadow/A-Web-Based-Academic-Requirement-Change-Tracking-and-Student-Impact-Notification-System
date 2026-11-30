import {
    badge,
    button,
    emptyState,
    esc,
    formatDate,
    icon,
    initials,
    pageHeading,
    roleLabel,
    shortDate,
    statCard,
    statusBadge,
} from './ui.js';

const isStudent = (user) => ['student', 'class_representative'].includes(user.role);
const isInstructor = (user) => user.role === 'instructor';
const canMonitor = (user) => ['instructor', 'class_representative', 'coordinator', 'administrator'].includes(user.role);
const canManage = (user) => user.role === 'administrator';

function navItem(path, label, iconName, active, count = null) {
    const activeClass = active === path || (path === '/requirements' && active.startsWith('/requirements'))
        || (path === '/monitoring' && active.startsWith('/monitoring'))
        || (path === '/sections' && active.startsWith('/sections'))
        || (path === '/users' && active.startsWith('/users'));
    return `<li class="${activeClass ? 'mm-active' : ''}"><a class="${activeClass ? 'active' : ''}" href="#${path}" ${activeClass ? 'aria-current="page"' : ''}>${icon(iconName, 18)}<span class="nav-label">${esc(label)}</span>${count ? `<span class="badge rounded-pill bg-primary-subtle text-primary nav-badge">${esc(count > 99 ? '99+' : count)}</span>` : ''}</a></li>`;
}

export function renderLogin(error = '') {
    return `<main class="auth-page">
        <div class="container-fluid p-0">
            <div class="row g-0">
                <section class="col-xxl-4 col-lg-5 col-md-6">
                    <div class="auth-full-page-content d-flex p-sm-5 p-4">
                        <div class="w-100 d-flex flex-column">
                            <a class="auth-logo mb-4" href="#/login" aria-label="RequirementPulse home">
                                <span class="brand-mark">${icon('activity', 20)}</span><span class="logo-txt">RequirementPulse</span>
                            </a>
                            <div class="auth-content my-auto">
                                <div class="mb-4">
                                    <div class="eyebrow">Welcome back</div>
                                    <h1 class="h3 mb-2">Sign in to your workspace</h1>
                                    <p class="text-muted mb-0">Use your institution ID and password. Ask your administrator if you need an account.</p>
                                </div>
                                <form class="form-stack mt-4 pt-2" data-form="login">
                                    <div class="login-error ${error ? 'visible' : ''}" role="alert">${esc(error)}</div>
                                    <div class="form-floating form-floating-custom">
                                        <input class="form-control" id="login-id" name="id_number" autocomplete="username" placeholder="Institution ID" required>
                                        <label for="login-id">Institution ID</label>
                                        <div class="form-floating-icon">${icon('user', 19)}</div>
                                    </div>
                                    <div class="form-floating form-floating-custom">
                                        <input class="form-control" id="login-password" name="password" type="password" autocomplete="current-password" placeholder="Password" required>
                                        <label for="login-password">Password</label>
                                        <div class="form-floating-icon">${icon('shield', 19)}</div>
                                    </div>
                                    <button class="btn btn-primary w-100" type="submit">${icon('arrow', 16)}<span>Sign in</span></button>
                                </form>
                                <div class="login-demo mt-4">Forgot your password? Contact an administrator for a reset. You can change your password from your profile after signing in.</div>
                            </div>
                            <p class="text-muted text-center mt-4 mb-0 small">RequirementPulse · Academic operations</p>
                        </div>
                    </div>
                </section>
                <section class="col-xxl-8 col-lg-7 col-md-6 d-none d-md-block">
                    <div class="auth-bg login-auth-bg pt-md-5 p-4 d-flex align-items-center">
                        <div class="bg-overlay"></div>
                        <div class="login-hero">
                            <span class="badge rounded-pill bg-primary-subtle text-primary mb-3">Academic operations</span>
                            <h2>Keep every academic change in sync.</h2>
                            <p>Track requirement updates, understand who is affected, and make sure every student has acknowledged what changed.</p>
                            <div class="login-hero-points">
                                <span>${icon('layers', 18)} Clear version history</span>
                                <span>${icon('users', 18)} Precise student impact</span>
                                <span>${icon('check', 18)} Acknowledgment tracking</span>
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </main><div class="toast-region" aria-live="polite"></div>`;
}

export function renderShell(user, active, content, unread = 0) {
    const nav = [
        navItem('/dashboard', 'Overview', 'grid', active),
        navItem('/requirements', 'Requirements', 'file', active),
    ];
    if (isStudent(user)) nav.push(navItem('/notifications', 'Notifications', 'bell', active, unread));
    if (canMonitor(user)) nav.push(navItem('/monitoring', 'Acknowledgments', 'activity', active));
    if (canManage(user)) {
        nav.push(navItem('/users', 'User management', 'users', active));
        nav.push(navItem('/sections', 'Sections & groups', 'layers', active));
        nav.push(navItem('/audit', 'Audit logs', 'shield', active));
    }

    const title = active === '/dashboard' ? 'Overview'
        : active.startsWith('/requirements') ? 'Requirements'
            : active.startsWith('/notifications') ? 'Notifications'
                : active.startsWith('/monitoring') ? 'Acknowledgment monitoring'
                    : active.startsWith('/users') ? 'User management'
                        : active.startsWith('/sections') ? 'Sections & groups'
                            : active === '/audit' ? 'Audit logs'
                                : 'My profile';

    return `<div id="layout-wrapper">
        <div class="mobile-overlay" data-action="close-sidebar"></div>
        <header id="page-topbar">
            <div class="navbar-header">
                <div class="d-flex align-items-center">
                    <div class="navbar-brand-box">
                        <a class="logo logo-light" href="#/dashboard">
                            <span class="logo-sm"><span class="brand-mark">${icon('activity', 19)}</span></span>
                            <span class="logo-lg"><span class="brand-mark">${icon('activity', 19)}</span><span class="logo-txt">RequirementPulse</span></span>
                        </a>
                    </div>
                    <button type="button" class="btn btn-sm px-3 header-item" id="vertical-menu-btn" data-action="open-sidebar" aria-label="Toggle navigation">${icon('menu', 19)}</button>
                    <form class="app-search d-none d-lg-block" data-form="global-search" role="search">
                        <div class="position-relative">
                            <input class="form-control" name="search" aria-label="Search requirements" placeholder="Search requirements" autocomplete="off">
                            <button class="btn btn-primary" type="submit" aria-label="Search requirements">${icon('search', 16)}</button>
                        </div>
                    </form>
                </div>
                <div class="d-flex align-items-center header-actions">
                    <span class="topbar-date">${new Intl.DateTimeFormat(undefined, { weekday: 'short', month: 'short', day: 'numeric' }).format(new Date())}</span>
                    ${isStudent(user) ? `<a class="header-item position-relative" href="#/notifications" aria-label="Notifications" title="Notifications">${icon('bell', 18)}${unread ? `<span class="notification-count">${esc(unread > 99 ? '99+' : unread)}</span>` : ''}</a>` : ''}
                    <a class="header-item profile-header-link" href="#/profile" aria-label="My profile">
                        <span class="avatar">${esc(initials(user.full_name))}</span>
                        <span class="header-user-copy"><strong>${esc(user.full_name)}</strong><small>${esc(roleLabel(user.role))}</small></span>
                    </a>
                    <button class="header-item signout-button" data-action="logout" aria-label="Sign out" title="Sign out">${icon('logout', 17)}<span>Sign out</span></button>
                </div>
            </div>
        </header>
        <aside class="vertical-menu" id="sidebar">
            <div class="h-100 sidebar-scroll">
                <div id="sidebar-menu">
                    <ul class="metismenu list-unstyled" id="side-menu">
                        <li class="menu-title">Workspace</li>
                        ${nav.join('')}
                    </ul>
                </div>
                <div class="sidebar-bottom">
                    <div class="sidebar-note"><strong>Every change, understood.</strong><span>Version history and acknowledgment tracking in one place.</span></div>
                    <a class="user-chip" href="#/profile">
                        <span class="avatar">${esc(initials(user.full_name))}</span>
                        <span class="user-chip-info"><span class="user-chip-name">${esc(user.full_name)}</span><span class="user-chip-role">${esc(roleLabel(user.role))}</span></span>
                        ${icon('chevron', 16)}
                    </a>
                </div>
            </div>
        </aside>
        <main class="main-content">
            <div class="page-content">
                <div class="container-fluid"><div class="page-enter">${content}</div></div>
            </div>
        </main>
    </div>
    <div class="modal fade" id="confirm-action-modal" tabindex="-1" role="dialog" aria-labelledby="confirm-action-title" aria-describedby="confirm-action-message" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered confirm-action-modal-dialog">
            <div class="modal-content confirm-action-modal">
                <div class="modal-header">
                    <span class="confirm-action-icon">${icon('warning', 18)}</span>
                    <div class="confirm-action-copy"><h2 class="modal-title" id="confirm-action-title">Confirm action</h2><p id="confirm-action-message"></p></div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-quiet" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-danger" data-confirm-action>Confirm</button>
                </div>
            </div>
        </div>
    </div>
    <div class="toast-region" aria-live="polite"></div>`;
}

export function renderLoading() {
    return `<div id="layout-wrapper">
        <header id="page-topbar"><div class="navbar-header"><div class="navbar-brand-box"><span class="logo logo-light"><span class="logo-lg"><span class="brand-mark">${icon('activity', 19)}</span><span class="logo-txt">RequirementPulse</span></span></span></div><div class="skeleton" style="width:160px;height:20px"></div></div></header>
        <aside class="vertical-menu"><div class="h-100 sidebar-scroll"><div class="skeleton skeleton-row m-4"></div></div></aside>
        <main class="main-content"><div class="page-content"><div class="container-fluid loading-page"><div class="skeleton loading-title"></div><div class="card-grid">${[1, 2, 3, 4].map(() => '<div class="skeleton skeleton-card"></div>').join('')}</div><div class="skeleton loading-row"></div><div class="skeleton loading-row"></div></div></div></main>
    </div>`;
}

function requirementRow(requirement) {
    const version = requirement.current_version || {};
    const section = requirement.section || {};
    return `<a class="requirement-item" href="#/requirements/${esc(requirement.requirement_id)}">
        <span class="requirement-icon">${icon('file', 17)}</span>
        <span class="requirement-info"><span class="requirement-title">${esc(requirement.title)}</span><span class="requirement-meta"><span>${esc(section.section_code || `Section ${section.section_id || ''}`)}</span><span>v${esc(version.version_no || 1)}</span><span>Due ${esc(formatDate(version.deadline))}</span></span></span>
        <span class="requirement-meta">${statusBadge(requirement.my_status || requirement.status)}</span><span class="requirement-arrow">${icon('chevron', 16)}</span>
    </a>`;
}

export function renderDashboard(data, requirements, user) {
    const student = isStudent(user);
    const instructor = isInstructor(user);
    const metrics = student
        ? [
            ['Active requirements', data.active_requirements, 'In your sections', 'file'],
            ['Awaiting acknowledgment', data.awaiting_acknowledgment, 'Updates to review', 'clock'],
            ['Unread notifications', data.unread_notices, 'In your inbox', 'bell'],
        ]
        : instructor
            ? [
                ['Active requirements', data.active_requirements, 'Published to your sections', 'file'],
                ['Changed this week', data.changed_this_week, 'New versions created', 'activity'],
                ['Students pending', data.students_pending, 'Awaiting acknowledgment', 'clock'],
            ]
            : [
                ['Students', data.students, 'Student accounts', 'users'],
                ['Instructors', data.instructors, 'Teaching staff', 'user'],
                ['Sections', data.sections, 'Active course sections', 'layers'],
                ['Active requirements', data.active_requirements, 'Currently published', 'file'],
            ];
    const metricCards = metrics.map(([label, value, note, glyph]) => statCard(label, value ?? 0, note, glyph)).join('');
    const recent = requirements.slice(0, 5);
    const greeting = new Date().getHours() < 12 ? 'Good morning' : new Date().getHours() < 18 ? 'Good afternoon' : 'Good evening';
    const firstName = String(user.full_name || 'there').trim().split(/\s+/)[0];
    const displayName = firstName ? `${firstName.charAt(0).toUpperCase()}${firstName.slice(1)}` : 'there';
    const pendingAcknowledgments = Math.max(0, Number(data.awaiting_acknowledgment ?? 0) || 0);
    const pendingStudents = Math.max(0, Number(data.students_pending ?? 0) || 0);
    const acknowledgmentRate = data.acknowledgment_rate == null
        ? null
        : Math.max(0, Math.min(100, Number(data.acknowledgment_rate) || 0));
    const metricsGridClass = metrics.length === 3 ? 'card-grid card-grid-three' : 'card-grid';
    const action = instructor ? button('Create requirement', 'navigate', { icon: 'plus', attrs: 'data-href="#/requirements/new"' })
        : button('View requirements', 'navigate', { style: 'secondary', icon: 'arrow', attrs: 'data-href="#/requirements"' });
    const emptyRequirements = instructor
        ? emptyState('No requirements yet', 'Publish your first requirement to get your students started.', button('Create requirement', 'navigate', { icon: 'plus', attrs: 'data-href="#/requirements/new"' }))
        : student
            ? emptyState('No requirements yet', 'When a requirement is published to your sections, it will appear here.')
            : emptyState('No requirements yet', 'Requirements will appear here once instructors publish them.');
    const pulseContent = student
        ? pendingAcknowledgments === 0
            ? `<div class="pulse-status pulse-status-clear"><span class="pulse-status-icon">${icon('check', 18)}</span><div><strong>All caught up</strong><p>No requirement updates are waiting for your acknowledgment.</p></div></div><a class="btn btn-secondary btn-small" href="#/notifications">${icon('bell', 14)}Open notifications</a>`
            : `<div class="pulse-status pulse-status-pending"><span class="pulse-status-icon">${icon('clock', 18)}</span><div><strong>${esc(pendingAcknowledgments)} ${pendingAcknowledgments === 1 ? 'update needs' : 'updates need'} your attention</strong><p>Review the latest changes and acknowledge the updates that affect you.</p></div></div><a class="btn btn-secondary btn-small" href="#/notifications">${icon('bell', 14)}Review notifications</a>`
        : instructor
            ? pendingStudents === 0
                ? `<div class="pulse-status pulse-status-clear"><span class="pulse-status-icon">${icon('check', 18)}</span><div><strong>Students are up to date</strong><p>No students are waiting to acknowledge an update.</p></div></div><a class="btn btn-secondary btn-small" href="#/monitoring">${icon('activity', 14)}Monitor acknowledgments</a>`
                : `<div class="pulse-status pulse-status-pending"><span class="pulse-status-icon">${icon('clock', 18)}</span><div><strong>${esc(pendingStudents)} ${pendingStudents === 1 ? 'student is' : 'students are'} pending</strong><p>Review acknowledgment status for your published requirements.</p></div></div><a class="btn btn-secondary btn-small" href="#/monitoring">${icon('activity', 14)}Review acknowledgments</a>`
            : acknowledgmentRate == null
                ? `<div class="pulse-status pulse-status-neutral"><span class="pulse-status-icon">${icon('activity', 18)}</span><div><strong>No acknowledgment activity yet</strong><p>Department-wide progress will appear after requirements are published.</p></div></div>`
                : `<div class="pulse-rate"><div class="pulse-rate-value"><strong>${esc(acknowledgmentRate)}%</strong><span>acknowledged</span></div><div class="progress-track"><div class="progress-bar" style="width:${acknowledgmentRate}%"></div></div><p class="muted text-small">Across the department, based on recorded student acknowledgments.</p></div><a class="btn btn-secondary btn-small" href="#/monitoring">${icon('activity', 14)}View monitoring</a>`;

    return `${pageHeading('Your workspace', `${greeting}, ${displayName}`, 'A clear view of what changed, who is affected, and what needs attention.', action)}
        <div class="${metricsGridClass}">${metricCards}</div>
        <div class="dashboard-grid">
            <section class="glass-card card">
                <div class="card-header"><div><h2>Recent requirements</h2><p>Latest academic work across your access scope</p></div><a class="inline-link text-small" href="#/requirements">View all</a></div>
                ${recent.length ? `<div class="requirement-list">${recent.map(requirementRow).join('')}</div>` : emptyRequirements}
            </section>
            <section class="glass-card card">
                <div class="card-header"><div><h2>Pulse check</h2><p>A quick view of what needs attention</p></div><span class="stat-icon">${icon('activity', 16)}</span></div>
                ${pulseContent}
            </section>
        </div>`;
}

export function renderRequirements(requirements, user, search = '') {
    const visible = requirements.filter((item) => `${item.title} ${item.section?.section_code || ''}`.toLowerCase().includes(search.toLowerCase()));
    const action = isInstructor(user) ? button('New requirement', 'navigate', { icon: 'plus', attrs: 'data-href="#/requirements/new"' }) : '';
    const body = visible.length
        ? `<div class="requirement-list">${visible.map(requirementRow).join('')}</div>`
        : emptyState(search ? 'No matching requirements' : 'No requirements yet', search ? 'Try another title or section code.' : 'When a requirement is published to your sections, it will appear here.', isInstructor(user) ? button('Create requirement', 'navigate', { icon: 'plus', attrs: 'data-href="#/requirements/new"' }) : '');
    return `${pageHeading('Academic work', 'Requirements', `${requirements.length} ${requirements.length === 1 ? 'requirement' : 'requirements'} visible to your account.`, action)}
        <section class="glass-card card"><div class="toolbar space-mb-4"><span class="badge">${esc(visible.length)} shown</span><span class="toolbar-spacer"></span><span class="muted text-small">Select a requirement to view its current version and history.</span></div>${body}</section>`;
}

function sectionOptions(requirements, selected = '') {
    const seen = new Map();
    requirements.forEach((req) => {
        const section = req.section;
        if (section?.section_id) seen.set(String(section.section_id), section.section_code || `Section ${section.section_id}`);
    });
    return [...seen.entries()].map(([id, label]) => `<option value="${esc(id)}" ${String(selected) === id ? 'selected' : ''}>${esc(label)} · ID ${esc(id)}</option>`).join('');
}

function formSectionHeading(title, description, glyph = 'file') {
    return `<div class="form-section-heading"><span class="form-section-icon">${icon(glyph, 16)}</span><div><h2>${esc(title)}</h2><p>${esc(description)}</p></div></div>`;
}

export function renderRequirementForm(user, requirements, requirement = null) {
    const editing = Boolean(requirement);
    const version = requirement?.current_version || {};
    const targetSection = requirement?.section?.section_id || '';
    const date = version.deadline ? new Date(version.deadline) : new Date(Date.now() + 7 * 86400000);
    const deadlineValue = Number.isNaN(date.getTime()) ? '' : new Date(date.getTime() - date.getTimezoneOffset() * 60000).toISOString().slice(0, 16);
    const action = editing
        ? button('Save new version', 'save-requirement', { type: 'submit', icon: 'check' })
        : button('Publish requirement', 'create-requirement', { type: 'submit', icon: 'check' });
    const fields = editing ? `
        <div class="field span-2"><label for="req-description">Description</label><textarea class="textarea" id="req-description" name="description">${esc(version.description || '')}</textarea></div>
        <div class="field span-2"><label for="req-instructions">Instructions</label><textarea class="textarea" id="req-instructions" name="instructions" required>${esc(version.instructions)}</textarea></div>
        <div class="field"><label for="req-deadline">Deadline</label><input class="input" id="req-deadline" name="deadline" type="datetime-local" value="${esc(deadlineValue)}" required></div>
        <div class="field"><label for="req-format">Submission format</label><input class="input" id="req-format" name="submission_format" maxlength="100" value="${esc(version.submission_format || '')}" required></div>
        <div class="field span-2"><label for="req-method">Submission method</label><input class="input" id="req-method" name="submission_method" maxlength="255" value="${esc(version.submission_method || '')}"></div>
        <div class="field span-2"><label for="req-reason">Reason for this change</label><input class="input" id="req-reason" name="reason" maxlength="255" placeholder="Explain why this requirement changed" required></div>`
        : `
        <div class="field span-2"><label for="req-description">Description</label><textarea class="textarea" id="req-description" name="description" placeholder="Briefly describe the requirement"></textarea></div>
        <div class="field span-2"><label for="req-instructions">Instructions</label><textarea class="textarea" id="req-instructions" name="instructions" placeholder="Describe the work and expectations" required></textarea></div>
        <div class="field"><label for="req-deadline">Deadline</label><input class="input" id="req-deadline" name="deadline" type="datetime-local" value="${esc(deadlineValue)}" required></div>
        <div class="field"><label for="req-format">Submission format</label><input class="input" id="req-format" name="submission_format" maxlength="100" placeholder="PDF, DOCX…" required></div>
        <div class="field span-2"><label for="req-method">Submission method</label><input class="input" id="req-method" name="submission_method" maxlength="255" placeholder="e.g. Upload to LMS, email, in person"></div>`;
    return `${pageHeading(editing ? 'Version update' : 'Publish to a section', editing ? 'Edit requirement' : 'Create requirement', editing ? `A new immutable version will be created for “${requirement.title}”.` : 'Create a published requirement and notify the affected students.')}
        <form class="glass-card card form-card" data-form="${editing ? 'edit-requirement' : 'create-requirement'}" data-id="${editing ? esc(requirement.requirement_id) : ''}">
            ${editing ? `<div class="form-note">Title and section are fixed for this requirement. Every target must belong to section ${esc(targetSection)}. The backend requires a real change and a reason before it creates a version.</div>` : `<div class="form-note">A new requirement is published immediately. The backend supports one section per requirement; section and group IDs are checked by the API.</div>`}
            <section class="form-section">
                ${formSectionHeading('Requirement details', editing ? 'Update the content and explain why it changed.' : 'Choose the section and describe the work students need to complete.', 'file')}
                <div class="form-grid">
                    ${editing ? '' : `<div class="field"><label for="req-section">Section ID</label><input class="input" id="req-section" name="section_id" type="number" min="1" list="known-sections" placeholder="Enter section ID" required><datalist id="known-sections">${sectionOptions(requirements)}</datalist><span class="field-hint">Existing section IDs are suggested when available.</span></div>
                    <div class="field"><label for="req-title">Requirement title</label><input class="input" id="req-title" name="title" maxlength="255" placeholder="e.g. Research proposal" required></div>`}
                    ${fields}
                </div>
            </section>
            <section class="form-section">
                ${formSectionHeading('Affected students', 'Choose who should receive this requirement update.', 'users')}
                <div class="form-grid">
                <div class="field"><label for="target-group-mode">Affected students</label><select class="select" id="target-group-mode" name="target_mode"><option value="section">Entire section</option><option value="group">Selected groups</option><option value="individual">Individual students</option></select></div>
                <div class="field hidden" id="group-id-field"><label for="target-groups">Group IDs</label><input class="input" id="target-groups" name="group_ids" inputmode="numeric" placeholder="e.g. 2, 3"><span class="field-hint">Enter one or more group IDs in this section.</span></div>
                <div class="field hidden" id="individual-student-field"><label for="target-student-ids">Student institution IDs</label><input class="input" id="target-student-ids" name="student_ids" placeholder="e.g. 24-00426, STU001"><span class="field-hint">Enter active student IDs already enrolled in this section, separated by commas.</span></div>
                </div>
            </section>
            <div class="form-card-footer">
                <div class="form-preview"><button class="btn btn-secondary" type="button" data-action="preview-targets">${icon('users', 15)}<span>Preview affected students</span></button><span class="muted text-small" id="target-preview" aria-live="polite"></span></div>
                <div class="form-actions form-card-actions">${button('Cancel', 'navigate', { style: 'quiet', attrs: 'data-href="#/requirements"' })}${action}</div>
            </div>
        </form>`;
}

function detailRow(label, value, extraClass = '') {
    return `<div class="detail-row"><span class="detail-label">${esc(label)}</span><span class="detail-value ${extraClass}">${value}</span></div>`;
}

export function renderVersionSnapshotDetails(version) {
    const fields = [
        ['Description', version.description || 'Not specified', 'prose'],
        ['Instructions', version.instructions || '—', 'prose'],
        ['Deadline', version.deadline || '—'],
        ['Submission format', version.submission_format || '—'],
        ['Submission method', version.submission_method || 'Not specified'],
        ['Change reason', version.change_reason || 'Original'],
        ['Published', version.created_at || '—'],
        ['Edited by', version.editor?.full_name || '—'],
    ];

    return `<div class="detail-list">${fields.map(([label, value, extraClass]) => detailRow(label, esc(value), extraClass)).join('')}</div>`;
}

function renderVersionSnapshotModal(initialVersion = '') {
    return `<div class="modal fade" id="version-snapshot-modal" data-initial-version="${esc(initialVersion)}" tabindex="-1" aria-labelledby="version-snapshot-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable version-snapshot-modal-dialog">
            <div class="modal-content version-snapshot-modal">
                <div class="modal-header">
                    <div><div class="eyebrow">Historical version</div><h2 class="modal-title" id="version-snapshot-title">Version snapshot</h2><p>Historical content is read-only.</p></div>
                    <button type="button" class="btn-close" data-version-snapshot-close aria-label="Close"></button>
                </div>
                <div class="modal-body" id="version-snapshot-content"></div>
                <div class="modal-footer"><button type="button" class="btn btn-quiet" data-version-snapshot-close>Close</button></div>
            </div>
        </div>
    </div>`;
}

export function renderRequirementDetail(requirement, versions, user, initialVersion = '') {
    const version = requirement.current_version || {};
    const section = requirement.section || {};
    const versionRows = [...versions].reverse().map((item) => `<div class="timeline-item"><span class="timeline-rail"><span class="timeline-dot"></span></span><div class="timeline-content"><strong>Version ${esc(item.version_no)} ${item.version_no === 1 ? badge('Original', 'muted') : ''}</strong><p>${esc(item.change_reason || 'Original publication')} · ${esc(shortDate(item.created_at))}${item.editor?.full_name ? ` · ${esc(item.editor.full_name)}` : ''}</p><div class="toolbar">${button('View version', 'view-version', { style: 'quiet', small: true, attrs: `data-id="${esc(requirement.requirement_id)}" data-version="${esc(item.version_no)}" aria-haspopup="dialog"` })}${item.version_no > 1 ? `<a class="btn btn-secondary btn-small" href="#/requirements/${esc(requirement.requirement_id)}/compare?from=${esc(item.version_no - 1)}&to=${esc(item.version_no)}">${icon('activity', 13)}Compare</a>` : ''}</div></div></div>`).join('');
    const ownerActions = isInstructor(user) && requirement.status === 'published'
        ? `${button('Edit requirement', 'navigate', { style: 'secondary', icon: 'edit', attrs: `data-href="#/requirements/${esc(requirement.requirement_id)}/edit"` })}${button('Archive', 'archive-requirement', { style: 'danger', icon: 'layers', attrs: `data-id="${esc(requirement.requirement_id)}"` })}`
        : '';
    return `${pageHeading('Requirement detail', requirement.title, `${section.section_code || 'Section'} · ${section.subject_title || ''}`, `<div class="toolbar">${button('Back to list', 'navigate', { style: 'quiet', attrs: 'data-href="#/requirements"' })}${ownerActions}</div>`)}
        <div class="detail-grid">
            <div class="stack">
                <section class="glass-card card"><div class="card-header"><div><h2>Current version</h2><p>Published requirement details</p></div>${statusBadge(requirement.status)}</div>
                    <div class="detail-list">
                        ${detailRow('Version', `<strong>v${esc(version.version_no || 1)}</strong>`)}
                        ${detailRow('Section', `${esc(section.section_code || 'Section')} <span class="muted">· ${esc(section.subject_title || '')}</span>`)}
                        ${detailRow('Deadline', esc(shortDate(version.deadline)))}
                        ${detailRow('Format', esc(version.submission_format || '—'))}
                        ${detailRow('Method', esc(version.submission_method || 'Not specified'))}
                        ${detailRow('Description', esc(version.description || 'Not specified'), 'prose')}
                        ${detailRow('Instructions', esc(version.instructions || '—'), 'prose')}
                        ${requirement.my_status ? detailRow('Your status', statusBadge(requirement.my_status)) : ''}
                    </div>
                </section>
                <section class="glass-card card"><div class="card-header"><div><h2>Version history</h2><p>${esc(versions.length)} recorded ${versions.length === 1 ? 'version' : 'versions'} · history is read-only</p></div>${versions.length > 1 ? `<a class="inline-link text-small" href="#/requirements/${esc(requirement.requirement_id)}/compare">Compare versions</a>` : ''}</div>
                    ${versions.length ? `<div class="timeline">${versionRows}</div>` : emptyState('No history yet', 'Version records will appear here.')}</section>
            </div>
            <aside class="stack">
                <section class="glass-card card"><div class="card-header"><div><h2>Quick facts</h2><p>Requirement lifecycle</p></div>${icon('sparkles', 17)}</div>
                    <div class="detail-list">${detailRow('Created', esc(formatDate(requirement.created_at)))}${detailRow('Current version', `v${esc(version.version_no || 1)}`)}${detailRow('State', statusBadge(requirement.status))}</div>
                </section>
                <section class="glass-card card"><div class="card-header"><div><h2>Need to compare?</h2><p>Review exactly what changed between versions.</p></div></div><a class="btn btn-secondary" href="#/requirements/${esc(requirement.requirement_id)}/compare">${icon('activity', 15)}Compare versions</a></section>
            </aside>
        </div>${renderVersionSnapshotModal(initialVersion)}`;
}

function versionSelect(name, versions, selected) {
    return `<select class="select" id="compare-${esc(name)}" name="${esc(name)}">${versions.map((v) => `<option value="${esc(v.version_no)}" ${Number(selected) === Number(v.version_no) ? 'selected' : ''}>Version ${esc(v.version_no)}</option>`).join('')}</select>`;
}

export function renderComparison(requirement, versions, comparison, from, to) {
    const changes = comparison?.changes || [];
    const diffHtml = changes.length ? `<div class="diff-list">${changes.map((change) => `<div class="diff-row"><div class="diff-label">${esc(change.field.replaceAll('_', ' '))}</div><div class="diff-values"><div class="diff-old"><span>Before</span>${esc(change.from || '—')}</div><div class="diff-new"><span>After</span>${esc(change.to || '—')}</div></div></div>`).join('')}</div>` : emptyState('No differences found', 'These versions contain the same tracked field values.');
    const selectedFrom = comparison?.from || {};
    const selectedTo = comparison?.to || {};
    return `${pageHeading('Version history', 'Compare versions', `Review the recorded changes for “${requirement.title}”.`, button('Back to requirement', 'navigate', { style: 'quiet', attrs: `data-href="#/requirements/${esc(requirement.requirement_id)}"` }))}
        <section class="glass-card card stack-gap">
            <form class="filter-form" data-form="compare-select" data-id="${esc(requirement.requirement_id)}">
                <label class="field"><span>From version</span>${versionSelect('from', versions, from)}</label>
                <label class="field"><span>To version</span>${versionSelect('to', versions, to)}</label>
                ${button('Compare', 'compare-versions', { type: 'submit', icon: 'activity' })}
                <span class="filter-form-summary">${badge(`${esc(versions.length)} versions`, 'muted')}</span>
            </form>
            <div class="compare-grid">
                <article class="version-panel"><h3>Version ${esc(selectedFrom.version_no || from)} ${badge('Before', 'muted')}</h3>${[
                    ['Instructions', selectedFrom.instructions], ['Deadline', selectedFrom.deadline], ['Format', selectedFrom.submission_format], ['Method', selectedFrom.submission_method], ['Reason', selectedFrom.change_reason],
                ].map(([label, value]) => `<div class="detail-row"><span class="detail-label">${esc(label)}</span><span class="detail-value prose">${esc(value || '—')}</span></div>`).join('')}</article>
                <article class="version-panel"><h3>Version ${esc(selectedTo.version_no || to)} ${badge('After', 'success')}</h3>${[
                    ['Instructions', selectedTo.instructions], ['Deadline', selectedTo.deadline], ['Format', selectedTo.submission_format], ['Method', selectedTo.submission_method], ['Reason', selectedTo.change_reason],
                ].map(([label, value]) => `<div class="detail-row"><span class="detail-label">${esc(label)}</span><span class="detail-value prose">${esc(value || '—')}</span></div>`).join('')}</article>
            </div>
            <div class="subtle-separator"></div><div class="card-header"><div><h2>Changes in this comparison</h2><p>${esc(changes.length)} tracked ${changes.length === 1 ? 'field' : 'fields'} changed</p></div></div>${diffHtml}
        </section>`;
}

export function renderNotifications(notifications, unreadOnly = false) {
    const rows = notifications.map((item) => {
        const unread = !item.read_at;

        return `<article class="notice-card ${unread ? 'unread' : ''}">
            <span class="notice-icon ${unread ? 'is-new' : ''}" aria-hidden="true">${icon('bell', 18)}</span>
            <div class="notice-copy">
                <div class="notice-header">
                    <div class="notice-title-group">
                        <span class="notice-eyebrow">${unread ? 'New update' : 'Requirement update'}</span>
                        <h2 class="notice-title">${esc(item.message)}</h2>
                    </div>
                    <span class="notice-state">${item.acknowledged ? statusBadge('acknowledged') : statusBadge('needs_acknowledgment')}</span>
                </div>
                <div class="notice-footer">
                    <span class="notice-meta">${icon('calendar', 14)}<span>Version ${esc(item.version_no)} · ${esc(shortDate(item.created_at))}</span></span>
                    <a class="notice-open" href="#/notifications/${esc(item.notification_id)}">Open update ${icon('arrow', 14)}</a>
                </div>
            </div>
        </article>`;
    }).join('');
    const action = notifications.some((item) => !item.read_at) ? button('Mark all read', 'read-all', { style: 'secondary', icon: 'check' }) : '';
    return `${pageHeading('Your inbox', 'Notifications', 'Read requirement updates and acknowledge the changes that affect you.', action)}
        <section class="glass-card card notification-panel">
            <div class="notification-toolbar">
                <nav class="notification-filters" aria-label="Filter notifications">
                    <a class="${!unreadOnly ? 'active' : ''}" href="#/notifications" ${!unreadOnly ? 'aria-current="page"' : ''}>All updates</a>
                    <a class="${unreadOnly ? 'active' : ''}" href="#/notifications?unread=1" ${unreadOnly ? 'aria-current="page"' : ''}>Unread only</a>
                </nav>
                <span class="notification-summary">${notifications.length} ${notifications.length === 1 ? 'update' : 'updates'}</span>
            </div>
            ${notifications.length ? `<div class="notice-list">${rows}</div>` : emptyState(unreadOnly ? 'All caught up' : 'No notifications yet', unreadOnly ? 'You have no unread requirement updates.' : 'Updates for requirements that affect you will appear here.')}
        </section>`;
}

export function renderNotificationDetail(result, notificationId) {
    const version = result.version || {};
    const comparison = result.comparison;
    const content = comparison?.changes?.length
        ? `<div class="diff-list">${comparison.changes.map((item) => `<div class="diff-row"><div class="diff-label">${esc(item.field.replaceAll('_', ' '))}</div><div class="diff-values"><div class="diff-old"><span>Previous</span>${esc(item.from || '—')}</div><div class="diff-new"><span>Now</span>${esc(item.to || '—')}</div></div></div>`).join('')}</div>`
        : `<div class="form-note">${comparison ? 'No tracked field differences were returned for this version.' : 'This is the original publication. Review the current requirement details below.'}</div>`;
    return `${pageHeading('Notification detail', `Version ${esc(version.version_no || '')}`, 'The backend marked this notification as read when it was opened.', button('Back to notifications', 'navigate', { style: 'quiet', attrs: 'data-href="#/notifications"' }))}
        <div class="detail-grid"><section class="glass-card card stack-gap"><div class="card-header"><div><h2>What changed</h2><p>${esc(version.change_reason || 'Original publication')}</p></div>${badge(`v${version.version_no || 1}`, 'success')}</div>${content}</section>
        <aside class="glass-card card stack-gap"><div class="card-header"><div><h2>This version</h2><p>Requirement details from the notification</p></div>${icon('file', 17)}</div>
            <div class="detail-list">${detailRow('Description', esc(version.description || 'Not specified'), 'prose')}${detailRow('Instructions', esc(version.instructions || '—'), 'prose')}${detailRow('Deadline', esc(shortDate(version.deadline)))}${detailRow('Format', esc(version.submission_format || '—'))}${detailRow('Method', esc(version.submission_method || 'Not specified'))}</div>
            ${button('Acknowledge this update', 'acknowledge-notification', { icon: 'check', attrs: `data-id="${esc(notificationId)}"` })}</aside></div>`;
}

export function renderMonitoring(requirements, selectedRequirement, versions, summary, filter, selectedVersion) {
    const selectedId = selectedRequirement?.requirement_id || '';
    const reqOptions = requirements.map((req) => `<option value="${esc(req.requirement_id)}" ${String(req.requirement_id) === String(selectedId) ? 'selected' : ''}>${esc(req.title)} · ${esc(req.section?.section_code || '')}</option>`).join('');
    const versionOptions = versions.map((item) => `<option value="${esc(item.version_no)}" ${Number(item.version_no) === Number(selectedVersion) ? 'selected' : ''}>Version ${esc(item.version_no)}</option>`).join('');
    const students = (summary?.students || []).map((student) => `<tr><td><span class="table-primary">${esc(student.full_name)}</span>${student.id_number ? `<div class="table-secondary">${esc(student.id_number)}</div>` : ''}</td><td>${statusBadge(student.status)}</td><td>${esc(shortDate(student.acknowledged_at))}</td></tr>`).join('');
    const body = summary
        ? `<div class="monitor-stats"><div class="monitor-stat"><span>Affected students</span><strong>${esc(summary.total)}</strong></div><div class="monitor-stat"><span>Acknowledged</span><strong>${esc(summary.acknowledged)}</strong><div class="progress-track"><div class="progress-bar" style="width:${summary.total ? Math.round(summary.acknowledged / summary.total * 100) : 0}%"></div></div></div><div class="monitor-stat"><span>Pending</span><strong>${esc(summary.pending)}</strong></div></div>
            <div class="table-wrap"><table><thead><tr><th>Student</th><th>Status</th><th>Acknowledged at</th></tr></thead><tbody>${students || '<tr><td colspan="3">No affected students for this version.</td></tr>'}</tbody></table></div>`
        : emptyState('Choose a requirement', 'Select a requirement and version to load the acknowledgment summary.');
    return `${pageHeading('Student follow-through', 'Acknowledgment monitoring', 'Track who has confirmed each requirement update. Access is limited by your role and section.')}
        <section class="glass-card card stack-gap"><form class="filter-form" data-form="monitor-filter">
            <label class="field"><span>Requirement</span><select class="select" name="requirement_id" required>${reqOptions || '<option value="">No requirements</option>'}</select></label>
            <label class="field"><span>Version</span><select class="select" name="version_no">${versionOptions || '<option value="">—</option>'}</select></label>
            <label class="field"><span>Acknowledgment status</span><select class="select" name="status"><option value="" ${!filter ? 'selected' : ''}>Everyone</option><option value="pending" ${filter === 'pending' ? 'selected' : ''}>Pending</option><option value="acknowledged" ${filter === 'acknowledged' ? 'selected' : ''}>Acknowledged</option></select></label>
            ${button('Load report', 'monitor-filter', { type: 'submit', icon: 'filter' })}
        </form>${body}</section>`;
}

function paginationLinks(data, route, params = {}) {
    const page = Number(data.current_page || 1);
    const last = Number(data.last_page || 1);
    if (last <= 1) return '';
    const query = new URLSearchParams(params).toString();
    return `<div class="toolbar toolbar-pagination space-mt-4"><span class="muted text-small">Page ${page} of ${last} · ${esc(data.total || 0)} records</span>${page > 1 ? `<a class="btn btn-secondary btn-small" href="#${route}?${query}&page=${page - 1}">Previous</a>` : ''}${page < last ? `<a class="btn btn-secondary btn-small" href="#${route}?${query}&page=${page + 1}">Next</a>` : ''}</div>`;
}

export function renderUsers(data, roleFilter = '', search = '', showCreate = false, nextIdNumber = '') {
    const rows = (data.data || []).map((user) => {
        const formId = `user-update-${user.user_id}`;
        return `<tr><td><form id="${esc(formId)}" data-form="update-user" data-id="${esc(user.user_id)}"></form><div class="user-edit-fields">
            <label class="user-edit-field"><span>Full name</span><input class="input" form="${esc(formId)}" name="full_name" value="${esc(user.full_name)}" aria-label="Full name for ${esc(user.full_name)}" required></label>
            <label class="user-edit-field"><span>Email</span><input class="input" form="${esc(formId)}" name="email" type="email" value="${esc(user.email || '')}" aria-label="Email for ${esc(user.full_name)}" required></label>
        </div></td>
        <td class="mono">${esc(user.id_number)}</td><td><select class="select" name="role" form="${esc(formId)}" aria-label="Role for ${esc(user.full_name)}">${['student', 'class_representative', 'instructor', 'coordinator', 'administrator'].map((role) => `<option value="${role}" ${user.role === role ? 'selected' : ''}>${esc(roleLabel(role))}</option>`).join('')}</select></td>
        <td><select class="select user-status-select" name="is_active" form="${esc(formId)}" aria-label="Account status for ${esc(user.full_name)}" required><option value="true" ${user.is_active ? 'selected' : ''}>Active</option><option value="false" ${user.is_active ? '' : 'selected'}>Deactivated</option></select></td><td><input class="input password-reset" form="${esc(formId)}" name="password" type="password" minlength="8" autocomplete="new-password" placeholder="Optional reset" aria-label="Optional new password"></td><td><button class="btn btn-primary btn-small user-save-button" type="submit" form="${esc(formId)}" aria-haspopup="dialog">${icon('check', 13)}Save</button></td></tr>`;
    }).join('');
    const createForm = `<div class="modal fade" id="create-user-modal" tabindex="-1" aria-labelledby="create-user-modal-title" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable account-create-modal-dialog">
            <div class="modal-content account-create-modal">
                <div class="modal-header">
                    <div><h2 class="modal-title" id="create-user-modal-title">Create account</h2><p class="mb-0">New accounts are created active. IDs are assigned by year and sequence. Password minimum is 8 characters.</p></div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form data-form="create-user">
                    <div class="modal-body"><div class="form-grid">
                        <div class="field"><label for="create-user-id">Institution ID</label><input class="input" id="create-user-id" name="id_number" value="${esc(nextIdNumber)}" maxlength="30" autocomplete="off" aria-describedby="create-user-id-help" readonly required><small id="create-user-id-help" class="muted text-small">Generated automatically (for example, 24-00426).</small></div>
                        <div class="field"><label for="create-user-name">Full name</label><input class="input" id="create-user-name" name="full_name" maxlength="255" autocomplete="name" required></div>
                        <div class="field"><label for="create-user-email">Email</label><input class="input" id="create-user-email" name="email" type="email" autocomplete="email" required></div>
                        <div class="field"><label for="create-user-password">Temporary password</label><input class="input" id="create-user-password" name="password" type="password" minlength="8" autocomplete="new-password" required></div>
                        <div class="field"><label for="create-user-role">Role</label><select class="select" id="create-user-role" name="role" required>${['student', 'class_representative', 'instructor', 'coordinator', 'administrator'].map((item) => `<option value="${item}">${esc(roleLabel(item))}</option>`).join('')}</select></div>
                    </div></div>
                    <div class="modal-footer">
                        <button class="btn btn-primary" type="submit">${icon('plus', 15)}<span>Create account</span></button>
                        <button class="btn btn-quiet" type="button" data-bs-dismiss="modal">Cancel</button>
                    </div>
                </form>
            </div>
        </div>
    </div>`;
    const addUserButton = showCreate
        ? button('Back to users', 'navigate', { style: 'secondary', icon: 'arrow', attrs: 'data-href="#/users"' })
        : `<button class="btn btn-primary" type="button" data-bs-toggle="modal" data-bs-target="#create-user-modal">${icon('plus', 15)}<span>Add user</span></button>`;
    return `${pageHeading('Administration', 'User management', 'Create accounts, update contact details and roles, reset passwords, or disable access.', addUserButton)}
        ${createForm}<section class="glass-card card"><form class="filter-form" data-form="user-filter">
        <label class="field"><span>Search accounts</span><input class="input" name="search" value="${esc(search)}" placeholder="Search name or ID"></label>
        <label class="field"><span>Role</span><select class="select" name="role"><option value="">All roles</option>${['student', 'class_representative', 'instructor', 'coordinator', 'administrator'].map((item) => `<option value="${item}" ${roleFilter === item ? 'selected' : ''}>${esc(roleLabel(item))}</option>`).join('')}</select></label>
        ${button('Filter', 'user-filter', { type: 'submit', icon: 'filter' })}<span class="filter-form-summary muted text-small">${esc(data.total || 0)} accounts</span>
        </form>
        <div class="table-wrap"><table><thead><tr><th>Account</th><th>ID</th><th>Role</th><th>Access</th><th>Password reset</th><th></th></tr></thead><tbody>${rows || '<tr><td colspan="6">No users match these filters.</td></tr>'}</tbody></table></div>${paginationLinks(data, '/users', { search, role: roleFilter })}</section>`;
}

function renderSectionCreateModal(instructors) {
    return `<div class="modal fade" id="create-section-modal" tabindex="-1" aria-labelledby="create-section-modal-title" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable section-create-modal-dialog">
            <div class="modal-content section-create-modal">
                <div class="modal-header">
                    <div><h2 class="modal-title" id="create-section-modal-title">Create a section</h2><p class="mb-0">Assign an instructor and establish a section for a term.</p></div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form data-form="create-section">
                    <div class="modal-body">
                        <section class="form-section">
                            ${formSectionHeading('Section details', 'Add the course information and assign the instructor responsible for this section.', 'layers')}
                            <div class="form-grid">
                                <div class="field"><label for="section-code">Section code</label><input class="input" id="section-code" name="section_code" maxlength="50" placeholder="e.g. BSCS-3A" required></div>
                                <div class="field"><label for="section-subject">Subject title</label><input class="input" id="section-subject" name="subject_title" maxlength="255" required></div>
                                <div class="field"><label for="section-term">Term</label><input class="input" id="section-term" name="term" maxlength="50" placeholder="e.g. 1st Sem 2026-2027" required></div>
                                <div class="field"><label for="section-instructor">Instructor</label><select class="select" id="section-instructor" name="instructor_id" required><option value="">Select instructor</option>${instructors.map((user) => `<option value="${esc(user.user_id)}">${esc(user.full_name)} · ${esc(user.id_number)}</option>`).join('')}</select></div>
                            </div>
                        </section>
                    </div>
                    <div class="modal-footer section-create-modal-footer">
                        <p class="form-footnote">Section codes and terms help students and instructors find the right course workspace.</p>
                        <div class="form-actions"><button class="btn btn-quiet" type="button" data-bs-dismiss="modal">Cancel</button>${button('Create section', 'create-section', { type: 'submit', icon: 'plus' })}</div>
                    </div>
                </form>
            </div>
        </div>
    </div>`;
}

function renderSectionEditModal(section, instructors) {
    return `<div class="modal fade" id="edit-section-modal" tabindex="-1" aria-labelledby="edit-section-modal-title" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable section-edit-modal-dialog">
            <div class="modal-content section-edit-modal">
                <div class="modal-header">
                    <div class="form-section-heading">
                        <span class="form-section-icon">${icon('layers', 16)}</span>
                        <div><h2 id="edit-section-modal-title">Section details</h2><p>Section ID ${esc(section.section_id)} · ${esc(section.instructor?.full_name || 'No instructor assigned')}</p></div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form data-form="update-section" data-id="${esc(section.section_id)}">
                    <div class="modal-body">
                        <div class="form-grid">
                            <div class="field"><label for="edit-section-code">Section code</label><input class="input" id="edit-section-code" name="section_code" value="${esc(section.section_code)}" required></div>
                            <div class="field"><label for="edit-section-subject">Subject title</label><input class="input" id="edit-section-subject" name="subject_title" value="${esc(section.subject_title)}" required></div>
                            <div class="field"><label for="edit-section-term">Term</label><input class="input" id="edit-section-term" name="term" value="${esc(section.term)}" required></div>
                            <div class="field"><label for="edit-section-instructor">Instructor</label><select class="select" id="edit-section-instructor" name="instructor_id" required>${instructors.map((user) => `<option value="${esc(user.user_id)}" ${String(user.user_id) === String(section.instructor_id) ? 'selected' : ''}>${esc(user.full_name)} · ${esc(user.id_number)}</option>`).join('')}</select></div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <p class="form-footnote">Changes apply to this section and its future requirement targeting.</p>
                        <div class="form-actions"><button class="btn btn-quiet" type="button" data-bs-dismiss="modal">Cancel</button>${button('Save section', 'update-section', { type: 'submit', icon: 'check' })}</div>
                    </div>
                </form>
            </div>
        </div>
    </div>`;
}

export function renderSections(sections, section = null, instructors = []) {
    if (!section || section === 'new') {
        const rows = sections.map((item) => `<tr><td><a class="table-primary inline-link" href="#/sections/${esc(item.section_id)}">${esc(item.section_code)}</a><div class="table-secondary">${esc(item.subject_title)}</div></td><td>${esc(item.term)}</td><td>${esc(item.instructor?.full_name || '—')}</td><td>${esc(item.students_count ?? 0)}</td><td>${esc(item.groups_count ?? 0)}</td><td><a class="btn btn-secondary btn-small" href="#/sections/${esc(item.section_id)}">Manage</a></td></tr>`).join('');
        return `${pageHeading('Administration', 'Sections & groups', 'Organize course sections and their student groups.', button('Create section', 'navigate', { icon: 'plus', attrs: 'data-href="#/sections/new"' }))}
            ${renderSectionCreateModal(instructors)}
            <section class="glass-card card"><div class="table-wrap"><table><thead><tr><th>Section</th><th>Term</th><th>Instructor</th><th>Students</th><th>Groups</th><th></th></tr></thead><tbody>${rows || '<tr><td colspan="6">No sections have been created.</td></tr>'}</tbody></table></div></section>`;
    }

    const sectionMembers = (section.students || []).map((student) => `<tr><td>${esc(student.full_name)}</td><td class="mono">${esc(student.id_number)}</td><td><button class="btn btn-danger btn-small" data-action="remove-section-member" data-section="${esc(section.section_id)}" data-student="${esc(student.user_id)}">Remove</button></td></tr>`).join('');
    const groups = (section.groups || []).map((group) => `<article class="glass-card card group-card"><div class="card-header"><div><h3>${esc(group.group_name)}</h3><p>${esc(group.students?.length || 0)} students · ID ${esc(group.group_id)}</p></div><span class="badge">Group ${esc(group.group_id)}</span></div>
        <div class="table-wrap"><table><thead><tr><th>Student</th><th>ID</th><th></th></tr></thead><tbody>${(group.students || []).map((student) => `<tr><td>${esc(student.full_name)}</td><td class="mono">${esc(student.id_number)}</td><td><button class="btn btn-danger btn-small" data-action="remove-group-member" data-section="${esc(section.section_id)}" data-group="${esc(group.group_id)}" data-student="${esc(student.user_id)}">Remove</button></td></tr>`).join('') || '<tr><td colspan="3">No students in this group.</td></tr>'}</tbody></table></div>
        <form class="inline-entry-form" data-form="add-group-members" data-section="${esc(section.section_id)}" data-group="${esc(group.group_id)}">
            <div class="inline-entry-copy"><label for="group-members-${esc(group.group_id)}">Add students to this group</label><p>Enter institution IDs for students already in this section.</p></div>
            <div class="inline-entry-controls"><input class="input" id="group-members-${esc(group.group_id)}" name="student_ids" placeholder="e.g. 24-00426, STU001" required><button class="btn btn-secondary btn-small" type="submit">${icon('plus', 13)}Add members</button></div>
        </form>
        </article>`).join('');
    const sectionActions = `<div class="toolbar">${button('Back to sections', 'navigate', { style: 'quiet', attrs: 'data-href="#/sections"' })}<button class="btn btn-primary" type="button" data-bs-toggle="modal" data-bs-target="#edit-section-modal" aria-haspopup="dialog">${icon('layers', 15)}<span>Edit section</span></button></div>`;
    return `${pageHeading('Section management', section.section_code, `${section.subject_title} · ${section.term}`, sectionActions)}
        ${renderSectionEditModal(section, instructors)}
        <div class="stack">
            <section class="glass-card card"><div class="card-header"><div><h2>Section members</h2><p>Only student and class representative accounts can be members.</p></div>${badge(`${section.students?.length || 0} members`)}</div>
                <form class="inline-entry-form" data-form="add-section-members" data-id="${esc(section.section_id)}">
                    <div class="inline-entry-copy"><label for="section-members-${esc(section.section_id)}">Add students to this section</label><p>Enter student institution IDs separated by commas.</p></div>
                    <div class="inline-entry-controls"><input class="input" id="section-members-${esc(section.section_id)}" name="student_ids" placeholder="e.g. 24-00426, STU001" required><button class="btn btn-secondary btn-small" type="submit">${icon('plus', 13)}Add members</button></div>
                </form>
                <div class="table-wrap"><table><thead><tr><th>Student</th><th>ID</th><th></th></tr></thead><tbody>${sectionMembers || '<tr><td colspan="3">No members.</td></tr>'}</tbody></table></div>
            </section>
            <section class="glass-card card"><div class="card-header"><div><h2>Groups</h2><p>Groups are specific to this section; IDs can be used when targeting updates.</p></div>${badge(`${section.groups?.length || 0} groups`)}</div>
                <form class="inline-entry-form" data-form="create-group" data-id="${esc(section.section_id)}">
                    <div class="inline-entry-copy"><label for="new-group-name">Group name</label><p>Create a group to target a subset of this section.</p></div>
                    <div class="inline-entry-controls"><input class="input" id="new-group-name" name="group_name" maxlength="100" placeholder="e.g. Group A" required><button class="btn btn-secondary btn-small" type="submit">${icon('plus', 13)}Create group</button></div>
                </form>
                <div class="stack-gap space-mt-4">${groups || emptyState('No groups yet', 'Create a group to organize section members.')}</div>
            </section>
        </div>`;
}

function renderAuditDetailModal() {
    return `<div class="modal fade" id="audit-detail-modal" tabindex="-1" aria-labelledby="audit-detail-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable audit-detail-modal-dialog">
            <div class="modal-content audit-detail-modal">
                <div class="modal-header">
                    <div><div class="eyebrow">System oversight</div><h2 class="modal-title" id="audit-detail-title">Audit event details</h2></div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <dl class="audit-detail-summary">
                        <div><dt>Action</dt><dd id="audit-detail-action">—</dd></div>
                        <div><dt>When</dt><dd id="audit-detail-created-at">—</dd></div>
                        <div><dt>Performed by</dt><dd><span id="audit-detail-actor">—</span><small id="audit-detail-role"></small></dd></div>
                        <div><dt>Entity</dt><dd><span id="audit-detail-entity">—</span><small id="audit-detail-entity-id"></small></dd></div>
                    </dl>
                    <section class="audit-detail-record"><h3>Recorded information</h3><div id="audit-detail-content"></div></section>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-quiet" data-bs-dismiss="modal">Close</button></div>
            </div>
        </div>
    </div>`;
}

export function renderAuditLogs(data, entityType = '', entityId = '') {
    const rows = (data.data || []).map((log) => `<tr><td>${esc(shortDate(log.created_at))}</td><td><span class="table-primary">${esc(log.action)}</span></td><td>${esc(log.user?.full_name || 'System')}<div class="table-secondary">${esc(log.user?.role || '')}</div></td><td>${esc(log.entity_type || '—')}</td><td class="mono">${esc(log.entity_id ?? '—')}</td><td><button class="btn btn-secondary btn-small audit-detail-button" type="button" data-action="view-audit-details" data-log-action="${esc(log.action)}" data-log-created-at="${esc(shortDate(log.created_at))}" data-log-actor="${esc(log.user?.full_name || 'System')}" data-log-role="${esc(log.user?.role || '')}" data-log-entity="${esc(log.entity_type || '—')}" data-log-entity-id="${esc(log.entity_id ?? '—')}" data-details="${esc(JSON.stringify(log.details ?? {}))}" aria-haspopup="dialog">${icon('file', 13)}<span>Details</span></button></td></tr>`).join('');
    return `${pageHeading('System oversight', 'Audit logs', 'Review recorded administrative and requirement activity.')}
        <section class="glass-card card"><form class="filter-form" data-form="audit-filter">
        <label class="field"><span>Entity type</span><input class="input" name="entity_type" value="${esc(entityType)}" placeholder="e.g. requirement"></label>
        <label class="field"><span>Entity ID</span><input class="input" name="entity_id" type="number" min="1" value="${esc(entityId)}" placeholder="e.g. 42"></label>
        ${button('Filter logs', 'audit-filter', { type: 'submit', icon: 'filter' })}
        </form>
        <div class="table-wrap"><table><thead><tr><th>When</th><th>Action</th><th>By</th><th>Entity</th><th>Entity ID</th><th>Details</th></tr></thead><tbody>${rows || '<tr><td colspan="6">No audit records match the selected filters.</td></tr>'}</tbody></table></div>${paginationLinks(data, '/audit', { entity_type: entityType, entity_id: entityId })}</section>
        ${renderAuditDetailModal()}`;
}

function renderPasswordChangeModal(user) {
    return `<div class="modal fade" id="change-password-modal" tabindex="-1" aria-labelledby="change-password-modal-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable password-change-modal-dialog">
            <div class="modal-content password-change-modal">
                <div class="modal-header">
                    <div><h2 class="modal-title" id="change-password-modal-title">Change password</h2><p class="mb-0">Verify your current password before setting a new one.</p></div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form data-form="change-password" autocomplete="on">
                    <div class="modal-body">
                        <input class="visually-hidden" type="text" name="username" autocomplete="username" value="${esc(user.id_number)}" tabindex="-1" aria-hidden="true">
                        <div class="form-grid">
                            <div class="field"><label for="profile-current-password">Current password</label><input class="input" id="profile-current-password" name="current_password" type="password" autocomplete="current-password" required></div>
                            <div class="field"><label for="profile-new-password">New password</label><input class="input" id="profile-new-password" name="new_password" type="password" minlength="8" autocomplete="new-password" required></div>
                            <div class="field"><label for="profile-confirm-password">Confirm new password</label><input class="input" id="profile-confirm-password" name="new_password_confirmation" type="password" minlength="8" autocomplete="new-password" required></div>
                        </div>
                        <div class="form-error" role="alert" aria-live="assertive"></div>
                        <div class="form-note">Changing your password signs out all active sessions. You will need to sign in again with your new password. If you forgot your current password or need other account changes, contact an administrator.</div>
                    </div>
                    <div class="modal-footer">
                        <button class="btn btn-quiet" type="button" data-bs-dismiss="modal">Cancel</button>
                        ${button('Change password', 'change-password', { type: 'submit', icon: 'check' })}
                    </div>
                </form>
            </div>
        </div>
    </div>`;
}

export function renderProfile(user) {
    const changePasswordButton = `<button class="btn btn-primary" type="button" data-bs-toggle="modal" data-bs-target="#change-password-modal" aria-haspopup="dialog">${icon('shield', 15)}<span>Change password</span></button>`;
    return `${pageHeading('Account', 'My profile', 'Your current RequirementPulse account and role.', changePasswordButton)}
        <section class="glass-card card"><div class="profile-header"><span class="avatar avatar-large">${esc(initials(user.full_name))}</span><div><h2>${esc(user.full_name)}</h2><p>${esc(roleLabel(user.role))}</p></div></div>
        <div class="detail-list space-mt-6">${[
            ['Institution ID', user.id_number], ['Email', user.email], ['Role', roleLabel(user.role)], ['Account ID', user.user_id],
        ].map(([label, value]) => `<div class="detail-row"><span class="detail-label">${esc(label)}</span><span class="detail-value">${esc(value || '—')}</span></div>`).join('')}</div></section>
        ${renderPasswordChangeModal(user)}`;
}

export function renderError(message, retry = true) {
    return `${pageHeading('Workspace', 'Could not load this view', 'The request failed; your account and data have not been changed.')}
        <section class="glass-card card">${emptyState('Please try again', message, retry ? button('Retry', 'retry', { icon: 'activity' }) : '')}</section>`;
}
