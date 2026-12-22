<div class="guided-tour" id="guided-tour" hidden data-variant="{{ $tourVariant ?? 'tenant' }}" data-autostart="{{ (int) auth()->user()->tour_completed_version < 1 ? 'true' : 'false' }}" data-complete-url="{{ route('onboarding.complete') }}" data-version="1" role="dialog" aria-modal="true" aria-labelledby="tour-title" aria-describedby="tour-description">
    <div class="guided-tour-backdrop" data-tour-close></div>
    <section class="guided-tour-card" role="document">
        <div class="guided-tour-kicker"><span>QcomOS QUICK TOUR</span><span id="tour-progress">Step 1 of 1</span></div>
        <h2 id="tour-title">Welcome to QcomOS</h2>
        <p id="tour-description"></p>
        <div class="guided-tour-progress"><span id="tour-progress-bar"></span></div>
        <div class="guided-tour-actions">
            <button class="btn sm" id="tour-skip" type="button">Skip tour</button>
            <div class="guided-tour-actions-right">
                <button class="btn sm" id="tour-back" type="button">Back</button>
                <button class="btn sm primary" id="tour-next" type="button">Next</button>
                <button class="btn sm primary" id="tour-finish" type="button" hidden>Finish tour</button>
            </div>
        </div>
    </section>
</div>
<script>
(() => {
    const root = document.getElementById('guided-tour');
    if (!root) return;
    const title = document.getElementById('tour-title');
    const description = document.getElementById('tour-description');
    const progress = document.getElementById('tour-progress');
    const progressBar = document.getElementById('tour-progress-bar');
    const back = document.getElementById('tour-back');
    const next = document.getElementById('tour-next');
    const finish = document.getElementById('tour-finish');
    const variant = root.dataset.variant;
    let steps = [];
    let index = 0;
    let previousFocus = null;

    const tenantSteps = [
        { selector: '[data-tour="product-switcher"]', title: 'Switch products', text: 'Use this selector to move between the products included in your organization’s plan.' },
        { selector: '[data-tour="sales-import"]', title: 'Import your sales', text: 'Upload your sales CSV here. Use the template and refresh only the dates in your file to keep the saved history tidy.' },
        { selector: '[data-tour="inventory-import"]', title: 'Save inventory snapshots', text: 'Upload inventory CSV snapshots here. Saved inventory can be reviewed later and is used for WhatsApp inventory answers.' },
        { selector: '[data-tour="whatsapp-setup"]', title: 'Connect WhatsApp', text: 'Configure Meta WhatsApp Cloud API, an approved template, and opted-in team members here. Inbound questions are limited to selected team members.' },
        { selector: '[data-tour="team-invite"]', title: 'Manage your team', text: 'Add teammates and assign only the access they need. Add their country-coded phone number in Team settings before selecting them for WhatsApp.' },
        { selector: '[data-tour="team-link"]', title: 'Team access', text: 'Review team members and roles here. Organization admins can manage membership and WhatsApp recipients.' },
        { selector: '[data-tour="settings-link"]', title: 'Organization settings', text: 'Manage organization details, connections, billing, and WhatsApp setup from Settings.' },
        { selector: '[data-tour="support-link"]', title: 'Get support', text: 'Open a support ticket if you need help with setup, billing, or a product workflow.' }
    ];
    const platformSteps = [
        { selector: '[data-tour="clients-nav"]', title: 'Client administration', text: 'Manage organization lifecycle, plans, workspaces, users, invoices, and support access from Clients.' },
        { selector: '[data-tour="operations-nav"]', title: 'Platform operations', text: 'Review support, announcements, scheduled jobs, webhook health, and feature flags in Operations.' },
        { selector: '[data-tour="audit-nav"]', title: 'Governance and audit', text: 'Use the audit log to review privileged activity and platform changes.' }
    ];

    function buildSteps() {
        const pageTitle = document.querySelector('.topbar h1')?.textContent?.trim() || 'this workspace';
        const stepsForRole = variant === 'superadmin' ? platformSteps : tenantSteps;
        const result = [
            { selector: null, title: 'Welcome to QcomOS', text: 'This short tour shows the main areas of your workspace. Use Back and Next to move through it, or skip and reopen it any time.' },
            { selector: '[data-tour="workspace-content"]', title: pageTitle, text: 'This is your current work area. Use the page heading and navigation to understand which QcomOS workspace you are viewing.' },
            ...(variant === 'superadmin' ? [] : [{ selector: '[data-tour="products-link"]', title: 'Your products', text: 'Open All products to see the modules available to your organization and choose where to work.' }]),
            ...stepsForRole,
            { selector: '[data-tour="help-button"]', title: 'Replay this tour', text: 'That is the tour. Use the Guided tour button whenever you want to review the steps again.' }
        ];
        return result.filter(step => !step.selector || document.querySelector(step.selector));
    }

    function showStep() {
        const step = steps[index];
        if (!step) return;
        document.querySelectorAll('.tour-highlight').forEach(el => el.classList.remove('tour-highlight'));
        title.textContent = step.title;
        description.textContent = step.text;
        progress.textContent = `Step ${index + 1} of ${steps.length}`;
        progressBar.style.width = `${((index + 1) / steps.length) * 100}%`;
        back.disabled = index === 0;
        next.hidden = index === steps.length - 1;
        finish.hidden = index !== steps.length - 1;
        if (step.selector) {
            const target = document.querySelector(step.selector);
            target?.scrollIntoView({ behavior: 'smooth', block: 'center', inline: 'nearest' });
            target?.classList.add('tour-highlight');
        }
    }

    async function closeTour() {
        root.hidden = true;
        document.querySelectorAll('.tour-highlight').forEach(el => el.classList.remove('tour-highlight'));
        const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
        try {
            await fetch(root.dataset.completeUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf || '' },
                body: JSON.stringify({ version: Number(root.dataset.version) })
            });
        } catch (error) {
            // The tour stays dismissed for this page view if the network is unavailable.
        }
        previousFocus?.focus?.();
    }

    function openTour() {
        previousFocus = document.activeElement;
        steps = buildSteps();
        index = 0;
        root.hidden = false;
        showStep();
        next.focus();
    }

    next.addEventListener('click', () => { if (index < steps.length - 1) { index++; showStep(); } });
    back.addEventListener('click', () => { if (index > 0) { index--; showStep(); } });
    finish.addEventListener('click', closeTour);
    document.getElementById('tour-skip').addEventListener('click', closeTour);
    root.querySelector('[data-tour-close]').addEventListener('click', closeTour);
    document.querySelectorAll('[data-tour-open]').forEach(button => button.addEventListener('click', openTour));
    document.addEventListener('keydown', event => {
        if (root.hidden) return;
        if (event.key === 'Escape') closeTour();
        if (event.key === 'ArrowRight' && index < steps.length - 1) { index++; showStep(); }
        if (event.key === 'ArrowLeft' && index > 0) { index--; showStep(); }
        if (event.key === 'Tab') {
            const focusable = [...root.querySelectorAll('button:not([hidden]):not(:disabled)')];
            const first = focusable[0];
            const last = focusable[focusable.length - 1];
            if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last?.focus(); }
            else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first?.focus(); }
        }
    });

    if (root.dataset.autostart === 'true') window.setTimeout(openTour, 500);
})();
</script>
