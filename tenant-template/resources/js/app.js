import './bootstrap';
import { createApp } from 'vue';
import * as uiComponents from './components/ui';
import AppShell from './layouts/AppShell.vue';

const app = createApp({});

Object.entries(uiComponents).forEach(([name, component]) => {
    app.component(name, component);
});

app.component('AppShell', AppShell);

if (document.getElementById('app')) {
    app.mount('#app');
}
