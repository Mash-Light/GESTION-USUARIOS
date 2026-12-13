import { createRoot } from 'react-dom/client';
import App from './AppShell';
import './bootstrap';
import '@fontsource/dm-sans/400.css';
import '@fontsource/dm-sans/500.css';
import '@fontsource/dm-sans/600.css';
import '@fontsource/dm-sans/700.css';
import '@fontsource/manrope/500.css';
import '@fontsource/manrope/600.css';
import '@fontsource/manrope/700.css';
import '@fontsource/manrope/800.css';
import '../css/modules.css';
import '../css/app.css';

createRoot(document.getElementById('app')).render(<App />);
