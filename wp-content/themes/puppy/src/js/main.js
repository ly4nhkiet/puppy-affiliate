/**
 * Entry chính của theme: nạp CSS (Tailwind) và các module JS.
 */
import '../css/main.css';
import { initHeader } from './components/header.js';
import { initTabs } from './components/tabs.js';
import { initToc } from './components/toc.js';
import { initPageMenu } from './components/page-menu.js';
import { initForms } from './components/form.js';

initHeader();
initTabs();
initToc();
initPageMenu();
initForms();

// Lịch đi vệ sinh (Puppy Schedule Form) do plugin puppy-potty-schedule-generator tự tải JS/CSS.
