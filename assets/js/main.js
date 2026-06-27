/**
 * ملف JavaScript الرئيسي لنظام سُبل
 * نظام إدارة نقل المصلين للمساجد
 */

// متغيرات عامة
const App = {
    map: null,
    markers: {},
    trackingInterval: null,
    currentUser: null,

    // إعدادات التطبيق
    config: {
        apiBase: './api',
        mapCenter: [24.7136, 46.6753], // Leaflet format: [lat, lng]
        mapZoom: 13,
        trackingInterval: 30000, // 30 ثانية
        updateInterval: 10000    // 10 ثواني
    }
};

// تهيئة التطبيق عند تحميل الصفحة
document.addEventListener('DOMContentLoaded', function () {
    App.init();
});

/**
 * تهيئة التطبيق
 */
App.init = function () {
    console.log('تطبيق سُبل - بدء التشغيل');

    // تهيئة المكونات
    App.initNavigation();
    App.initForms();
    App.initModals();
    App.initNotifications();

    // تحميل البيانات إذا كان المستخدم مسجل
    if (document.body.dataset.userId) {
        App.currentUser = {
            id: document.body.dataset.userId,
            role: document.body.dataset.userRole
        };

        App.loadUserData();
        App.startTracking();
    }

    // تهيئة الخريطة إذا كانت موجودة
    if (document.getElementById('map')) {
        App.initMap();
    }
};

/**
 * تهيئة شريط التنقل
 */
App.initNavigation = function () {
    const navbarToggle = document.querySelector('.navbar-toggle');
    const navbarMenu = document.querySelector('.navbar-menu');

    if (navbarToggle && navbarMenu) {
        navbarToggle.addEventListener('click', function () {
            navbarMenu.classList.toggle('show');
        });
    }

    // إغلاق القائمة عند النقر خارجها
    document.addEventListener('click', function (e) {
        if (!e.target.closest('.navbar')) {
            if (navbarMenu) {
                navbarMenu.classList.remove('show');
            }
        }
    });
};

/**
 * تهيئة النماذج
 */
App.initForms = function () {
    // التحقق من صحة النماذج
    const forms = document.querySelectorAll('form');
    forms.forEach(form => {
        form.addEventListener('submit', function (e) {
            if (!App.validateForm(form)) {
                e.preventDefault();
            }
        });
    });

    // تحسين حقول الإدخال
    const inputs = document.querySelectorAll('.form-input');
    inputs.forEach(input => {
        input.addEventListener('focus', function () {
            this.parentElement.classList.add('focused');
        });

        input.addEventListener('blur', function () {
            this.parentElement.classList.remove('focused');
            if (this.value) {
                this.parentElement.classList.add('filled');
            } else {
                this.parentElement.classList.remove('filled');
            }
        });
    });
};

/**
 * تهيئة النوافذ المنبثقة
 */
App.initModals = function () {
    // فتح النوافذ المنبثقة
    document.querySelectorAll('[data-modal]').forEach(trigger => {
        trigger.addEventListener('click', function (e) {
            e.preventDefault();
            const modalId = this.dataset.modal;
            App.openModal(modalId);
        });
    });

    // إغلاق النوافذ المنبثقة
    document.querySelectorAll('.modal-close, .modal-backdrop').forEach(closer => {
        closer.addEventListener('click', function () {
            App.closeModal();
        });
    });

    // إغلاق النافذة بـ ESC
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            App.closeModal();
        }
    });
};

/**
 * تهيئة الإشعارات
 */
App.initNotifications = function () {
    // إنشاء حاوية الإشعارات
    if (!document.getElementById('notifications-container')) {
        const container = document.createElement('div');
        container.id = 'notifications-container';
        container.className = 'notifications-container';
        document.body.appendChild(container);
    }

    // تهيئة قائمة الإشعارات المعروضة في الجلسة
    if (!sessionStorage.getItem('displayedNotifications')) {
        sessionStorage.setItem('displayedNotifications', JSON.stringify([]));
    }

    // التحقق من الإشعارات الجديدة
    App.checkNotifications();
};

/**
 * تهيئة الخريطة
 */
