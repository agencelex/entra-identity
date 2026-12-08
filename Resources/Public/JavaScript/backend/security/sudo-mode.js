import AjaxRequest from '@typo3/core/ajax/ajax-request.js';
import Notification from '@typo3/backend/notification.js';

const NOTIFICATION_TITLE = 'Sudo Mode - Microsoft Entra';

// DOM in TYPO3 13, 14
/*
<typo3-backend-security-sudo-mode-form>
    <!---->
    <div>
        <!--?lit$257291675$-->
        <p>
            <!--?lit$257291675$-->
            To perform this action, please enter your user password to confirm you are authorized to proceed.
        </p>
        <form method="post" class="form" id="verify-sudo-mode" spellcheck="false">
            <!--?lit$257291675$-->
            <input hidden="" aria-hidden="true" type="text" autocomplete="username" value="lex">
            <div class="form-group">
                <label class="form-label" for="password"><!--?lit$257291675$-->Password</label>
                <input required="" class="form-control" id="password" type="password" name="password" autofocus="" autocomplete="current-password">
            </div>
        </form>
        <!--?lit$257291675$-->
        <div class="text-end">
            <a href="#"><!--?lit$257291675$-->Use Install Tool password instead </a>
        </div>
    </div>
</typo3-backend-security-sudo-mode-form>
*/

// The native Sudo form owns verification, AccessGrant creation and replay of the original request.
// This adapter does not replace or monkey-patch any Core custom element.
const config = globalThis.TYPO3?.settings?.LexEntraSudo;
const selector = 'typo3-backend-security-sudo-mode-form';

// Stores the state per element (avoids memory leaks)
const states = new WeakMap();

/**
 * Utility function to perform a POST ajax request to the backend.
 *
 * @param url
 * @param data
 * @returns {Promise<*>}
 */
async function post(url, data) {
    const response = await new AjaxRequest(url).post(data);
    return await response.resolve('application/json');
}

/**
 * Graft our UI onto the native form.
 *
 * @param element
 */
function attach(element) {
    const form = element.querySelector('form#verify-sudo-mode'); // The native form
    const password = form?.querySelector('input[name="password"]'); // The native password input

    // Bail if both form and password are missing, and if the URI to verify the sudo authentication is missing
    if (!form || !password || !element.verifyActionUri || element.hasFatalError) return;

    // Get the native Submit button in the modal
    const nativeButton = element.closest('typo3-backend-modal')?.querySelector('[form="verify-sudo-mode"]');

    // Detect if the user is about to use the Install Tool password instead of his regular password
    const installMode = element.useInstallToolPassword === true;

    let state = states.get(element);
    if (!state || state.form !== form) {
        // The button "Verify with Microsoft"
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'btn btn-primary';
        button.textContent = config.labels.verify;

        const cancelButton = document.createElement('button');
        cancelButton.type = 'button';
        cancelButton.className = 'btn btn-default ms-2 d-none';
        cancelButton.textContent = config.labels.cancel;

        // An explanation text/ instructions
        const explanation = document.createElement('p');
        explanation.textContent = config.labels.explanation;

        // A block to show the status of the verification process
        const status = document.createElement('p');
        status.className = 'mt-2';
        status.setAttribute('role', 'status');

        // Wrap explanation, button and status with a DIV container
        const wrapper = document.createElement('div');
        wrapper.className = 'mt-3';
        wrapper.append(explanation, button, cancelButton, status);

        state = {
            form,
            button,
            cancelButton,
            status,
            wrapper,
            busy: false,
            cancelPending: null,
        };

        states.set(element, state);

        // When the user clicks the button, start the Microsoft verification process
        button.addEventListener('click', () => verify(element, state));

        cancelButton.addEventListener('click', () => { state.cancelPending?.(); });
    }

    // Add our container at the end of the form if it was not already appended
    if (!state.wrapper.isConnected) form.append(state.wrapper);

    // In install tool mode: mask everything that we've just created.
    state.wrapper.classList.toggle('d-none', installMode);

    // In Microsoft mode: hide the native password field, the native explanation, and the native button.
    // The Core's own explanation is not applicable to Microsoft verification.
    password.closest('.form-group')?.classList.toggle('d-none', !installMode);
    const nativeExplanation = element.querySelector('p:not(.mt-2)');
    if (nativeExplanation && !state.wrapper.contains(nativeExplanation)) {
        nativeExplanation.classList.toggle('d-none', !installMode);
    }
    nativeButton?.classList.toggle('d-none', !installMode);
}

/**
 * Execute the verification process (OAuth flow).
 *
 * @param element
 * @param state
 * @returns {Promise<void>}
 */
