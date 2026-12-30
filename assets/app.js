import { registerReactControllerComponents } from '@symfony/ux-react';

registerReactControllerComponents();

// Imported after the registration: a static import would start Stimulus first.
import('./stimulus_bootstrap.js');
