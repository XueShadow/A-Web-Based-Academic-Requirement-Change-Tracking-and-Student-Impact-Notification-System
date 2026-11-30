const ICONS = {
    activity: '<path d="M3 12h4l3-8 4 16 3-8h4"/>',
    arrow: '<path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>',
    bell: '<path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/><path d="M10 21h4"/>',
    calendar: '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/>',
    check: '<path d="m5 12 4 4L19 6"/>',
    chevron: '<path d="m9 18 6-6-6-6"/>',
    clock: '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
    close: '<path d="m18 6-12 12M6 6l12 12"/>',
    file: '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M8 13h8M8 17h8"/>',
    filter: '<path d="M4 5h16M7 12h10M10 19h4"/>',
    grid: '<rect x="3" y="3" width="8" height="8" rx="2"/><rect x="13" y="3" width="8" height="5" rx="2"/><rect x="13" y="10" width="8" height="11" rx="2"/><rect x="3" y="13" width="8" height="8" rx="2"/>',
    layers: '<path d="m12 3 9 5-9 5-9-5 9-5Z"/><path d="m3 12 9 5 9-5M3 16l9 5 9-5"/>',
    logout: '<path d="M10 17l5-5-5-5M15 12H3"/><path d="M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6"/>',
    menu: '<path d="M4 6h16M4 12h16M4 18h16"/>',
    plus: '<path d="M12 5v14M5 12h14"/>',
    search: '<circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>',
    shield: '<path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11Z"/><path d="m9 12 2 2 4-4"/>',
    sparkles: '<path d="m12 3 1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8L12 3Z"/><path d="m19 14 1 2.5 2.5 1-2.5 1L19 21l-1-2.5-2.5-1 2.5-1L19 14Z"/>',
    users: '<path d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="10" cy="7" r="4"/><path d="M20 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>',
    user: '<circle cx="12" cy="8" r="4"/><path d="M5 21a7 7 0 0 1 14 0"/>',
    warning: '<path d="m10.3 3.9-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.7-3.1l-8-14a2 2 0 0 0-3.4 0Z"/><path d="M12 9v4m0 4h.01"/>',
};

export function esc(value) {
    return String(value ?? '').replace(/[&<>"']/g, (char) => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#39;',
    })[char]);
}

export function icon(name, size = 18) {
    const content = ICONS[name] || ICONS.file;
    return `<svg class="icon" width="${size}" height="${size}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${content}</svg>`;
}

export function roleLabel(role) {
    return ({
        administrator: 'Administrator',
        coordinator: 'Department coordinator',
        instructor: 'Instructor',
        class_representative: 'Class representative',
        student: 'Student',
    })[role] || 'Member';
}

export function initials(name) {
    return String(name || 'User')
        .trim()
        .split(/\s+/)
        .slice(0, 2)
        .map((part) => part.charAt(0))
        .join('')
        .toUpperCase();
}

export function formatDate(value, options = {}) {
    if (!value) return '—';
    const date = new Date(value);
    if (Number.isNaN(date.getTime())) return esc(value);
    return new Intl.DateTimeFormat(undefined, {
        month: 'short',
        day: 'numeric',
        year: 'numeric',
        ...(options.time ? { hour: 'numeric', minute: '2-digit' } : {}),
    }).format(date);
}

export function shortDate(value) {
    return formatDate(value, { time: true });
}

export function badge(text, variant = 'muted') {
    return `<span class="badge badge-${esc(variant)}">${esc(text)}</span>`;
}

export function statusBadge(status) {
    const values = {
        published: ['Published', 'success'],
        archived: ['Archived', 'muted'],
        draft: ['Draft', 'warning'],
        acknowledged: ['Acknowledged', 'success'],
        needs_acknowledgment: ['Needs acknowledgment', 'warning'],
        not_affected: ['Not affected', 'muted'],
        pending: ['Pending', 'warning'],
        active: ['Active', 'success'],
        inactive: ['Inactive', 'danger'],
    };
    const [label, variant] = values[status] || [String(status || 'Unknown').replaceAll('_', ' '), 'muted'];
    return badge(label, variant);
}

export function button(label, action, options = {}) {
    const style = options.style || 'primary';
    const iconHtml = options.icon ? icon(options.icon, 15) : '';
    const attrs = options.attrs || '';
    return `<button type="${options.type || 'button'}" class="btn btn-${esc(style)} ${options.small ? 'btn-small' : ''} ${options.className || ''}" data-action="${esc(action)}" ${attrs}>${iconHtml}<span>${esc(label)}</span></button>`;
}

export function emptyState(title, message, action = '') {
    return `<div class="empty-state"><span class="empty-icon">${icon('layers', 21)}</span><h3>${esc(title)}</h3><p>${esc(message)}</p>${action}</div>`;
}

export function pageHeading(eyebrow, title, description, action = '') {
    return `<header class="page-heading page-title-box"><div><div class="eyebrow">${esc(eyebrow)}</div><h1>${esc(title)}</h1><p>${esc(description)}</p></div>${action}</header>`;
}

export function statCard(label, value, note, iconName) {
    return `<article class="stat-card"><div class="stat-top"><span class="stat-label">${esc(label)}</span><span class="stat-icon">${icon(iconName, 16)}</span></div><div class="stat-value">${esc(value ?? '—')}</div><div class="stat-foot">${esc(note || '')}</div></article>`;
}

export function setLoading(buttonElement, loading, label = 'Working…') {
    if (!buttonElement) return;
    if (loading) {
        buttonElement.dataset.originalText = buttonElement.innerHTML;
        buttonElement.disabled = true;
        buttonElement.innerHTML = `${icon('activity', 15)}<span>${esc(label)}</span>`;
    } else {
        buttonElement.disabled = false;
        if (buttonElement.dataset.originalText) {
            buttonElement.innerHTML = buttonElement.dataset.originalText;
            delete buttonElement.dataset.originalText;
        }
    }
}