async function verify(element, state) {
    if (state.busy || element.useInstallToolPassword) return;
    // Open immediately in the user gesture; async popup creation is often blocked.
    const popup = window.open('about:blank', '_blank', 'popup,width=600,height=720');

    if (!popup) {
        state.status.textContent = config.labels.popupBlocked;
        Notification.error(NOTIFICATION_TITLE, config.labels.popupBlocked);
        return;
    }

    // Block the UI
    state.busy = true;
    state.button.disabled = true;
    state.status.textContent = config.labels.pending;

    let timer;
    let deadline;
    let onMessage;
    try {
        // Extract the claim
        const claim = new URL(element.verifyActionUri, window.location.href).searchParams.get('claim');
        if (!claim) throw new Error('No native claim');

        // Get the Microsoft Entra Authorization URL from the backend
        const start = await post(config.start, { claim });
        const target = new URL(start.url);
        // Security check: verifies that the Authorization entrypoint is indeed https://login.microsoftonline.com — prevents malicious redirection (SSRF / open redirect).
        if (target.protocol !== 'https:' || target.hostname !== 'login.microsoftonline.com') throw new Error('Invalid authority');

        if (popup.closed || !element.isConnected || element.useInstallToolPassword) throw new Error('Cancelled');

        // Subscribe to a listener that only accepts messages from the same origin, from the popup, of type
        // lex-entra-sudo-callback, with the correct state (anti-CSRF). Immediate execution but not blocking.
        const result = new Promise((resolve, reject) => {
            onMessage = event => {
                if (event.origin !== window.location.origin
                    || event.source !== popup
                    || event.data?.type !== 'lex-entra-sudo-callback' || event.data.state !== start.state) return;
                if (typeof event.data.code !== 'string' || !event.data.code) reject(new Error('Denied'));
                else resolve(event.data.code);
            };

            window.addEventListener('message', onMessage);

            state.cancelPending = () => { reject(new Error('Cancelled')); };
            state.cancelButton.classList.remove('d-none');

            let popupUnavailable = false;

            // Check every 250ms if the popup is closed or if the element is destroyed.
            timer = window.setInterval(() => {
                if (!element.isConnected
                    || !state.form.isConnected
                    || element.useInstallToolPassword
                    || states.get(element) !== state
                ) {
                    reject(new Error('Cancelled'));
                    return;
                }

                if (popupUnavailable) {
                    return;
                }

                try {
                    popupUnavailable = popup.closed;
                } catch {
                    popupUnavailable = true;
                }

                if (popupUnavailable) {
                    state.status.textContent = config.labels.popupUnavailable;
                }
            }, 500);

            // Expire after 5 minutes.
            deadline = window.setTimeout(() => reject(new Error('Expired')), 300000);
        });

        // Redirect the popup to the Microsoft Entra Authorization URL -> User connects -> Microsoft Entra redirects to
        // user to "callback" action of the backend controller -> The controller returns the Microsoft Entra code via postMessage.
        popup.location.replace(target.href);

        // Wait for the code to come.
        const code = await result;

        state.cancelPending = null;
        state.cancelButton.classList.add('d-none');
        state.status.textContent = config.labels.verifying;

        window.clearInterval(timer);
        window.clearTimeout(deadline);

        // Get a proof from the backend
        const resultData = await post(config.finish, { state: start.state, code });

        // Proof validation: must match /^lex-entra-sudo:[a-f0-9]{64}$/ (an opaque proof with a short lifespan, not a Microsoft token).
        if (!element.isConnected || element.useInstallToolPassword
            || new URL(element.verifyActionUri, window.location.href).searchParams.get('claim') !== claim
            || typeof resultData.proof !== 'string' || !/^lex-entra-sudo:[a-f0-9]{64}$/.test(resultData.proof)) {
            throw new Error('Invalid or stale proof');
        }

        // Re-verify that the element is still connected and that the claim has not changed (anti-replay).
        const form = element.querySelector('form#verify-sudo-mode');
        const password = form?.querySelector('input[name="password"]');
        if (!form || !password) throw new Error('Native form unavailable');

        // The proof become the password
        password.value = resultData.proof;
        try {
            form.requestSubmit();
        } finally {
            password.value = '';
        }
        state.status.textContent = '';
    } catch (e) {
        if (e.message === 'Cancelled') {
            state.status.textContent = config.labels.cancelled;
        } else if (e.message === 'Expired') {
            state.status.textContent = config.labels.expired;
        } else {
            state.status.textContent = config.labels.denied;

            Notification.error(
                NOTIFICATION_TITLE,
                config.labels.denied
            );
        }
    } finally {
        if (onMessage) {
            window.removeEventListener('message', onMessage);
        }

        window.clearInterval(timer);
        window.clearTimeout(deadline);

        state.cancelPending = null;
        state.cancelButton.classList.add('d-none');

        try {
            popup.close();
        } catch {
            // The popup may be inaccessible due to COOP isolation.
        }

        state.busy = false;
        state.button.disabled = false;
    }
}

if (config?.start && config?.finish && config?.labels) {
    const refresh = () => document.querySelectorAll(selector).forEach(attach);

    // Observe changes to the DOM and re-attach the handler to any new elements that match the selector.
    new MutationObserver(refresh)
        .observe(document.body, {
            childList: true, // Watch for additions/deletion of direct children of the DOM
            subtree: true // Watch for changes to the entire descendent of the DOM
        });
    refresh();
}
