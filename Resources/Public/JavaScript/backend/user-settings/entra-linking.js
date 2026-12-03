import AjaxRequest from '@typo3/core/ajax/ajax-request.js';
import DocumentService from '@typo3/core/document-service.js';
import Notification from '@typo3/backend/notification.js';

const AJAX_META_KEY = 'lex_entra_identity_user_settings_meta';
const AJAX_UNLINK_KEY = 'lex_entra_identity_user_settings_unlink';

const EVT_LINK = 'setup:lexEntraIdentity:link';
const EVT_RESYNC = 'setup:lexEntraIdentity:resync';
const EVT_UNLINK_CONFIRMED = 'setup:lexEntraIdentity:unlinkConfirmed';

let popupRef = null;
let linkOrResyncInProgress = false;

let authTimeout = null;

function ajaxUrl(key) {
    const url = top.TYPO3?.settings?.ajaxUrls?.[key];
    if (!url) throw new Error(`ajaxUrls['${key}'] introuvable.`);
    return url;
}

async function fetchMeta() {
    const response = await new AjaxRequest(ajaxUrl(AJAX_META_KEY)).get();
    return await response.resolve();
}

function setText(el, text) {
    if (el) el.textContent = text;
}

function formatTs(ts) {
    if (!ts || ts <= 0) return '—';
    const d = new Date(ts * 1000);
    return d.toLocaleString();
}

function initializeMeta() {
    toggleButton(EVT_LINK, false);
    toggleButton(EVT_RESYNC, false);
    toggleButton(EVT_UNLINK_CONFIRMED, false);
}

function renderMeta(meta) {
    const box = document.querySelector('[data-entra-box]');
    if (!box) return;

    const badge = box.querySelector('[data-entra-badge]');
    const status = box.querySelector('[data-entra-status]');
    const linkedAt = box.querySelector('[data-entra-linked-at]');
    const lastSync = box.querySelector('[data-entra-last-sync]');
    const groups = box.querySelector('[data-entra-groups]');
    const admin = box.querySelector('[data-entra-admin]');

    const linked = !!meta.linked;

    if (badge) {
        badge.classList.remove('alert-info', 'alert-success', 'alert-warning');
        badge.classList.add(linked ? 'alert-success' : 'alert-warning');
        badge.textContent = linked ? '✅ Compte Microsoft Entra lié' : '⚠️ Compte Microsoft Entra non lié';
    }

    setText(status, linked ? `Lié (${meta.identifierMasked || '—'}, tenant ${meta.tenantId || '—'})` : 'Non lié');
    setText(linkedAt, formatTs(meta.linkedAt));

    const syncOk = (meta.lastSyncOk === 1);
    const syncMsg = meta.lastSyncMessage ? ` — ${meta.lastSyncMessage}` : '';
    setText(lastSync, `${formatTs(meta.lastSyncAt)} — ${syncOk ? 'OK' : 'N/A'}${syncMsg}`);

    const groupTitles = Array.isArray(meta.groups) ? meta.groups : [];
    setText(groups, groupTitles.length ? groupTitles.join(', ') : '—');
    setText(admin, meta.isAdmin ? 'Oui' : 'Non');

    // Toggle buttons visibility (we hide via DOM)
    // The user settings form renders buttons inside .form-control-wrap or similar; we just locate by eventName.
    toggleButton(EVT_LINK, !linked);
    toggleButton(EVT_RESYNC, linked);
    toggleButton(EVT_UNLINK_CONFIRMED, linked);
}

function toggleButton(eventName, visible) {
    document.querySelectorAll(`[data-event-name="${eventName}"]`).forEach((el) => {
        const wrapper = el.closest('fieldset.form-section') || el.parentElement;
        if (!wrapper) return;
        wrapper.style.display = visible ? '' : 'none';
    });
}

function handleLinkResultMessage(event) {
    if (event.origin !== window.location.origin) return;
    const data = event.data || {};
    if (data.source !== 'lex_entra_identity' || data.type !== 'entraLinkResult') return;

    endPopup();

    if (data.success) {
        Notification.success('Microsoft Entra', data.message || 'Succès.');
    } else {
        Notification.error('Microsoft Entra', data.message || 'Échec.');
    }

    // Refresh status block without full reload
    refreshMeta().catch(() => {});
}

