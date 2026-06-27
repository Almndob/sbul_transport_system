<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>نظام سُبل - إدارة نقل المصلين للمساجد</title>
    
    <!-- Meta Tags -->
    <meta name="description" content="نظام سُبل لإدارة نقل المصلين للمساجد - خدمة موثوقة ومريحة لتوصيل المؤمنين لبيوت الله">
    <meta name="keywords" content="نقل, مساجد, صلاة, مصلين, سائقين, نظام إدارة">
    <meta name="author" content="فريق سُبل">
    
    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="assets/images/favicon.ico">
    
    <!-- CSS -->
    <link rel="stylesheet" href="assets/css/main.css">
    
    <!-- Leaflet CSS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
          integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY="
          crossorigin=""/>
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;600;700&family=IBM+Plex+Sans+Arabic:wght@400;500;600&display=swap" rel="stylesheet">
</head>
<body>
    <!-- شريط التنقل -->
    <nav class="navbar">
        <div class="container">
            <div class="navbar-brand">
                <span style="font-size: 28px; margin-left: 10px;">🕌</span>
                نظام سُبل
            </div>
            
            <ul class="navbar-nav">
                <li><a href="#home" class="nav-link">الرئيسية</a></li>
                <li><a href="#about" class="nav-link">حول النظام</a></li>
                <li><a href="#features" class="nav-link">المميزات</a></li>
                <li><a href="#contact" class="nav-link">اتصل بنا</a></li>
                <li><a href="login.php" class="btn btn-primary">تسجيل الدخول</a></li>
            </ul>
            
            <button class="navbar-toggle d-none" aria-label="القائمة">
                <span></span>
                <span></span>
                <span></span>
            </button>
        </div>
    </nav>

    <!-- القسم الرئيسي -->
    <section id="home" class="hero-section">
        <div class="container">
            <div class="hero-content fade-in">
                <h1 class="hero-title">نظام سُبل</h1>
                <h2 class="hero-title"> “وَيَهْدِيَكَ صِرَاطًا مُسْتَقِيمًا”</h2>

                <p class="hero-subtitle">
                    منصة ذكية لإدارة نقل المصلين إلى المساجد<br>
                    خدمة موثوقة وآمنة مع نظام تتبع مباشر
                </p>
                
                <div class="hero-actions">
                    <a href="login.php?role=prayer" class="btn btn-primary">
                        <span style="margin-left: 8px;">👤</span>
                        دخول كمصلي
                    </a>
                    <a href="login.php?role=driver" class="btn btn-secondary">
                        <span style="margin-left: 8px;">🚗</span>
                        دخول كسائق
                    </a>
                    <a href="login.php?role=admin" class="btn btn-secondary">
                        <span style="margin-left: 8px;">⚙️</span>
                        دخول كمسؤول
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- قسم حول النظام -->
    <section id="about" class="py-xl">
        <div class="container">
            <div class="text-center mb-lg">
                <h2>حول نظام سُبل</h2>
                <p class="text-large">
                    منصة إلكترونية متطورة تهدف إلى تسهيل وصول المصلين إلى المساجد<br>
                    من خلال نظام إدارة شامل ومتكامل
                </p>
            </div>
            
            <div class="dashboard-grid">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">
                            <span style="margin-left: 10px;">🎯</span>
                            هدفنا
                        </h3>
                    </div>
                    <p>
                        نسعى لتوفير خدمة نقل آمنة وموثوقة للمصلين، مع ضمان وصولهم للمساجد في الوقت المحدد
                        ودون عناء البحث عن وسيلة نقل.
                    </p>
                </div>
                
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">
                            <span style="margin-left: 10px;">👥</span>
                            المستفيدون
                        </h3>
                    </div>
                    <p>
                        <strong>المصلين:</strong> خدمة نقل مريحة وآمنة<br>
                        <strong>السائقين:</strong> مصدر دخل منتظم مع مرونة في العمل<br>
                        <strong>الوزارة:</strong> رقابة وإدارة شاملة للخدمة
                    </p>
                </div>
                
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">
                            <span style="margin-left: 10px;">🌟</span>
                            قيمنا
                        </h3>
                    </div>
                    <p>
                        نؤمن بالأمان والجودة والشفافية في خدمة المواطنين، مع احترام الوقت والكرامة
                        وتوفير أحدث التقنيات لخدمة الدين.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- قسم المميزات -->
    <section id="features" class="py-xl" style="background-color: var(--neutral-100);">
        <div class="container">
            <div class="text-center mb-lg">
                <h2>مميزات النظام</h2>
                <p>ميزات متطورة تجعل خدمة النقل أسهل وأأمن</p>
            </div>
            
            <div class="dashboard-grid">
                <div class="card text-center">
                    <div style="font-size: 48px; margin-bottom: 20px;">🗺️</div>
                    <h3 class="card-title">تتبع مباشر</h3>
                    <p>تتبع موقع السائق والمصلي في الوقت الفعلي عبر خرائط Google Maps</p>
                </div>
                
                <div class="card text-center">
                    <div style="font-size: 48px; margin-bottom: 20px;">⚡</div>
                    <h3 class="card-title">طلبات سريعة</h3>
                    <p>طلب سائق بخطوات بسيطة ومراجعة سريعة من قبل الوزارة</p>
                </div>
                
                <div class="card text-center">
                    <div style="font-size: 48px; margin-bottom: 20px;">🛡️</div>
                    <h3 class="card-title">أمان عالي</h3>
                    <p>نظام آمن مع تشفير البيانات وإدارة محترفة للصلاحيات</p>
                </div>
                
                <div class="card text-center">
                    <div style="font-size: 48px; margin-bottom: 20px;">📱</div>
                    <h3 class="card-title">متجاوب</h3>
                    <p>يعمل على جميع الأجهزة (هاتف، تابلت، كمبيوتر) بتجربة مستخدم متميزة</p>
                </div>
                
                <div class="card text-center">
                    <div style="font-size: 48px; margin-bottom: 20px;">📊</div>
                    <h3 class="card-title">تقارير شاملة</h3>
                    <p>إحصائيات وتقارير مفصلة لإدارة أفضل للخدمة</p>
                </div>
                
                <div class="card text-center">
                    <div style="font-size: 48px; margin-bottom: 20px;">🔔</div>
                    <h3 class="card-title">إشعارات فورية</h3>
                    <p>إشعارات مباشرة لحالة الطلبات والرحلات</p>
                </div>
            </div>
        </div>
    </section>

    <!-- قسم كيف يعمل النظام -->
    <section class="py-xl">
        <div class="container">
            <div class="text-center mb-lg">
                <h2>كيف تعمل الخدمة؟</h2>
                <p>خطوات بسيطة للحصول على خدمة النقل</p>
            </div>
            
            <div class="dashboard-grid">
                <div class="card text-center">
                    <div style="background: var(--primary-100); color: var(--primary-700); width: 60px; height: 60px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 24px; font-weight: bold; margin: 0 auto 20px;">1</div>
                    <h3 class="card-title">طلب النقل</h3>
                    <p>المصل يطلب خدمة النقل بتحديد موقعه والمسجد المرغوب</p>
                </div>
                
                <div class="card text-center">
                    <div style="background: var(--primary-100); color: var(--primary-700); width: 60px; height: 60px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 24px; font-weight: bold; margin: 0 auto 20px;">2</div>
                    <h3 class="card-title">مراجعة الطلب</h3>
                    <p>وزارة الأوقاف تراجع الطلب وتوافق عليه بناءً على المعايير</p>
                </div>
                
                <div class="card text-center">
                    <div style="background: var(--primary-100); color: var(--primary-700); width: 60px; height: 60px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 24px; font-weight: bold; margin: 0 auto 20px;">3</div>
                    <h3 class="card-title">تحديد السائق</h3>
                    <p>السائق المناسب يستلم الطلب ويبدأ الرحلة</p>
                </div>
                
                <div class="card text-center">
                    <div style="background: var(--primary-100); color: var(--primary-700); width: 60px; height: 60px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 24px; font-weight: bold; margin: 0 auto 20px;">4</div>
                    <h3 class="card-title">التتبع والرحلة</h3>
                    <p>تتبع مباشر للسائق والمصل حتى الوصول للمسجد</p>
                </div>
            </div>
        </div>
    </section>

    <!-- قسم الإحصائيات -->
    <section class="py-xl" style="background: linear-gradient(135deg, var(--primary-500) 0%, var(--primary-700) 100%); color: white;">
        <div class="container">
            <div class="dashboard-grid">
                <div class="text-center">
                    <div style="font-size: 48px; font-weight: bold; margin-bottom: 10px;">1000+</div>
                    <div style="font-size: 18px; opacity: 0.9;">مصلي مسجل</div>
                </div>
                
                <div class="text-center">
                    <div style="font-size: 48px; font-weight: bold; margin-bottom: 10px;">150+</div>
                    <div style="font-size: 18px; opacity: 0.9;">سائق متعاون</div>
                </div>
                
                <div class="text-center">
                    <div style="font-size: 48px; font-weight: bold; margin-bottom: 10px;">5000+</div>
                    <div style="font-size: 18px; opacity: 0.9;">رحلة مكتملة</div>
                </div>
                
                <div class="text-center">
                    <div style="font-size: 48px; font-weight: bold; margin-bottom: 10px;">99%</div>
                    <div style="font-size: 18px; opacity: 0.9;">رضا العملاء</div>
                </div>
            </div>
        </div>
    </section>

    <!-- قسم اتصل بنا -->
    <section id="contact" class="py-xl">
        <div class="container">
            <div class="text-center mb-lg">
                <h2>تواصل معنا</h2>
                <p>نحن هنا لخدمتكم على مدار الساعة</p>
            </div>
            
            <div class="dashboard-grid">
                <div class="card text-center">
                    <div style="font-size: 48px; margin-bottom: 20px;">📞</div>
                    <h3 class="card-title">هاتف</h3>
                    <p>920000000</p>
                </div>
                
                <div class="card text-center">
                    <div style="font-size: 48px; margin-bottom: 20px;">📧</div>
                    <h3 class="card-title">بريد إلكتروني</h3>
                    <p>info@sbul.sa</p>
                </div>
                
                <div class="card text-center">
                    <div style="font-size: 48px; margin-bottom: 20px;">🏢</div>
                    <h3 class="card-title">العنوان</h3>
                    <p>الرياض، المملكة العربية السعودية</p>
                </div>
            </div>
        </div>
    </section>

    <!-- الفوتر -->
    <footer style="background: var(--neutral-900); color: white; padding: var(--space-xl) 0; text-align: center;">
        <div class="container">
            <div class="mb-lg">
                <div style="font-size: 24px; font-weight: bold; margin-bottom: 10px;">
                    <span style="margin-left: 10px;">🕌</span>
                    نظام سُبل
                </div>
                <p style="opacity: 0.8;">منصة إدارة نقل المصلين للمساجد</p>
            </div>
            
            <div style="border-top: 1px solid rgba(255,255,255,0.1); padding-top: var(--space-md);">
                <p>&copy; 2025 نظام سُبل. جميع الحقوق محفوظة.</p>
                <p style="font-size: 14px; opacity: 0.7; margin-top: 10px;">
                    تطوير MiniMax Agent
                </p>
            </div>
        </div>
    </footer>

    <!-- CSS إضافي للتصميم المتجاوب -->
    <style>
        .py-xl {
            padding: var(--space-xxxl) 0;
        }
        
        .text-large {
            font-size: 18px;
            color: var(--neutral-500);
        }
        
        .hero-content {
            max-width: 800px;
            margin: 0 auto;
        }
        
        /* تحسينات الجوال */
        @media (max-width: 768px) {
            .navbar-nav {
                position: absolute;
                top: 100%;
                left: 0;
                right: 0;
                background: var(--neutral-100);
                flex-direction: column;
                padding: var(--space-md);
                box-shadow: var(--shadow-md);
                display: none;
            }
            
            .navbar-nav.show {
                display: flex;
            }
            
            .navbar-toggle {
                display: flex;
                flex-direction: column;
                background: none;
                border: none;
                cursor: pointer;
                padding: var(--space-xs);
            }
            
            .navbar-toggle span {
                width: 25px;
                height: 3px;
                background: var(--neutral-900);
                margin: 3px 0;
                transition: var(--transition-fast);
            }
            
            .d-none {
                display: none !important;
            }
            
            .hero-actions {
                flex-direction: column;
                align-items: center;
                gap: var(--space-sm);
            }
            
            .hero-actions .btn {
                width: 100%;
                max-width: 250px;
            }
        }
    </style>

    <!-- JavaScript -->
    <script src="assets/js/main.js"></script>
    
    <!-- Google Maps API -->
    <!-- <script async defer src="https://maps.googleapis.com/maps/api/js?key=YOUR_API_KEY&callback=initMap"></script> -->
    
    <script>
        // تهيئة الخريطة
        function initMap() {
            App.initMap();
        }
        
        // تحسين التمرير السلس
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });
        
        // تأثير الظهور عند التمرير
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };
        
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('fade-in');
                }
            });
        }, observerOptions);
        
        // مراقبة جميع البطاقات
        document.querySelectorAll('.card').forEach(card => {
            observer.observe(card);
        });
    </script>
    
    <!-- Leaflet JavaScript -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
            integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo="
            crossorigin=""></script>
</body>
</html>