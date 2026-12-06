import Alpine from 'alpinejs';
import focus from '@alpinejs/focus';
import { installBridge } from './sakuga-bridge';
import registerUploader from './uploader';
import registerNotifications from './components/notifications';
import registerMessages from './components/messages';

window.Alpine = Alpine;
Alpine.plugin(focus);

installBridge();
registerUploader(Alpine);
registerNotifications(Alpine);
registerMessages(Alpine);

Alpine.start();
