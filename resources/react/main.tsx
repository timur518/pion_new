import React from 'react';
import ReactDOM from 'react-dom/client';
import App from './App';
import './styles/index.css';
import './styles/popup.css';
import './styles/legal-modals.css';

// OneSignal Web Push

declare global {
    interface Window {
        OneSignalDeferred: any[];
    }
}


window.OneSignalDeferred =
    window.OneSignalDeferred || [];


const oneSignalScript =
    document.createElement('script');


oneSignalScript.src =
    'https://cdn.onesignal.com/sdks/web/v16/OneSignalSDK.page.js';


oneSignalScript.defer = true;


oneSignalScript.onload = () => {

    window.OneSignalDeferred.push(
        async function (OneSignal: any) {

            await OneSignal.init({

                appId:
                    '92d09aa9-e7c6-4ec6-b495-7062a6becbf6',

            });

        }
    );

};


document.head.appendChild(oneSignalScript);



const root = document.getElementById('root');

if (root) {
    ReactDOM.createRoot(root).render(
        <React.StrictMode>
            <App />
        </React.StrictMode>
    );
}