App.initMap = function () {
    if (typeof L === 'undefined') {
        console.error('Leaflet library غير محملة');
        return;
    }

    const mapContainer = document.getElementById('map');
    if (!mapContainer) {
        console.error('مخزن الخريطة غير موجود');
        return;
    }

    // إنشاء الخريطة باستخدام Leaflet
    App.map = L.map('map').setView(App.config.mapCenter, App.config.mapZoom);

    // إضافة طبقة الخريطة
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© OpenStreetMap contributors',
        maxZoom: 19,
        minZoom: 5
    }).addTo(App.map);

    // إضافة أزرار التحكم
    App.initMapControls();

    // إضافة marker للموقع الحالي إذا كان متاحاً
    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(
            function (position) {
                const pos = [position.coords.latitude, position.coords.longitude];

                App.map.setView(pos, 15);
                App.addMarker('user-location', pos, 'موقعك الحالي', 'user');
            },
            function (error) {
                console.log('تعذر الحصول على الموقع:', error);
            }
        );
    }

    // إضافة markers للمساجد
    App.loadMosques();

    // إضافة إمكانية تحديد موقع على الخريطة
    if (mapContainer.dataset.interactive === 'true') {
        App.map.on('click', function (e) {
            App.onMapClick(e.latlng);
        });
    }
};

/**
 * إعدادات تصميم الخريطة
 */
App.getMapStyles = function () {
    return [
        {
            featureType: 'poi.mosque',
            elementType: 'geometry',
            stylers: [{ color: '#2A9D8F' }]
        },
        {
            featureType: 'poi',
            elementType: 'labels.text.fill',
            stylers: [{ color: '#6C757D' }]
        }
    ];
};

/**
 * تهيئة أزرار التحكم في الخريطة
 */
App.initMapControls = function () {
    const mapContainer = document.getElementById('map');
    const controlsDiv = document.createElement('div');
    controlsDiv.className = 'leaflet-control-container';

    // إنشاء div للأزرار
    const controlDiv = document.createElement('div');
    controlDiv.className = 'leaflet-bar';

    // زر تحديد الموقع
    const locationBtn = document.createElement('button');
    locationBtn.innerHTML = '📍';
    locationBtn.className = 'leaflet-control-button';
    locationBtn.title = 'تحديد موقعي';
    locationBtn.addEventListener('click', App.getCurrentLocation);

    controlDiv.appendChild(locationBtn);
    controlsDiv.appendChild(controlDiv);

    // إضافة الأزرار إلى الخريطة
    const Control = L.Control.extend({
        options: {
            position: 'topleft'
        },
        onAdd: function (map) {
            return controlDiv;
        }
    });

    App.map.addControl(new Control());
};

/**
 * تحديد الموقع الحالي
 */
App.getCurrentLocation = function () {
    if (!navigator.geolocation) {
        App.showNotification('المتصفح لا يدعم تحديد الموقع', 'error');
        return;
    }

    App.showLoading(true);

    navigator.geolocation.getCurrentPosition(
        function (position) {
            const pos = {
                lat: position.coords.latitude,
                lng: position.coords.longitude
            };

            App.map.setCenter(pos);
            App.addMarker('current-location', pos, 'موقعك الحالي', 'current');
            App.showLoading(false);
        },
        function (error) {
            App.showLoading(false);
            let message = 'تعذر تحديد الموقع';
            if (error.code === 1) {
                message = 'تم رفض الإذن للوصول للموقع';
            } else if (error.code === 2) {
                message = 'الموقع غير متاح';
            } else if (error.code === 3) {
                message = 'انتهت مهلة تحديد الموقع';
            }
            App.showNotification(message, 'error');
        },
        {
            enableHighAccuracy: true,
            timeout: 10000,
            maximumAge: 60000
        }
    );
};

/**
 * إضافة marker على الخريطة
 */
App.addMarker = function (id, position, title, type = 'default') {
    if (!App.map) return;

    // إزالة marker موجود
    if (App.markers[id]) {
        App.map.removeLayer(App.markers[id]);
    }

    const icon = App.getMarkerIcon(type);

    // إنشاء marker باستخدام Leaflet
    const marker = L.marker(position, { icon: icon }).addTo(App.map);
    marker.bindPopup(`<div class="info-window"><h3>${title}</h3></div>`);

    App.markers[id] = marker;
    return marker;
};

