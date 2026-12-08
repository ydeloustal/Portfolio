import { taskSimulatorPreview } from './task_simulator.js';
import { terminalPreview } from './terminal.js';

/**
 * Projets reproduits dans la page plutôt qu'affichés dans un cadre, par slug.
 * À garder en phase avec Project::EMULATED (src/Entity/Project.php).
 */
export const EMULATORS = {
    'task-simulator': taskSimulatorPreview,
    calculatrice: terminalPreview,
    'guess-the-number': terminalPreview,
};
