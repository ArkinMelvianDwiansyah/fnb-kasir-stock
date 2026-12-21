import Alpine from 'alpinejs';
import { registerDashboardMetrics } from './dashboard-charts';
import { registerPosSystem } from './pos-system';
import { registerTableAjax } from './table-ajax';

window.Alpine = Alpine;

registerTableAjax(Alpine);
registerPosSystem(Alpine);
registerDashboardMetrics(Alpine);

Alpine.start();
