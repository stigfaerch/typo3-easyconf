import DocumentService from '@typo3/core/document-service.js';
import RegularEvent from '@typo3/core/event/regular-event.js';

/**
 * Restores the default value of a field: adds a hidden field with the value `??` that is processed when the
 * record is saved.
 */
class ResetFieldValue {
    constructor(nameAttributeToMatch, resetId, message) {
        DocumentService.ready().then(() => {
            this.registerEventHandler(nameAttributeToMatch, resetId, message);
        });
    }

    registerEventHandler(nameAttributeToMatch, resetId, message) {
        const resetIdElement = document.getElementById(resetId);
        if (!resetIdElement) {
            return;
        }
        const clickEvent = new RegularEvent('click', (e) => {
            e.preventDefault();
            const inputHidden = document.createElement('input');
            inputHidden.setAttribute('name', nameAttributeToMatch);
            inputHidden.setAttribute('type', 'hidden');
            inputHidden.value = '??';

            const span = document.createElement('span');
            span.textContent = '\u00a0' + message;

            resetIdElement.after(span);
            resetIdElement.after(inputHidden);
            clickEvent.release();
        });
        clickEvent.bindTo(resetIdElement);
    }
}

export default ResetFieldValue;
