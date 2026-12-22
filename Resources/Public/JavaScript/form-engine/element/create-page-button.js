import AjaxRequest from '@typo3/core/ajax/ajax-request.js';

const label = (key, fallback) => (TYPO3?.lang?.[key] ?? fallback);

class CreatePageButton {
    constructor(buttonSelector, options) {
        const btn = document.querySelector(buttonSelector);
        if (!btn) {
            return;
        }
        btn.addEventListener('click', (e) => {
            e.preventDefault();

            const originalText = btn.innerText;
            btn.innerText = label('createPage.working', 'Working...');
            btn.disabled = true;

            new AjaxRequest(TYPO3.settings.ajaxUrls.easyconf_ajaxform_createpage)
                .post({
                    configurationUid: options.configurationUid,
                    field: options.field,
                })
                .then(async (response) => {
                    await response.resolve();
                    top.TYPO3?.Notification?.success(
                        label('createPage.success.title', 'Page created'),
                        label('createPage.success.message', 'The page has been created.')
                    );
                    window.location.reload();
                })
                .catch((err) => {
                    console.error(err);
                    top.TYPO3?.Notification?.error(
                        label('createPage.error.title', 'Error'),
                        label('createPage.error.message', 'The page could not be created.')
                    );
                    btn.innerText = originalText;
                    btn.disabled = false;
                });
        });
    }
}

export default CreatePageButton;
