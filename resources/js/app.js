import Alpine from 'alpinejs';
import focus from '@alpinejs/focus';
import { installBridge } from './sakuga-bridge';
import registerUploader from './uploader';
import registerNotifications from './components/notifications';
import registerMessages from './components/messages';
import registerMediaManager from './components/media-manager';
import registerGallery from './components/gallery';
import registerTheme from './theme';

window.Alpine = Alpine;
Alpine.plugin(focus);

installBridge();
registerUploader(Alpine);
registerNotifications(Alpine);
registerMessages(Alpine);
registerMediaManager(Alpine);
registerGallery(Alpine);
registerTheme(Alpine);

Alpine.start();
