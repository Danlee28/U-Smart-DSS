<style>
    .admission-status-chart-card{overflow:hidden}
    .application-chart-scroll{width:100%;overflow-x:auto;padding:2px 0}
    .application-chart{display:block;width:100%;min-width:650px;height:auto;max-height:340px}
    .chart-gridline{stroke:#e5eee6;stroke-width:1;stroke-dasharray:3 5}
    .chart-axis{stroke:#bacdbd;stroke-width:1.2}
    .chart-axis-label{font:11px system-ui,sans-serif;fill:#718276}
    .chart-category{font:11px system-ui,sans-serif;fill:#34483a}
    .chart-bar-value{font:700 12px system-ui,sans-serif;fill:#193a24}
    .application-chart-bar{text-decoration:none;cursor:pointer}
    .chart-bar-shape{transition:filter .15s,transform .15s;transform-box:fill-box;transform-origin:center bottom}
    .application-chart-bar:hover .chart-bar-shape,.application-chart-bar:focus .chart-bar-shape{filter:brightness(.9);transform:scaleY(1.04)}
    .dss-notification[data-dashboard-target],.dss-insight[data-dashboard-target]{cursor:pointer;transition:transform .15s,box-shadow .15s}
    .dss-notification[data-dashboard-target]:hover,.dss-insight[data-dashboard-target]:hover{transform:translateY(-1px);box-shadow:0 4px 12px #14532d12}
    .dss-notification[data-dashboard-target]:focus-visible,.dss-insight[data-dashboard-target]:focus-visible{outline:3px solid #22c55e88;outline-offset:2px}
    @media(max-width:700px){.application-chart{min-width:650px}.admission-status-chart-card .records-heading{gap:6px}}
</style>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const sidebar = document.querySelector('.admission-sidebar');
    const menuButton = document.querySelector('.admission-mobile-menu');
    menuButton?.addEventListener('click', () => {
        const isOpen = sidebar.classList.toggle('is-open');
        menuButton.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    });
    sidebar?.querySelectorAll('.admission-sidebar-nav a[href^="#"]').forEach(link => link.addEventListener('click', () => {
        sidebar.classList.remove('is-open');
        menuButton?.setAttribute('aria-expanded', 'false');
    }));
    const dashboardTarget = key => `/dashboard?focus=${encodeURIComponent(key)}#applicant-records`;
    const notificationTargets = [
        [/document/i, 'documents'], [/permit/i, 'permits'], [/incomplete|application progress/i, 'incomplete']
    ];
    const insightTargets = [
        [/document/i, 'documents'], [/permit/i, 'permits'], [/application progress/i, 'incomplete']
    ];
    const makeClickable = (element, target) => {
        if (!target) return;
        element.dataset.dashboardTarget = target;
        element.tabIndex = 0;
        element.setAttribute('role', 'link');
        element.addEventListener('click', event => {
            if (event.target.closest('a,button,form,input,select,textarea')) return;
            window.location.href = dashboardTarget(target);
        });
        element.addEventListener('keydown', event => {
            if (event.target !== element || !['Enter',' '].includes(event.key)) return;
            event.preventDefault(); window.location.href = dashboardTarget(target);
        });
    };
    document.querySelectorAll('.dss-notification').forEach(card => {
        const title = card.querySelector('b')?.textContent || '';
        makeClickable(card, notificationTargets.find(([pattern]) => pattern.test(title))?.[1]);
    });
    document.querySelectorAll('.dss-insight').forEach(card => {
        const title = card.querySelector('h3')?.textContent || '';
        makeClickable(card, insightTargets.find(([pattern]) => pattern.test(title))?.[1]);
    });

    const search = document.getElementById('applicant-search');
    const filter = document.getElementById('applicant-filter');
    const rows = [...document.querySelectorAll('.applicant-row')];
    if (!search || !filter || !rows.length) return;
    const statusFor = row => {
        const workflowStatus = row.querySelector('.workflow-summary-tags .pill:nth-child(2)')?.textContent?.replace(/^Admission:\s*/i, '').trim();
        return workflowStatus || row.cells?.[4]?.querySelector('.pill')?.textContent?.trim() || '';
    };
    const applyDashboardFilter = () => {
        const query = search.value.toLowerCase().trim();
        const choice = filter.value;
        let visibleCount = 0;
        rows.forEach(row => {
            const textMatches = (row.dataset.search || row.textContent).toLowerCase().includes(query);
            const statusMatches = !choice.startsWith('status:') || statusFor(row).toLowerCase() === choice.slice(7).toLowerCase();
            const taskMatches = choice.startsWith('status:') || choice === 'all' ||
                (choice === 'documents' && row.dataset.needsDoc === 'yes') ||
                (choice === 'permits' && row.dataset.needsPermit === 'yes') ||
                (choice === 'incomplete' && row.dataset.incomplete === 'yes') ||
                (choice === 'ready' && row.dataset.ready === 'yes') ||
                (choice === 'enrollment' && row.dataset.enrollmentPending === 'yes') ||
                (choice === 'section' && row.dataset.missingSection === 'yes');
            row.style.display = textMatches && statusMatches && taskMatches ? '' : 'none';
            if (row.style.display !== 'none') visibleCount++;
        });
        const empty = document.getElementById('applicants-empty');
        if (empty) empty.style.display = visibleCount ? 'none' : '';
        const count = document.getElementById('applicant-count');
        if (count) count.textContent = `Showing ${visibleCount} of ${rows.length} applicants`;
    };
    search.addEventListener('input', applyDashboardFilter);
    filter.addEventListener('change', applyDashboardFilter);
    const params = new URLSearchParams(window.location.search);
    if (params.has('status')) {
        const status = params.get('status');
        const optionValue = `status:${status}`;
        if (![...filter.options].some(option => option.value === optionValue)) filter.add(new Option(`Status: ${status}`, optionValue));
        filter.value = optionValue;
    } else if (params.has('focus')) filter.value = params.get('focus');
    window.setTimeout(applyDashboardFilter, 0);
});
</script>