/**
 * أيقونات الـ markers
 */
App.getMarkerIcon = function (type) {
    const iconUrls = {
        mosque: 'data:image/svg+xml;charset=UTF-8,' + encodeURIComponent(`
                <svg width="32" height="32" viewBox="0 0 32 32" xmlns="http://www.w3.org/2000/svg">
                    <circle cx="16" cy="16" r="12" fill="#2A9D8F" stroke="#ffffff" stroke-width="2"/>
                    <text x="16" y="20" text-anchor="middle" fill="white" font-family="Arial" font-size="16">🕌</text>
                </svg>
            `),
        driver: 'data:image/svg+xml;charset=UTF-8,' + encodeURIComponent(`
                <svg width="32" height="32" viewBox="0 0 32 32" xmlns="http://www.w3.org/2000/svg">
                    <circle cx="16" cy="16" r="12" fill="#198754" stroke="#ffffff" stroke-width="2"/>
                    <text x="16" y="20" text-anchor="middle" fill="white" font-family="Arial" font-size="16">🚗</text>
                </svg>
            `),
        user: 'data:image/svg+xml;charset=UTF-8,' + encodeURIComponent(`
                <svg width="32" height="32" viewBox="0 0 32 32" xmlns="http://www.w3.org/2000/svg">
                    <circle cx="16" cy="16" r="12" fill="#FFC107" stroke="#ffffff" stroke-width="2"/>
                    <text x="16" y="20" text-anchor="middle" fill="white" font-family="Arial" font-size="16">👤</text>
                </svg>
            `)
    };

    if (iconUrls[type]) {
        return L.icon({
            iconUrl: iconUrls[type],
            iconSize: [32, 32],
            iconAnchor: [16, 32],
            popupAnchor: [0, -32]
        });
    }

    return L.Icon.Default;
};

/**
 * إغلاق جميع نوافذ المعلومات
 */
App.closeAllInfoWindows = function () {
    // يمكن تحسين هذا لاحقاً
};

/**
 * التعامل مع النقر على الخريطة
 */
App.onMapClick = function (latlng) {
    const mapContainer = document.getElementById('map');

    // إذا كان هناك حقل latitude و longitude، قم بتحديثهما
    const latInput = document.querySelector('input[name="pickup_latitude"]');
    const lngInput = document.querySelector('input[name="pickup_longitude"]');

    if (latInput && lngInput) {
        latInput.value = latlng.lat;
        lngInput.value = latlng.lng;

        // إضافة marker مؤقت
        App.addMarker('selected-location', [latlng.lat, latlng.lng], 'نقطة الانطلاق', 'user');
    }
};

/**
 * تحميل بيانات المساجد
 */
App.loadMosques = async function () {
    try {
        const response = await fetch(`${App.config.apiBase}/locations.php?action=getMosques`);
        const mosques = await response.json();

        mosques.forEach(mosque => {
            if (mosque.lat && mosque.lng) {
                App.addMarker(
                    `mosque-${mosque.id}`,
                    [parseFloat(mosque.lat), parseFloat(mosque.lng)],
                    mosque.name,
                    'mosque'
                );
            }
        });
    } catch (error) {
        console.error('خطأ في تحميل المساجد:', error);
    }
};

/**
 * التحقق من صحة النموذج
 */
App.validateForm = function (form) {
    let isValid = true;
    const inputs = form.querySelectorAll('.form-input[required]');

    inputs.forEach(input => {
        const value = input.value.trim();
        const errorElement = input.parentElement.querySelector('.error-message');

        // إزالة رسالة الخطأ السابقة
        if (errorElement) {
            errorElement.remove();
        }

        // التحقق من الحقول المطلوبة
        if (!value) {
            App.showFieldError(input, 'هذا الحقل مطلوب');
            isValid = false;
            return;
        }

        // التحقق من البريد الإلكتروني
        if (input.type === 'email') {
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(value)) {
                App.showFieldError(input, 'البريد الإلكتروني غير صحيح');
                isValid = false;
                return;
            }
        }

        // التحقق من كلمة المرور
        if (input.type === 'password' && input.minLength) {
            if (value.length < input.minLength) {
                App.showFieldError(input, `كلمة المرور يجب أن تكون أكثر من ${input.minLength} أحرف`);
                isValid = false;
                return;
            }
        }

        // إزالة حالة الخطأ
        input.classList.remove('error');
    });

    return isValid;
};

