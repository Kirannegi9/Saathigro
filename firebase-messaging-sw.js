importScripts("https://www.gstatic.com/firebasejs/8.10.1/firebase-app.js");
importScripts("https://www.gstatic.com/firebasejs/8.10.1/firebase-messaging.js");

firebase.initializeApp({
    apiKey: "AIzaSyDdLuYloC0IO4qvNDJtZ5_DxpIiInWlNpg",
      authDomain: "richa-general-store-d4a44.firebaseapp.com",
      projectId: "richa-general-store-d4a44",
      storageBucket: "richa-general-store-d4a44.firebasestorage.app",
      messagingSenderId: "666085093444",
      appId: "1:666085093444:web:432f42496be09532fa0c11",
      measurementId: "G-E0GW7P4WTZ"
});

const messaging = firebase.messaging();

// Optional:
messaging.onBackgroundMessage((message) => {
  console.log("onBackgroundMessage", message);
});