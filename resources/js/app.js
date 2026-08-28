import './bootstrap';
import { createApp } from 'vue';
import DocxViewer from './components/DocxViewer.vue';
import Alpine from 'alpinejs';

window.Alpine = Alpine;
Alpine.start();

if (document.getElementById('app')) {
    const app = createApp({});

    app.config.warnHandler = (msg, instance, trace) => {
        if (msg.includes('Non-function value encountered for default slot')) return;
        console.warn(`[Vue warn]: ${msg}\nTrace:${trace}`);
    };

    app.component('docx-viewer', DocxViewer);
    app.mount('#app');
}