/**
 * عرض خطأ في الحقل
 */
App.showFieldError = function (input, message) {
    input.classList.add('error');

    const errorElement = document.createElement('div');
    errorElement.className = 'error-message';
    errorElement.textContent = message;

    input.parentElement.appendChild(errorElement);
};

/**
 * عرض إشعار
 */
App.showNotification = function (message, type = 'info', duration = 5000) {
    // إنشاء معرف فريد للإشعار بناءً على المحتوى والنوع
    const notificationHash = `${message}_${type}`.replace(/\s+/g, '_');

    // التحقق من عدم عرض الإشعار مسبقاً في هذه الجلسة
    let displayedNotifications = JSON.parse(sessionStorage.getItem('displayedNotifications') || '[]');

    if (displayedNotifications.includes(notificationHash)) {
        return; // الإشعار معروض مسبقاً، لا تعرضه مرة أخرى
    }

    // إضافة الإشعار إلى قائمة المعروضة
    displayedNotifications.push(notificationHash);

    // الاحتفاظ بآخر 50 إشعار فقط لتجنب امتلاء التخزين
    if (displayedNotifications.length > 50) {
        displayedNotifications = displayedNotifications.slice(-50);
    }

    sessionStorage.setItem('displayedNotifications', JSON.stringify(displayedNotifications));

    const container = document.getElementById('notifications-container');
    if (!container) {
        console.warn('Notifications container not found');
        return;
    }

    const notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    notification.innerHTML = `
            <div class="notification-content">
                <span class="notification-message">${message}</span>
                <button class="notification-close">&times;</button>
            </div>
        `;

    // إضافة للإشعارات الموجودة
    const existingNotifications = container.querySelectorAll('.notification');
    if (existingNotifications.length > 0) {
        notification.style.marginTop = '10px';
    }

    container.appendChild(notification);

    // إزالة الإشعار بعد المدة المحددة
    setTimeout(() => {
        notification.remove();
    }, duration);

    // إغلاق يدوي
    const closeBtn = notification.querySelector('.notification-close');
    closeBtn.addEventListener('click', () => {
        notification.remove();
    });

    // إضافة تأثير الحركة
    setTimeout(() => {
        notification.classList.add('show');
    }, 100);
};

/**
 * عرض/إخفاء مؤشر التحميل
 */
App.showLoading = function (show, message = 'جاري التحميل...') {
    let loadingElement = document.getElementById('loading-overlay');

    if (show && !loadingElement) {
        loadingElement = document.createElement('div');
        loadingElement.id = 'loading-overlay';
        loadingElement.innerHTML = `
                <div class="loading-content">
                    <div class="spinner"></div>
                    <p>${message}</p>
                </div>
            `;
        document.body.appendChild(loadingElement);
    } else if (!show && loadingElement) {
        loadingElement.remove();
    }
};

/**
 * فتح نافذة منبثقة
 */
App.openModal = function (modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.add('show');
        document.body.style.overflow = 'hidden';
    }
};

/**
 * إغلاق النافذة المنبثقة
 */
App.closeModal = function () {
    const openModals = document.querySelectorAll('.modal.show');
    openModals.forEach(modal => {
        modal.classList.remove('show');
    });
    document.body.style.overflow = '';
};

/**
 * تحميل بيانات المستخدم
 */
App.loadUserData = async function () {
    try {
        const response = await fetch(`${App.config.apiBase}/user.php`);
        const userData = await response.json();
        // تحديث الواجهة ببيانات المستخدم
    } catch (error) {
        console.error('خطأ في تحميل بيانات المستخدم:', error);
    }
};

/**
 * بدء تتبع الموقع
 */
