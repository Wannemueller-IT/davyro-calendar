import { showDavyroToast } from './dist/davyro-ui/toast.js';

window.davyroCalendarToast = (type, title, message) => showDavyroToast({
    type,
    title,
    message,
    closeLabel: document.documentElement.lang.startsWith('de') ? 'Meldung schließen' : 'Close notification',
});
