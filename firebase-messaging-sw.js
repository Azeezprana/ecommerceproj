importScripts("https://www.gstatic.com/firebasejs/9.6.11/firebase-app-compat.js");
importScripts("https://www.gstatic.com/firebasejs/9.6.11/firebase-messaging-compat.js");

// ⚠️ Hardcode your Firebase config here since fetch+await isn't available in SW
const firebaseConfig = {
  apiKey: "{{ env('FIREBASE_APIKEY') }}",
  authDomain: "{{ env('FIREBASE_AUTHDOMAIN') }}",
  projectId: "{{ env('FIREBASE_PROJECTID') }}",
  storageBucket: "{{ env('FIREBASE_STORAGEBUCKET') }}",
  messagingSenderId: "{{ env('FIREBASE_MESSAGINGSENDERID') }}",
  appId: "{{ env('FIREBASE_APPID') }}",
};

firebase.initializeApp(firebaseConfig);

const messaging = firebase.messaging();

messaging.onBackgroundMessage(function(payload) {
  console.log('🎯 Received background message:', payload);

  const notificationTitle = payload.notification?.title || 'New Notification';
  const notificationOptions = {
    body: payload.notification?.body || '',
    icon: '/firebase-logo.png',  // Adjust icon path as needed
    data: payload.data || {},
  };

  self.registration.showNotification(notificationTitle, notificationOptions);
});