async function startPopup(startUrl) {
    popupRef = window.open(
        startUrl,
        'entraLink',
        'popup=yes,width=560,height=720,menubar=no,toolbar=no,location=yes,status=no'
    );

    if (!popupRef) {
        Notification.error('Microsoft Entra', 'Popup blocked. Allow popups on your browser and try again.');
        return;
    }

    linkOrResyncInProgress = true;

    window.addEventListener('message', handleLinkResultMessage);

    let redirectedToMicrosoft = false;

    // We listen to the moment when the popup leaves our domain towards Microsoft
    popupRef.addEventListener('unload', function() {
        redirectedToMicrosoft = true;
        //console.log('entraLink popup unloaded. We are on Microsoft website.');
        // Wait a moment for the COOP (Cross-Origin-Opener-Policy) to apply
        const timer = setInterval(() => {
            try {
                // If COOP is active, accessing ".closed" could raise an exception or return true
                if (!popupRef || popupRef.closed) {
                    //console.log('entraLink popup closed either manually or by Microsoft.');

                    if (linkOrResyncInProgress) {
                        // The authentication process has not been ended (handleLinkResultMessage has not been called),
                        // which means that the popup was REALLY closed by the user
                        Notification.warning('Microsoft Entra', 'Popup window closed before the end of the process. Operation aborted.');
                    }
                    endPopup();
                    window.clearInterval(timer);
                }
            } catch (e) {
                // A security exception means the popup is alive but at Microsoft (COOP blocking)
                // We do nothing, the authentication process is proceeding at Microsoft!
                //console.log('entraLink popup closed but not yet closed by Microsoft', e);
            }
        }, 500);
    });

    authTimeout = window.setTimeout(() => {
        // If the TYPO3 modal is still present after 2 minutes, the user has probably closed the popup
        if (!redirectedToMicrosoft) {
            //console.log('entraLink popup timeout, the user probably closed the popup manually.');
            Notification.warning('Microsoft Entra', 'The login page took too long to load. Operation aborted. Please try again.');
            endPopup();
        } else {
            //console.log('The user is no longer on our website. Whether the popup is closed is handled by the popup unload event.');
        }
    }, 2*60*1000);
}

function endPopup() {
    linkOrResyncInProgress = false;
    window.removeEventListener('message', handleLinkResultMessage);
    if (authTimeout) { window.clearTimeout(authTimeout); }
}

async function onLink() {
    const meta = await fetchMeta();
    await startPopup(meta.startLinkUrl);
}

async function onResync() {
    const meta = await fetchMeta();
    await startPopup(meta.startResyncUrl);
}

async function onUnlinkConfirmed(evt) {
    if (!evt?.detail?.result) return; // user clicked cancel in confirmation modal
    const response = await new AjaxRequest(ajaxUrl(AJAX_UNLINK_KEY)).post({});
    await response.resolve();
    Notification.success('Microsoft Entra', 'Account unlocked. You can still use the classic TYPO3 login.');
    await refreshMeta();
}

async function refreshMeta() {
    const meta = await fetchMeta();
    renderMeta(meta);
}

function wireEvents() {
    // Les boutons déclenchent des DOM events déclarés via clickData/confirmData
    document.querySelectorAll('[data-event-name]').forEach((element) => {
        element.addEventListener(EVT_LINK, (e) => { e.preventDefault?.(); onLink().catch(err => Notification.error('Microsoft Entra', err.message || String(err))); });
        element.addEventListener(EVT_RESYNC, (e) => { e.preventDefault?.(); onResync().catch(err => Notification.error('Microsoft Entra', err.message || String(err))); });
        element.addEventListener(EVT_UNLINK_CONFIRMED, (e) => { e.preventDefault?.(); onUnlinkConfirmed(e).catch(err => Notification.error('Microsoft Entra', err.message || String(err))); });
    });
}

await DocumentService.ready();

(() => {
    wireEvents();
    initializeMeta();
    refreshMeta().catch(err => Notification.error('Microsoft Entra', err.message || String(err)));
})();