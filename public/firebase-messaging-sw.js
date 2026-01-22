importScripts('https://www.gstatic.com/firebasejs/8.10.1/firebase-app.js');
importScripts('https://www.gstatic.com/firebasejs/8.10.1/firebase-messaging.js');let config = {
        apiKey: "AIzaSyDsj1fWGk8w0d7guJTWxHyZ09c6_kzF2_M",
        authDomain: "lezzoo-pharma-96539.firebaseapp.com",
        projectId: "lezzoo-pharma-96539",
        storageBucket: "lezzoo-pharma-96539.firebasestorage.app",
        messagingSenderId: "55929394127",
        appId: "1:55929394127:web:14202524b0085c734bb8ba",
        measurementId: "G-XPR5RR04JL",
 };
firebase.initializeApp(config);
const messaging = firebase.messaging();
messaging.onBackgroundMessage((payload) => {
    const notificationTitle = payload.notification.title;
    const notificationOptions = {
        body: payload.notification.body,
        icon: '/images/required/firebase-logo.png'
    };
    self.registration.showNotification(notificationTitle, notificationOptions);
});