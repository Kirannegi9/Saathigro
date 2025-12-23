importScripts('https://www.gstatic.com/firebasejs/8.3.2/firebase-app.js');
importScripts('https://www.gstatic.com/firebasejs/8.3.2/firebase-messaging.js');

firebase.initializeApp({
    apiKey: "AIzaSyAnYFpAv42-nPICKM12EZEcbrrzTI0B5iM",
    authDomain: "saathi-gro.firebaseapp.com",
    projectId: "saathi-gro",
    storageBucket: "saathi-gro.firebasestorage.app",
    messagingSenderId: "807812101511",
    appId: "1:807812101511:web:89d8b4dece47f8615ccf22",
    measurementId: "G-Q5M1LRGZKB"
});

const messaging = firebase.messaging();
messaging.setBackgroundMessageHandler(function (payload) {
    return self.registration.showNotification(payload.data.title, {
        body: payload.data.body ? payload.data.body : '',
        icon: payload.data.icon ? payload.data.icon : ''
    });
});