import './bootstrap';
import { createApp } from 'vue';
import DocxViewer from './components/DocxViewer.vue';

const app = createApp({});

// Huwag pansinin ang mga third-party slot warnings sa console
app.config.warnHandler = (msg, instance, trace) => {
    if (msg.includes('Non-function value encountered for default slot')) return;
    console.warn(`[Vue warn]: ${msg}\nTrace:${trace}`);
};

app.component('docx-viewer', DocxViewer);
app.mount('#app');