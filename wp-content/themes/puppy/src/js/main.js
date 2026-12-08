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

// Engine lịch chỉ tải (chunk riêng) khi trang có block Puppy Daily Schedule.
if ( document.querySelector( '[data-schedule-planner]' ) ) {
	import( './components/schedule-planner.js' ).then( ( { initSchedulePlanner } ) => initSchedulePlanner() );
}
