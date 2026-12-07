import './bootstrap';
import { createApp } from 'vue';
import App from './App.vue';
import router from './router';
import * as uiComponents from './components/ui';
import AppShell from './layouts/AppShell.vue';

const app = createApp(App);

Object.entries(uiComponents).forEach(([name, component]) => {
    app.component(name, component);
});

app.component('AppShell', AppShell);
app.use(router);

if (document.getElementById('app')) {
    app.mount('#app');
}
