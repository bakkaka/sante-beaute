import { startStimulusApp } from '@symfony/stimulus-bridge';

export const app = startStimulusApp(require.context(
    './controllers',  // Chemin relatif direct
    true,
    /_controller\.js$/  // Regex modifiée pour vos fichiers
));