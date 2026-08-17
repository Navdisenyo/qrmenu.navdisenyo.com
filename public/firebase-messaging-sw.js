importScripts('https://www.gstatic.com/firebasejs/8.10.1/firebase-app.js');
importScripts('https://www.gstatic.com/firebasejs/8.10.1/firebase-messaging.js');
let config = {
        apiKey: "AIzaSyDgckw58nMUuts9AV4IS8Yn-FsOjc4Plw4",
        authDomain: "qrmenu.navdisenyo.com",
        projectId: "qrmenu-ce72a",
        storageBucket: "qrmenu-ce72a.firebasestorage.app",
        messagingSenderId: "1096288355444",
        appId: "1:1096288355444:web:efdcac82a596bfe8afbd21",
        measurementId: "G-GFF5KFK7RE",
 };
firebase.initializeApp(config);
const messaging = firebase.messaging();
messaging.onBackgroundMessage((payload) => {
    const notificationTitle = payload.notification.title;
    const notificationOptions = {
        body: payload.notification.body,
        icon: '/images/default/firebase-logo.png'
    };
    self.registration.showNotification(notificationTitle, notificationOptions);
});
