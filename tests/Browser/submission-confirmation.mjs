// Pass a Playwright Page, the local app URL, and HTML produced by
// render-submission-fixtures.php. All writes are intercepted in this page.
export async function verifySubmissionConfirmation(page, baseUrl, html, kind = 'generic') {
    const results = [];
    const writes = [];
    const check = (name, passed) => {
        results.push({name, passed: Boolean(passed)});
        if (!passed) throw new Error(`Failed: ${name}`);
    };
    const fixtureUrl = `${baseUrl}/__submission-confirmation/verify-${kind}`;
    let scheduleAttempts = 0;
    const guard = async route => {
        const request = route.request();
        const pathname = request.url().replace(/^https?:\/\/[^/]+/, '').split('?')[0];
        const json = payload => route.fulfill({contentType: 'application/json', body: JSON.stringify(payload)});
        if (pathname.startsWith('/session/')) return json({last_activity: Math.floor(Date.now() / 1000), expires_at: Math.floor(Date.now() / 1000) + 3600});
        if (pathname === '/app/version') return json({});
        if (pathname === '/calendar/summary') return json({today: '2026-12-06', today_count: 0, entries: []});
        if (pathname === '/calendar/entries' && request.method() === 'GET') return json({entries: [], truncated: false});
        if (!['GET', 'HEAD', 'OPTIONS'].includes(request.method()) || pathname === '/__submission-confirmation/commit') {
            writes.push({method: request.method(), body: request.postData() || '', url: request.url()});
            if (request.resourceType() === 'document') return route.fulfill({contentType: 'text/html', body: '<p id="confirmation-committed">Verified submission</p>'});
            if (pathname === '/calendar/entries') {
                if (++scheduleAttempts === 1) return route.fulfill({status: 422, contentType: 'application/json', body: JSON.stringify({message: 'Please correct this schedule and try again.'})});
                return json({entry: {...JSON.parse(request.postData()), id: 501, version: 1}});
            }
            if (pathname.includes('/calendar/theme')) return json({theme: 'custom', accent: '#18543c', has_photo: false});
            if (pathname.includes('/attendance/')) {
                const checkedIn = JSON.parse(request.postData()).action === 'check_in';
                return json({status: checkedIn ? 'valid' : 'completed', scan_challenge: 'new-challenge', can_check_in: false, can_check_out: checkedIn, message: checkedIn ? 'Checked in.' : 'Checked out.'});
            }
            return json({});
        }
        return route.continue();
    };
    const fixture = route => route.fulfill({contentType: 'text/html', body: html});
    const load = async () => {
        await page.evaluate(() => {document.getElementById('cfm-cancel')?.click(); document.querySelectorAll('form').forEach(form => form.reset());});
        await page.goto(fixtureUrl);
    };
    const roleAction = kind === 'profile' || kind === 'compliance' || kind.startsWith('review-');
    const cancel = () => roleAction ? page.locator('#cfm-cancel').evaluate(button => button.click()) : page.locator('#cfm-cancel').click();
    const confirm = () => roleAction ? page.locator('#cfm-ok').evaluate(button => button.click()) : page.locator('#cfm-ok').click({noWaitAfter: true});
    const attach = selector => page.locator(selector).evaluate(input => {
        const transfer = new DataTransfer();
        transfer.items.add(new File(['%PDF-1.4 test attachment'], 'proposal.pdf', {type: 'application/pdf'}));
        input.files = transfer.files;
        input.dispatchEvent(new Event('change', {bubbles: true}));
    });
    await page.route('**/*', guard);
    await page.route(fixtureUrl, fixture);
    try {
        if (kind === 'attendance') await page.addInitScript(() => {
            navigator.geolocation.getCurrentPosition = ready => ready({coords: {latitude: 9.65, longitude: 123.86, accuracy: 5}});
        });
        await load();
        check('Shared safeguard is loaded', await page.evaluate(() => typeof window.ProjectLinkConfirm === 'object'));
        if (kind === 'generic') {
            const form = page.locator('#confirmation-test-form');
            const input = form.locator('[name=title]');
            const submit = form.locator('[value=submit]');
            await input.fill('');
            await submit.click();
            check('Invalid fields block submission before confirmation', !await page.locator('#cfm').isVisible() && writes.length === 0);
            await input.fill('Carefully reviewed');
            await submit.click();
            check('Confirmation uses submission copy and focuses Cancel', (await page.locator('#cfm-title').textContent()) === 'Submit request?' && await page.evaluate(() => document.activeElement.id === 'cfm-cancel'));
            await cancel();
            check('Cancel preserves values and keeps Submit enabled', writes.length === 0 && await input.inputValue() === 'Carefully reviewed' && await submit.isEnabled());
            await input.press('Enter');
            check('Enter cannot bypass confirmation', await page.locator('#cfm').isVisible() && writes.length === 0);
            await page.keyboard.press('Escape');
            check('Escape cancels without submitting', !await page.locator('#cfm').isVisible() && writes.length === 0);
            await form.locator('[value=return]').click();
            check('Existing decision-specific copy is preserved', await page.locator('#cfm-title').textContent() === 'Return for revision?');
            await cancel();
            await page.locator('#confirmation-test-leave').click();
            check('Unsaved-navigation copy stays separate', await page.locator('#cfm-title').textContent() === 'Leave this page?');
            await cancel();
            await submit.click();
            await page.evaluate(() => {
                document.getElementById('cfm-ok').click();
                document.getElementById('cfm-ok').click();
                const form = document.getElementById('confirmation-test-form');
                form.requestSubmit(form.querySelector('[value=submit]'));
            });
            await page.waitForURL(`${baseUrl}/__submission-confirmation/commit`);
            check('Repeated clicks send exactly one POST with the chosen action', writes.length === 1 && /(?:^|&)action=submit(?:&|$)/.test(writes[0].body));
            await load();
            await page.locator('#confirmation-test-filter button').click({noWaitAfter: true});
            await page.waitForURL('**/__submission-confirmation/commit?*');
            check('GET filters keep native navigation', writes.length === 2 && writes[1].method === 'GET');
            await load();
            await page.locator('#confirmation-test-read button').click({noWaitAfter: true});
            await page.waitForURL(`${baseUrl}/__submission-confirmation/commit`);
            check('Read-state actions stay direct', writes.length === 3);
            await load();
            await page.locator('#confirmation-test-open-existing').click();
            await page.locator('#confirmation-test-handled [name=reason]').fill('Superseded');
            await page.locator('#confirmation-test-handled button').click({noWaitAfter: true});
            await page.waitForURL(`${baseUrl}/__submission-confirmation/commit`);
            check('Existing native confirmations submit once', writes.length === 4 && /(?:^|&)action=archive(?:&|$)/.test(writes[3].body));
        } else if (kind === 'proposal' || kind === 'edit') {
            const form = page.locator('[data-proposal-upload-form]');
            const submit = form.locator('button[type=submit]');
            const action = await form.getAttribute('action');
            const originalLabel = await submit.textContent();
            await page.locator('#title').fill('Reviewed proposal');
            await page.locator('#description').fill('Reviewed details and attachments.');
            if (kind === 'proposal') {
                await submit.click();
                check('Missing attachments block confirmation', !await page.locator('#cfm').isVisible() && await page.locator('#attachment-error').isVisible() && writes.length === 0);
                await attach('#attachments');
            }
            await submit.click();
            check('Proposal stays editable until confirmation', await page.locator('#cfm').isVisible() && await submit.isEnabled() && await submit.textContent() === originalLabel);
            await cancel();
            check('Cancel preserves proposal and attachments', await page.locator('#title').inputValue() === 'Reviewed proposal' && writes.length === 0 && (kind === 'edit' || await page.locator('#attachments').evaluate(input => input.files.length === 1)));
            await submit.click();
            await confirm();
            await page.waitForURL(action);
            check('Proposal commits once to its own action with the correct files or edits', writes.length === 1 && writes[0].url === action && (kind === 'proposal' ? writes[0].body.includes('filename="proposal.pdf"') : writes[0].body.includes('Reviewed proposal')));
        } else if (kind === 'calendar') {
            await page.locator('[data-cal-add]').click();
            const form = page.locator('[data-cal-form]');
            const submit = form.locator('button[type=submit]');
            await form.locator('[name=title]').fill('');
            await submit.click();
            check('Calendar validates before confirmation', !await page.locator('#cfm').isVisible() && writes.length === 0);
            await form.locator('[name=title]').fill('Review meeting');
            await form.locator('[name=all_day]').check();
            await form.locator('[name=start_date]').fill('2026-12-10');
            await form.locator('[name=end_date]').fill('2026-12-10');
            await submit.click();
            check('Confirmation is usable above the calendar modal', await page.locator('#cfm').isVisible() && await page.locator('[data-cal-editor]').evaluate(dialog => dialog.open));
            await cancel();
            check('Cancel retains calendar edits without a request', writes.length === 0 && await form.locator('[name=title]').inputValue() === 'Review meeting' && await submit.isEnabled());
            await submit.click();
            await confirm();
            await page.locator('[data-cal-form-error]:not([hidden])').waitFor();
            check('Server errors leave the form available for correction', writes.length === 1 && await submit.isEnabled() && await form.locator('[name=title]').inputValue() === 'Review meeting');
            await submit.click();
            await confirm();
            await page.locator('[data-cal-editor]').waitFor({state: 'hidden'});
            check('Retry confirms again and saves once', writes.length === 2);
            await page.locator('[data-cal-theme]').selectOption('edit');
            const theme = page.locator('[data-cal-theme-form]');
            await theme.locator('[name=accent]').fill('#18543c');
            await theme.locator('button[type=submit]').click();
            await cancel();
            check('Theme cancellation retains the selected accent', writes.length === 2 && await theme.locator('[name=accent]').inputValue() === '#18543c');
            await theme.locator('button[type=submit]').click();
            await confirm();
            await page.locator('[data-cal-theme-dialog]').waitFor({state: 'hidden'});
            check('Theme commits only after confirmation', writes.length === 3);
        } else if (kind === 'attendance') {
            await page.locator('#start-check-in').click();
            await cancel();
            check('Attendance cancellation sends no location or attendance write', writes.length === 0 && await page.locator('#start-check-in').isEnabled());
            await page.locator('#start-check-in').click();
            await confirm();
            await page.locator('#start-check-out:enabled').waitFor();
            check('Confirmed attendance sends one check-in', writes.length === 1 && JSON.parse(writes[0].body).action === 'check_in');
            await page.locator('#start-check-out').click();
            await confirm();
            await page.locator('#start-check-out:disabled').waitFor();
            check('Check-out also requires confirmation', writes.length === 2 && JSON.parse(writes[1].body).action === 'check_out');
        } else if (kind === 'account' || kind === 'profile' || kind === 'compliance' || kind.startsWith('review-')) {
            let form, submit;
            if (kind === 'account') {
                form = page.locator('form[data-participant-academics]');
                await form.locator('label:has([name=role][value=student_org])').click();
                for (const [name, value] of Object.entries({organization_name: 'Fixture Organization', firstname: 'Fixture', lastname: 'Account', username: 'fixture-account', email: 'fixture@example.test', email_confirmation: 'fixture@example.test'})) {
                    await form.locator(`[name=${name}]`).fill(value);
                }
                submit = form.locator('button[type=submit]');
            } else if (kind === 'profile') {
                form = page.locator('form[data-change-detection]');
                await form.locator('[name=first_name]').fill('Updated fixture name');
                submit = form.locator('[data-change-submit]');
            } else if (kind === 'compliance') {
                form = page.locator('form[data-confirm-processing][data-confirm-navigation]');
                await attach('[data-cc-file]');
                submit = form.locator('[name=action][value=submit]');
            } else {
                form = page.locator('form[data-confirm-processing]').first();
                submit = form.locator('[name=action]').first();
            }
            const action = await form.getAttribute('action');
            const buttonAction = await submit.getAttribute('value');
            const press = () => roleAction ? submit.evaluate(button => button.click()) : submit.click();
            await press();
            check('Confirmation appears before the role-specific change', await page.locator('#cfm').isVisible() && writes.length === 0 && await submit.isEnabled());
            if (kind === 'profile') check('Profile confirmation includes the actual change summary', await page.locator('#cfm-summary').isVisible() && (await page.locator('#cfm-summary').textContent()).includes('Updated fixture name'));
            await cancel();
            check('Cancel keeps the role-specific form ready', writes.length === 0 && await submit.isEnabled());
            await press();
            await confirm();
            await page.waitForURL(action);
            check('The correct role-specific action commits once', writes.length === 1 && writes[0].url === action && (!buttonAction || writes[0].body.includes(buttonAction)));
        }
        return {kind, checks: results};
    } finally {
        await page.unroute('**/*', guard);
        await page.unroute(fixtureUrl, fixture);
    }
}
