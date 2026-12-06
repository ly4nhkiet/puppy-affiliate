/**
 * Entry chính của theme: nạp CSS (Tailwind) và các module JS.
 */
import '../css/main.css';
import { initHeader } from './components/header.js';
import { initTabs } from './components/tabs.js';

initHeader();
initTabs();
