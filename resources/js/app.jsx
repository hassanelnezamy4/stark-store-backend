import React from 'react';
import { createRoot } from 'react-dom/client';

function App() {
    return (
        <div>
            <h1>اهلا بيك في Ecommerce</h1>
            <p>React شغال على نضافة</p>
        </div>
    );
}

const root = document.getElementById('app');
if (root) {
    createRoot(root).render(<App />);
}