App.startTracking = function () {
    if (!App.currentUser || App.currentUser.role !== 'driver') {
        return;
    }

    // التحقق من إذن المستخدم
    if (!navigator.geolocation) {
        console.warn('المتصفح لا يدعم تحديد الموقع');
        return;
    }

    // بدء تتبع الموقع
    App.trackingInterval = setInterval(App.updateLocation, App.config.trackingInterval);

    // تحديث فوري
    App.updateLocation();
};

/**
 * تحديث موقع السائق
 */
App.updateLocation = function () {
    if (!navigator.geolocation) return;

    navigator.geolocation.getCurrentPosition(
        async function (position) {
            const locationData = {
                action: 'updateLocation',
                lat: position.coords.latitude,
                lng: position.coords.longitude,
                speed: position.coords.speed || 0,
                accuracy: position.coords.accuracy || 0
            };

            // محاولة الحصول على trip_id من الصفحة الحالية
            const urlParams = new URLSearchParams(window.location.search);
            const tripId = urlParams.get('trip_id') || urlParams.get('id');

            if (tripId) {
                locationData.trip_id = tripId;
            }

            try {
                // إرسال الموقع للخادم
                const response = await fetch(`${App.config.apiBase}/tracking.php`, {
                    method: 'POST',
                    credentials: 'include',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify(locationData)
                });

                if (!response.ok) {
                    console.warn(`Tracking update failed: ${response.status}`);
                }

                // تحديث الخريطة
                if (App.map && tripId) {
                    App.addMarker(
                        'driver-location',
                        [locationData.lat, locationData.lng],
                        'موقعك الحالي',
                        'driver'
                    );
                }
            } catch (error) {
                console.error('خطأ في إرسال الموقع:', error);
            }
        },
        function (error) {
            console.warn('خطأ في تحديث الموقع:', error);
        },
        {
            enableHighAccuracy: true,
            timeout: 10000,
            maximumAge: 30000
        }
    );
};

/**
 * التحقق من الإشعارات
 */
App.checkNotifications = function () {
    fetch(`${App.config.apiBase}/notifications.php`)
        .then(response => response.json())
        .then(notifications => {
            notifications.forEach(notification => {
                App.showNotification(notification.message, notification.type);
            });
        })
        .catch(error => {
            console.error('خطأ في التحقق من الإشعارات:', error);
        });
};

/**
 * دوال مساعدة للنماذج
 */

// إرسال نموذج AJAX
App.submitForm = function (form, callback) {
    const formData = new FormData(form);

    fetch(form.action, {
        method: 'POST',
        credentials: 'include',
        body: formData
    })
        .then(response => response.json())
        .then(data => {
            callback(data);
        })
        .catch(error => {
            console.error('خطأ في إرسال النموذج:', error);
            App.showNotification('حدث خطأ أثناء الإرسال', 'error');
        });
};

// تحديث حالة الطلب
App.updateRequestStatus = function (requestId, status, notes = '') {
    const data = {
        request_id: requestId,
        status: status,
        notes: notes
    };

    fetch(`${App.config.apiBase}/requests.php`, {
        method: 'PUT',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify(data)
    })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                App.showNotification('تم تحديث حالة الطلب بنجاح', 'success');
                location.reload();
            } else {
                App.showNotification(data.message || 'فشل في تحديث الحالة', 'error');
            }
        })
        .catch(error => {
            console.error('خطأ في تحديث حالة الطلب:', error);
            App.showNotification('حدث خطأ في التحديث', 'error');
        });
};

/**
 * دوال تحليل البيانات
 */

// حساب المسافة بين نقطتين
App.calculateDistance = function (lat1, lng1, lat2, lng2) {
    const R = 6371; // نصف قطر الأرض بالكيلومتر
    const dLat = App.deg2rad(lat2 - lat1);
    const dLng = App.deg2rad(lng2 - lng1);
    const a =
        Math.sin(dLat / 2) * Math.sin(dLat / 2) +
        Math.cos(App.deg2rad(lat1)) * Math.cos(App.deg2rad(lat2)) *
        Math.sin(dLng / 2) * Math.sin(dLng / 2);
    const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
    return R * c;
};

// تحويل الدرجات إلى راديان
App.deg2rad = function (deg) {
    return deg * (Math.PI / 180);
};

// تصدير الدوال للاستخدام العام
window.App = App;