function initClinicSettings() {
    const clinicForm = document.querySelector("body.clinic-page form");
    const savedAlert = document.getElementById("savedAlert");
    if (!clinicForm || !savedAlert) return;

    clinicForm.addEventListener("submit", function (e) {
        e.preventDefault();
        savedAlert.classList.remove("d-none");
    });
}



/** daily routine */
function initSeniorMode() {
    if (localStorage.getItem("seniorMode") === "true") {
        document.body.classList.add("senior-mode");
    }
}

function initDailyRoutinePage() {
    const routineForm = document.getElementById("routine-form");
    const successMsg = document.getElementById("routine-success-msg");
    if (!routineForm || !successMsg) return;

    routineForm.addEventListener("submit", function (e) {
        e.preventDefault();
        successMsg.classList.remove("d-none");
        window.scrollTo({ top: 0, behavior: "smooth" });
    });
}

document.addEventListener("DOMContentLoaded", function () {
    initSeniorMode();
    initClinicSettings();
    initDailyRoutinePage();
    initDepartmentPage();
    initDoctorDashboard();
    initForgotPasswordPage();
    initLoginPage();
    initNewReadingPage();
    initPatientDashboard();
    initPatientProfilePage();
    initPatientRecordPage();
    initSecretaryDashboard();
    initSettingsPage();
    initSignUpPage();
    initTimelinePage();
    initUploadPrescriptionPage();
    initWelcomePage();
    initSignUpPage();

});

/** department */
function initDepartmentPage() {
    const deptTitleEl = document.getElementById("deptTitle");
    const tbody = document.getElementById("deptTableBody");
    if (!deptTitleEl || !tbody) return;

    const departments = {
        heart_vascular: {
            canBook: true,
            title: "قسم القلب والأوعية الدموية",
            doctor: "إشراف: د. رامي الخالدي - استشاري أمراض القلب والشرايين",
            icon: '<i class="bi bi-heart-pulse"></i>',
            ai: "بناءً على بيانات التوأم الرقمي، مؤشرات الدورة الدموية وضغط الشرايين لديك مستقرة جداً خلال آخر 14 يوماً.",
            tips: [
                "مارس المشي السريع 30 دقيقة يومياً.",
                "قلل من الصوديوم والأطعمة المالحة.",
                "قِس الضغط في نفس التوقيت يومياً.",
            ],
            rows: [
                {
                    name: "ضغط الدم الانقباضي/الانبساطي",
                    val: "120/80 mmHg",
                    date: "15/11/2026",
                    status: "طبيعي",
                    badge: "bg-success",
                },
                {
                    name: "معدل نبض القلب أثناء الراحة",
                    val: "72 bpm",
                    date: "12/11/2026",
                    status: "ممتاز",
                    badge: "bg-success",
                },
            ],
        },
        diabetes: {
            canBook: true,
            title: "قسم الباطنية والسكري",
            doctor: "إشراف: د. سارة المنصور - أخصائية الغدد الصماء والسكري",
            icon: '<i class="bi bi-capsule"></i>',
            ai: "مستويات السكر الصائم والتراكمي ضمن النطاق الآمن. استمرارك على مواعيد الجرعات ساهم في استقرار المنحنى.",
            tips: [
                "اشرب كميات كافية من الماء.",
                "تجنب المشروبات المحلاة والعصائر الصناعية.",
                "التزم بموعد جرعة الدواء بعد الإفطار.",
            ],
            rows: [
                {
                    name: "فحص السكر الصائم",
                    val: "104 mg/dL",
                    date: "16/11/2026",
                    status: "طبيعي",
                    badge: "bg-success",
                },
                {
                    name: "السكر التراكمي (HbA1c)",
                    val: "6.3%",
                    date: "01/11/2026",
                    status: "مسيطر عليه",
                    badge: "bg-primary",
                },
            ],
        },
        labs: {
            canBook: false,
            title: "قسم الفحوصات المخبرية",
            doctor: "إشراف: مختبرات Somo, Cura المركزية",
            icon: '<i class="bi bi-activity"></i>',
            ai: "تحليل نتائج المختبر الأخيرة يظهر توازناً ممتازاً في مكونات الدم والفيتامينات الأساسية دون مؤشرات التهاب.",
            tips: [
                "الصيام 8-12 ساعة قبل فحوصات الدهون والسكر.",
                "احفظ نسخ التقارير الرقمية للمقارنة الدورية.",
            ],
            rows: [
                {
                    name: "صورة الدم الكاملة (CBC)",
                    val: "سليم",
                    date: "10/11/2026",
                    status: "طبيعي",
                    badge: "bg-success",
                },
                {
                    name: "فيتامين د (Vitamin D)",
                    val: "36 ng/mL",
                    date: "10/11/2026",
                    status: "مقبول",
                    badge: "bg-info",
                },
            ],
        },
        prescriptions: {
            canBook: false,
            title: "قسم الروشتات والوصفات الطبية (OCR)",
            doctor: "وحدة القراءة الذكية للوصفات وتنبيهات الجرعات",
            icon: '<i class="bi bi-file-medical"></i>',
            ai: "تم مسح جميع الوصفات المرفوعة عبر تقنية OCR والتأكد من عدم وجود تعارض دوائي بين الأدوية المصروفة.",
            tips: [
                "تأكد من وضوح الإضاءة عند تصوير الروشتة.",
                "لا توقف أي مضاد حيوي قبل إتمام المدة المحددة.",
            ],
            rows: [
                {
                    name: "روشتة #108 - Vitamin D3 5000",
                    val: "حبة واحدة بعد الغداء",
                    date: "14/11/2026",
                    status: "مؤكد OCR",
                    badge: "bg-success",
                },
                {
                    name: "روشتة #105 - Panadol Extra",
                    val: "عند اللزوم",
                    date: "05/11/2026",
                    status: "مؤكد OCR",
                    badge: "bg-success",
                },
            ],
        },
        general_heart: {
            canBook: true,
            title: "قسم أمراض القلب العام",
            doctor: "إشراف: د. رامي الخالدي",
            icon: '<i class="bi bi-heart-fill"></i>',
            ai: "تخطيط القلب الأخير وفحص الإيكو يظهران كفاءة عالية لعضلة القلب وانتظاماً تاماً في النبض.",
            tips: [
                "تجنب الإجهاد البدني المفاجئ.",
                "احرص على النوم 7-8 ساعات ليلاً.",
            ],
            rows: [
                {
                    name: "تخطيط القلب الكهربائي (ECG)",
                    val: "إيقاع منتظم",
                    date: "02/11/2026",
                    status: "سليم",
                    badge: "bg-success",
                },
                {
                    name: "كفاءة عضلة القلب (EF)",
                    val: "65%",
                    date: "02/11/2026",
                    status: "ممتاز",
                    badge: "bg-success",
                },
            ],
        },
        blood_pressure: {
            canBook: false,
            title: "قسم ضغط الدم",
            doctor: "إشراف: وحدة متابعة الضغط المزمن",
            icon: '<i class="bi bi-speedometer2"></i>',
            ai: "متوسط قراءات الضغط الصباحية والمسائية مستقر جداً ولا يشير إلى أي ارتفاعات مفاجئة.",
            tips: [
                "ارتاح 5 دقائق قبل أخذ القراءة.",
                "تجنب الكافيين قبل قياس الضغط بنصف ساعة.",
            ],
            rows: [
                {
                    name: "قياس الضغط الصباحي",
                    val: "118/76 mmHg",
                    date: "16/11/2026",
                    status: "مثالي",
                    badge: "bg-success",
                },
                {
                    name: "قياس الضغط المسائي",
                    val: "122/80 mmHg",
                    date: "15/11/2026",
                    status: "طبيعي",
                    badge: "bg-success",
                },
            ],
        },
        kidney: {
            canBook: true,
            title: "قسم أمراض الكلى",
            doctor: "إشراف: د. طارق العلي - أخصائي أمراض الكلى",
            icon: '<i class="bi bi-shield-plus"></i>',
            ai: "معدلات الكرياتينين واليوريا في الدم ضمن الحدود الطبيعية، مما يعكس كفاءة ممتازة في وظائف الترشيح الكلوي.",
            tips: [
                "اشرب 8 أكواب من الماء يومياً على الأقل.",
                "تجنب الإفراط في المسكنات دون استشارة الطبيب.",
            ],
            rows: [
                {
                    name: "فحص الكرياتينين (Creatinine)",
                    val: "0.88 mg/dL",
                    date: "08/11/2026",
                    status: "طبيعي",
                    badge: "bg-success",
                },
                {
                    name: "فحص اليوريا (BUN)",
                    val: "15 mg/dL",
                    date: "08/11/2026",
                    status: "طبيعي",
                    badge: "bg-success",
                },
            ],
        },
        liver: {
            canBook: true,
            title: "قسم الكبد والمرارة",
            doctor: "إشراف: د. محمود حداد - أخصائي الجهاز الهضمي والكبد",
            icon: '<i class="bi bi-clipboard2-pulse"></i>',
            ai: "إنزيمات الكبد طبيعية تماماً وصورة السونار تؤكد سلامة المرارة وخلوها من أي التهابات أو حصوات.",
            tips: [
                "قلل من الدهون المشبعة والأطعمة المقلية.",
                "أكثر من الخضروات الورقية والألياف.",
            ],
            rows: [
                {
                    name: "إنزيمات الكبد (ALT / AST)",
                    val: "24 / 22 U/L",
                    date: "04/11/2026",
                    status: "طبيعي",
                    badge: "bg-success",
                },
                {
                    name: "سونار البطن والمرارة",
                    val: "لا توجد حصوات",
                    date: "04/11/2026",
                    status: "سليم",
                    badge: "bg-success",
                },
            ],
        },
    };

    const urlParams = new URLSearchParams(window.location.search);
    const deptType = urlParams.get("type") || "heart_vascular";
    const currentDept = departments[deptType] || departments.heart_vascular;

    const bookBtn = document.getElementById("bookDeptBtn");
    if (bookBtn) {
        bookBtn.style.display = currentDept.canBook === false ? "none" : "inline-block";
    }

    deptTitleEl.innerText = currentDept.title;

    const deptDoctorEl = document.getElementById("deptDoctor");
    if (deptDoctorEl) deptDoctorEl.innerText = currentDept.doctor;

    const deptIconEl = document.getElementById("deptIcon");
    if (deptIconEl) deptIconEl.innerHTML = currentDept.icon;

    const deptAIEl = document.getElementById("deptAIAnalysis");
    if (deptAIEl) deptAIEl.innerText = currentDept.ai;

    const tipsList = document.getElementById("deptTips");
    if (tipsList) {
        tipsList.innerHTML = "";
        currentDept.tips.forEach((tip) => {
            tipsList.innerHTML += `<li class="mb-1">${tip}</li>`;
        });
    }

    tbody.innerHTML = "";
    currentDept.rows.forEach((r) => {
        tbody.innerHTML += `
            <tr>
                <td class="fw-semibold">${r.name}</td>
                <td>${r.val}</td>
                <td class="text-muted small">${r.date}</td>
                <td><span class="badge ${r.badge} bg-opacity-10 text-dark px-2 py-1">${r.status}</span></td>
            </tr>
        `;
    });

    const newReadingForm = document.getElementById("newReadingForm");
    if (newReadingForm) {
        newReadingForm.addEventListener("submit", function (e) {
            e.preventDefault();
            const nameInput = document.getElementById("readingName");
            const valInput = document.getElementById("readingValue");
            if (!nameInput || !valInput) return;

            const name = nameInput.value;
            const val = valInput.value;
            const today = new Date().toLocaleDateString("en-GB");

            tbody.insertAdjacentHTML(
                "afterbegin",
                `
                <tr>
                    <td class="fw-semibold">${name}</td>
                    <td>${val}</td>
                    <td class="text-muted small">${today}</td>
                    <td><span class="badge bg-danger bg-opacity-10 text-custom-pink px-2 py-1">مضاف حديثاً</span></td>
                </tr>
            `
            );

            this.reset();
            const addModalEl = document.getElementById("addReadingModal");
            if (addModalEl && window.bootstrap) {
                const modalInstance = bootstrap.Modal.getInstance(addModalEl);
                if (modalInstance) modalInstance.hide();
            }
        });
    }

    const bookDeptForm = document.getElementById("bookDeptForm");
    if (bookDeptForm) {
        bookDeptForm.addEventListener("submit", function (e) {
            e.preventDefault();
            alert("تم إرسال طلب حجز الموعد بنجاح!");
            const bookModalEl = document.getElementById("bookDeptModal");
            if (bookModalEl && window.bootstrap) {
                const modalInstance = bootstrap.Modal.getInstance(bookModalEl);
                if (modalInstance) modalInstance.hide();
            }
        });
    }
}

/* doctor-dashboard */
function initDoctorDashboard() {
    const appointmentsTable = document.getElementById("appointmentsTable");
    const searchInput = document.getElementById("appointmentSearch");
    const markReadBtn = document.getElementById("markReadBtn");

    if (!appointmentsTable && !searchInput && !markReadBtn) return;

    function updateAppointmentStatus(badgeId, label, badgeClasses) {
        const badge = document.getElementById(badgeId);
        if (!badge) return;
        badge.className = `badge ${badgeClasses} px-2 py-1 rounded-pill`;
        badge.style.fontSize = "0.78rem";
        badge.textContent = label;
    }

    function markNotificationsRead() {
        const dot = document.getElementById("notifDot");
        const badge = document.getElementById("notifBadge");
        if (dot) dot.classList.add("d-none");
        if (badge) badge.textContent = "مقروء (0)";
    }

    function filterAppointments() {
        if (!searchInput || !appointmentsTable) return;
        const query = searchInput.value.toLowerCase().trim();
        const rows = appointmentsTable.querySelectorAll("tbody tr");
        rows.forEach((row) => {
            const text = row.textContent.toLowerCase();
            row.style.display = text.includes(query) ? "" : "none";
        });
    }

    if (markReadBtn) {
        markReadBtn.addEventListener("click", markNotificationsRead);
    }

    if (searchInput) {
        searchInput.addEventListener("input", filterAppointments);
        searchInput.addEventListener("keyup", filterAppointments);
    }

    if (appointmentsTable) {
        appointmentsTable.addEventListener("click", function (e) {
            const btn = e.target.closest("[data-status-target]");
            if (!btn) return;
            const targetId = btn.getAttribute("data-status-target");
            const label = btn.getAttribute("data-status-label");
            const classes = btn.getAttribute("data-status-classes");
            updateAppointmentStatus(targetId, label, classes);
        });
    }
}

/**forgot-password */
function initForgotPasswordPage() {
    const form = document.getElementById("forgotPasswordForm");
    if (!form) return;

    form.addEventListener("submit", function (e) {
        e.preventDefault();
        alert("تم إرسال رابط استعادة كلمة المرور إلى بريدك الإلكتروني بنجاح!");
        window.location.href = "llogin.html";
    });
}

/**llogin */
function initLoginPage() {
    const selectedRoleText = document.getElementById("selectedRoleText");
    if (!selectedRoleText) return;

    const roleItems = document.querySelectorAll("[data-role-value]");
    roleItems.forEach((item) => {
        item.addEventListener("click", function (e) {
            e.preventDefault();
            const value = this.getAttribute("data-role-value");
            if (value) {
                selectedRoleText.innerText = value;
            }
        });
    });
}

/**new reading */
function initNewReadingPage() {
    if (localStorage.getItem("seniorMode") === "true") {
        document.body.classList.add("senior-mode");
    }

    const readingForm = document.getElementById("reading-form");
    if (!readingForm) return;

    readingForm.addEventListener("submit", function (event) {
        event.preventDefault();
        const bpInput = document.getElementById("blood-pressure");
        const sugarInput = document.getElementById("blood-sugar");
        const successText = document.getElementById("reading-success-text");
        const successAlert = document.getElementById("reading-success-alert");

        const bp = bpInput ? bpInput.value : "";
        const sugar = sugarInput ? sugarInput.value : "";

        if (successText) {
            successText.innerText =
                `تم حفظ قراءة الضغط (${bp}) والسكر (${sugar}) بنجاح! سيتم تحديث تقرير التوأم الرقمي بناءً عليها.`;
        }
        if (successAlert) {
            successAlert.classList.remove("d-none");
        }
        window.scrollTo({ top: 0, behavior: "smooth" });
    });
}

/**patient dashboard */
function initPatientDashboard() {
    const welcomeEl = document.getElementById("welcome-user-name");
    const seniorModeBtn = document.getElementById("senior-mode-btn");
    const riskSimBtn = document.getElementById("toggle-risk-sim-btn");
    const chatbotToggleBtn = document.getElementById("chatbot-toggle-btn");
    const chatbotCloseBtn = document.getElementById("chatbot-close-btn");
    const chatbotWindow = document.getElementById("chatbot-window");
    const contactForm = document.getElementById("secretary-contact-form");

    const routineModalEl = document.getElementById("dailyRoutineModal");
    const newReadingModalEl = document.getElementById("newReadingModal");
    const prescriptionModalEl = document.getElementById("uploadPrescriptionModal");
    const deptDetailsModalEl = document.getElementById("departmentDetailsModal");

    const isPatientDashboardPage =
        document.body.classList.contains("patient-dashboard-page") ||
        Boolean(welcomeEl || seniorModeBtn || riskSimBtn || chatbotWindow || contactForm);

    if (!isPatientDashboardPage) return;

    const fullName = localStorage.getItem("userName") || "مستخدم Somo, Cura";
    const firstName = fullName.split(" ")[0];
    if (welcomeEl) {
        welcomeEl.innerText = `مرحباً بك، ${firstName} 👋`;
    }

    function applySeniorModeUI() {
        const isSenior = document.body.classList.contains("senior-mode");
        if (!seniorModeBtn) return;
        if (isSenior) {
            seniorModeBtn.classList.remove("btn-outline-secondary");
            seniorModeBtn.classList.add("btn-dark");
            seniorModeBtn.innerHTML = `<i class="bi bi-eye-slash-fill me-1"></i> إيقاف وضع كبار السن`;
        } else {
            seniorModeBtn.classList.remove("btn-dark");
            seniorModeBtn.classList.add("btn-outline-secondary");
            seniorModeBtn.innerHTML = `<i class="bi bi-eye-fill me-1"></i> وضع كبار السن (Senior Mode)`;
        }
    }

    if (localStorage.getItem("seniorMode") === "true") {
        document.body.classList.add("senior-mode");
    }
    applySeniorModeUI();

    if (seniorModeBtn) {
        seniorModeBtn.addEventListener("click", function () {
            document.body.classList.toggle("senior-mode");
            localStorage.setItem(
                "seniorMode",
                document.body.classList.contains("senior-mode") ? "true" : "false"
            );
            applySeniorModeUI();
        });
    }

    let isSimulatedRisk = false;
    if (riskSimBtn) {
        riskSimBtn.addEventListener("click", function () {
            isSimulatedRisk = !isSimulatedRisk;
            const badge = document.getElementById("risk-status-badge");
            const card = document.getElementById("ai-risk-card");
            const iconBox = document.getElementById("ai-risk-icon-box");
            const title = document.getElementById("ai-risk-title");
            const desc = document.getElementById("ai-risk-desc");

            if (isSimulatedRisk) {
                if (badge) {
                    badge.className = "badge badge-risk-high px-3 py-2 rounded-pill fw-bold";
                    badge.innerHTML = `<i class="bi bi-exclamation-triangle-fill me-1"></i> خطر محتمل (Potential Risk)`;
                }
                if (card) {
                    card.className = "card-custom p-3 border-danger";
                    card.style.backgroundColor = "#fef2f2";
                }
                if (iconBox) {
                    iconBox.className =
                        "bg-danger text-white p-3 rounded-circle fs-4 d-flex align-items-center justify-content-center";
                    iconBox.innerHTML = `<i class="bi bi-exclamation-triangle"></i>`;
                }
                if (title) {
                    title.innerText = "حالة النظام التنبؤي: خطر محتمل (Potential Risk)";
                }
                if (desc) {
                    desc.innerText =
                        "تم رصد تغير طفيف في مؤشرات ضغط الدم والنشاط. يرجى مراجعة الطبيب أو التواصل مع السكرتيرة فوراً.";
                }
            } else {
                if (badge) {
                    badge.className = "badge badge-risk-low px-3 py-2 rounded-pill fw-bold";
                    badge.innerHTML = `<i class="bi bi-shield-check me-1"></i> الحالة مستقرة (Stable)`;
                }
                if (card) {
                    card.className = "card-custom p-3 border-success";
                    card.style.backgroundColor = "#f0fdf4";
                }
                if (iconBox) {
                    iconBox.className =
                        "bg-success text-white p-3 rounded-circle fs-4 d-flex align-items-center justify-content-center";
                    iconBox.innerHTML = `<i class="bi bi-shield-check"></i>`;
                }
                if (title) {
                    title.innerText = "حالة النظام التنبؤي: مستقر (Stable)";
                }
                if (desc) {
                    desc.innerText =
                        "لا توجد مؤشرات خطر حالية. العوامل الحيوية ضمن النطاق الطبيعي الآمن.";
                }
            }
        });
    }

    function toggleChatbotWindow() {
        if (!chatbotWindow) return;
        if (chatbotWindow.style.display === "none" || chatbotWindow.style.display === "") {
            chatbotWindow.style.display = "block";
        } else {
            chatbotWindow.style.display = "none";
        }
    }

    if (chatbotToggleBtn) {
        chatbotToggleBtn.addEventListener("click", toggleChatbotWindow);
    }
    if (chatbotCloseBtn) {
        chatbotCloseBtn.addEventListener("click", toggleChatbotWindow);
    }

    if (routineModalEl) {
        const routineForm = routineModalEl.querySelector("form");
        if (routineForm) {
            routineForm.addEventListener("submit", function (event) {
                event.preventDefault();
                const instance = bootstrap.Modal.getInstance(routineModalEl);
                if (instance) instance.hide();
                alert("تم تسجيل الروتين اليومي بنجاح!");
            });
        }
    }

    if (newReadingModalEl) {
        const readingForm = newReadingModalEl.querySelector("form");
        if (readingForm) {
            readingForm.addEventListener("submit", function (event) {
                event.preventDefault();
                const instance = bootstrap.Modal.getInstance(newReadingModalEl);
                if (instance) instance.hide();
                alert("تم حفظ القراءة بنجاح!");
            });
        }
    }

    if (prescriptionModalEl) {
        const prescriptionForm = prescriptionModalEl.querySelector("form");
        if (prescriptionForm) {
            prescriptionForm.addEventListener("submit", function (event) {
                event.preventDefault();
                const instance = bootstrap.Modal.getInstance(prescriptionModalEl);
                if (instance) instance.hide();
                alert("تم رفع الوصفة بنجاح! جاري استخراج الأدوية عبر تقنية التعرف الضوئي (OCR)...");
            });
        }
    }

    const departmentsData = {
        diabetes: {
            title: "قسم الباطنية والسكري",
            readings: `
                <tr><td>2026-11-15</td><td>سكر صائم</td><td class="fw-bold">95 mg/dL</td><td><span class="badge bg-success-subtle text-success">طبيعي</span></td></tr>
                <tr><td>2026-11-12</td><td>سكر بعد الأكل بساعتين</td><td class="fw-bold">138 mg/dL</td><td><span class="badge bg-success-subtle text-success">ممتاز</span></td></tr>
                <tr><td>2026-11-08</td><td>سكر تراكمي (HbA1c)</td><td class="fw-bold">6.1%</td><td><span class="badge bg-warning-subtle text-warning-emphasis">مستقر</span></td></tr>
            `,
            tips: `
                <li class="mb-1"><strong>النظام الغذائي:</strong> تجنب السكريات البسيطة، المشروبات الغازية، والخبز الأبيض، واستبدلها بالحبوب الكاملة والخضروات الورقية.</li>
                <li class="mb-1"><strong>النشاط البدني:</strong> المشي السريع لمدة 30 دقيقة يومياً بعد الوجبات يساعد بشكل مباشر في تحسين حساسية الإنسولين.</li>
                <li><strong>المتابعة:</strong> حافظ على شرب الماء بانتظام وقياس السكر في نفس المواعيد أسبوعياً.</li>
            `,
            doctors: ["د. أحمد المنصور - استشاري غدد صماء وسكري", "د. سارة العلي - أخصائية باطنية"]
        },
        cardio: {
            title: "قسم القلب والأوعية الدموية",
            readings: `
                <tr><td>2026-11-16</td><td>ضغط الدم</td><td class="fw-bold">120 / 80</td><td><span class="badge bg-success-subtle text-success">مثالي</span></td></tr>
                <tr><td>2026-11-13</td><td>نبض القلب (أثناء الراحة)</td><td class="fw-bold">74 bpm</td><td><span class="badge bg-success-subtle text-success">طبيعي</span></td></tr>
                <tr><td>2026-11-09</td><td>ضغط الدم المسائي</td><td class="fw-bold">128 / 84</td><td><span class="badge bg-success-subtle text-success">ضمن المعدل</span></td></tr>
            `,
            tips: `
                <li class="mb-1"><strong>تقليل الصوديوم:</strong> قلل من الملح والمخللات والأطعمة المعلبة للحفاظ على استقرار ضغط الدم.</li>
                <li class="mb-1"><strong>التوأم التنبؤي:</strong> مؤشراتك الحيوية مستقرة؛ الاستمرار على جدول المشي الصباحي يعزز كفاءة الدورة الدموية.</li>
                <li><strong>الراحة:</strong> احرص على النوم المنتظم (7-8 ساعات) وتجنب التوتر المفاجئ.</li>
            `,
            doctors: ["د. طارق الخطيب - استشاري أمراض القلب", "د. ليلى حسن - أخصائية أوعية دموية"]
        },
        lab: {
            title: "قسم الفحوصات المخبرية والتحاليل",
            readings: `
        <tr><td>2026-11-10</td><td>فيتامين د (Vitamin D)</td><td class="fw-bold">34 ng/mL</td><td><span class="badge bg-success-subtle text-success">مقبول</span></td></tr>
        <tr><td>2026-11-10</td><td>صورة الدم الكاملة (CBC)</td><td class="fw-bold">13.8 g/dL</td><td><span class="badge bg-success-subtle text-success">طبيعي</span></td></tr>
        <tr><td>2026-11-01</td><td>وظائف الكلى (Creatinine)</td><td class="fw-bold">0.9 mg/dL</td><td><span class="badge bg-success-subtle text-success">سليم</span></td></tr>
    `,
            tips: `
        <li class="mb-1"><strong>تحضيرات الفحص:</strong> في حال حجز فحص دهون أو سكر صائم، يُنصح بالصيام من 8 إلى 12 ساعة (يُسمح بشرب الماء فقط).</li>
        <li><strong>المكملات:</strong> الاستمرار على جرعة فيتامين د الموصوفة في جدول الأدوية يحافظ على مستواه الطبيعي.</li>
    `,
            doctors: ["د. ماهر عبد الله - استشاري علم الأمراض والمختبرات", "د. ريم سعيد - أخصائية المختبرات الطبية"]
        }
    };

    window.openDepartmentDetails = function (deptKey) {
        const data = departmentsData[deptKey];
        if (!data || !deptDetailsModalEl) return;

        const titleEl = document.getElementById("dept-modal-title");
        const tableEl = document.getElementById("dept-readings-table");
        const tipsEl = document.getElementById("dept-ai-tips");
        const doctorSelect = document.getElementById("dept-doctor-select");

        if (titleEl) titleEl.innerText = data.title;
        if (tableEl) tableEl.innerHTML = data.readings;
        if (tipsEl) tipsEl.innerHTML = data.tips;
        if (doctorSelect) {
            doctorSelect.innerHTML = data.doctors
                .map((doc) => `<option value="${doc}">${doc}</option>`)
                .join("");
        }

        const modal = new bootstrap.Modal(deptDetailsModalEl);
        modal.show();
    };

    if (deptDetailsModalEl) {
        const bookingForm = deptDetailsModalEl.querySelector("form");
        if (bookingForm) {
            bookingForm.addEventListener("submit", function (event) {
                event.preventDefault();
                const titleEl = document.getElementById("dept-modal-title");
                const doctorSelect = document.getElementById("dept-doctor-select");
                const deptName = titleEl ? titleEl.innerText : "";
                const doctorName = doctorSelect ? doctorSelect.value : "";

                const instance = bootstrap.Modal.getInstance(deptDetailsModalEl);
                if (instance) instance.hide();
                alert(`تم تأكيد حجز موعدك بنجاح!\nالقسم: ${deptName}\nالطبيب/الموعد: ${doctorName}`);
            });
        }
    }

    if (contactForm) {
        contactForm.addEventListener("submit", function (event) {
            event.preventDefault();
            alert("تم إرسال رسالتك إلى السكرتيرة بنجاح!");
        });
    }
}

/** patient profile */
function initPatientProfilePage() {
    const profileNameEl = document.getElementById("profile-name");
    const editProfileForm = document.getElementById("edit-profile-form");
    const modalElement = document.getElementById("editProfileModal");

    if (!profileNameEl && !editProfileForm) return;

    const fullName = localStorage.getItem("userName") || "مستخدم Somo, Cura";
    if (profileNameEl) {
        profileNameEl.innerText = fullName;
    }

    const editNameInput = document.getElementById("edit-name");
    if (editNameInput && localStorage.getItem("userName")) {
        editNameInput.value = fullName;
    }

    if (editProfileForm) {
        editProfileForm.addEventListener("submit", function (e) {
            e.preventDefault();
            const newName = editNameInput ? editNameInput.value.trim() : "";

            if (newName) {
                localStorage.setItem("userName", newName);
                if (profileNameEl) {
                    profileNameEl.innerText = newName;
                }
            }

            if (modalElement && typeof bootstrap !== "undefined") {
                const modal = bootstrap.Modal.getInstance(modalElement);
                if (modal) modal.hide();
            }

            alert("تم تحديث وحفظ بيانات الملف الشخصي بنجاح!");
        });
    }
}
/**patient record */
function initPatientRecordPage() {
    const noteForm = document.getElementById("doctorNoteForm");
    const input = document.getElementById("newNoteInput");
    const notesList = document.getElementById("notesList");

    if (!noteForm || !input || !notesList) return;

    noteForm.addEventListener("submit", function (event) {
        event.preventDefault();
        const text = input.value.trim();
        if (!text) return;

        const p = document.createElement("p");
        p.className = "mb-1 text-dark";
        p.textContent = `• ${text}`;
        notesList.appendChild(p);
        input.value = "";
    });
}

/**secretary dashboard */
function initSecretaryDashboard() {
    const tabLinks = document.querySelectorAll(".sidebar .nav-link[data-tab]");
    const searchInput = document.getElementById("patientSearchInput");
    const checkinButtons = document.querySelectorAll(".checkin-btn");
    const viewDetailsButtons = document.querySelectorAll(".view-details-btn");
    const cancelButtons = document.querySelectorAll(".cancel-btn");
    const detailsModalEl = document.getElementById("patientDetailsModal");

    const isSecretaryPage =
        document.body.classList.contains("secretary-dashboard-page") ||
        Boolean(tabLinks.length || searchInput || checkinButtons.length);

    if (!isSecretaryPage) return;

    // 1. تبديل التبويبات في القائمة الجانبية
    tabLinks.forEach((link) => {
        link.addEventListener("click", function (e) {
            e.preventDefault();
            const tabName = this.getAttribute("data-tab");
            if (!tabName) return;

            document.querySelectorAll(".tab-section").forEach((sec) => {
                sec.classList.add("d-none");
            });

            const targetSection = document.getElementById("section-" + tabName);
            if (targetSection) {
                targetSection.classList.remove("d-none");
            }

            tabLinks.forEach((nav) => {
                nav.classList.remove("active-nav");
                nav.classList.add("text-secondary");
            });

            this.classList.remove("text-secondary");
            this.classList.add("active-nav");

            window.scrollTo({ top: 0, behavior: "smooth" });
        });
    });

    // 2. البحث السريع في جدول المواعيد
    if (searchInput) {
        searchInput.addEventListener("keyup", function () {
            const filter = this.value.toLowerCase();
            const rows = document.querySelectorAll("#appointmentsTableBody tr");

            rows.forEach((row) => {
                const firstCell = row.querySelector("td");
                const patientName = firstCell ? firstCell.innerText.toLowerCase() : "";
                row.style.display = patientName.includes(filter) ? "" : "none";
            });
        });
    }

    // 3. زر Check In
    checkinButtons.forEach((button) => {
        button.addEventListener("click", function () {
            const row = this.closest("tr");
            const statusBadge = row ? row.querySelector(".status-badge") : null;

            if (statusBadge) {
                statusBadge.className = "badge bg-success bg-opacity-10 text-success px-2 py-1 status-badge";
                statusBadge.innerText = "In Clinic";
            }

            this.outerHTML =
                '<span class="text-muted small"><i class="bi bi-check2-all text-success"></i> Checked In</span>';
        });
    });

    // 4. عرض تفاصيل المريض في المودال
    viewDetailsButtons.forEach((item) => {
        item.addEventListener("click", function (e) {
            e.preventDefault();
            const row = this.closest("tr");
            if (!row || !detailsModalEl) return;

            const name = row.cells[0] ? row.cells[0].innerText : "--";
            const time = row.cells[1] ? row.cells[1].innerText : "--";
            const doctor = row.cells[2] ? row.cells[2].innerText : "--";
            const statusHtml = row.cells[3] ? row.cells[3].innerHTML : "--";

            const nameEl = document.getElementById("modalPatientName");
            const timeEl = document.getElementById("modalPatientTime");
            const doctorEl = document.getElementById("modalPatientDoctor");
            const statusEl = document.getElementById("modalPatientStatus");

            if (nameEl) nameEl.innerText = name;
            if (timeEl) timeEl.innerText = time;
            if (doctorEl) doctorEl.innerText = doctor;
            if (statusEl) statusEl.innerHTML = statusHtml;

            if (typeof bootstrap !== "undefined") {
                const myModal = new bootstrap.Modal(detailsModalEl);
                myModal.show();
            }
        });
    });

    // 5. إلغاء الموعد
    cancelButtons.forEach((item) => {
        item.addEventListener("click", function (e) {
            e.preventDefault();
            if (confirm("Are you sure you want to cancel this appointment?")) {
                const row = this.closest("tr");
                if (!row) return;
                row.style.transition = "0.3s";
                row.style.opacity = "0";
                setTimeout(() => row.remove(), 300);
            }
        });
    });
}

/**setting */
function initSettingsPage() {
    const seniorSwitch = document.getElementById("seniorModeSwitch");
    const saveBtn = document.getElementById("saveSettingsBtn");

    if (!seniorSwitch && !saveBtn) return;

    if (seniorSwitch) {
        seniorSwitch.checked = localStorage.getItem("seniorMode") === "true";
    }

    if (saveBtn) {
        saveBtn.addEventListener("click", function () {
            const isChecked = seniorSwitch ? seniorSwitch.checked : false;
            localStorage.setItem("seniorMode", isChecked ? "true" : "false");
            alert("تم حفظ الإعدادات بنجاح!");
            window.location.href = "patient-dashboard.html";
        });
    }
}

/**ssignUp */
function initSignUpPage() {
    const selectItems = document.querySelectorAll("[data-select-target]");
    if (!selectItems.length) return;

    selectItems.forEach((item) => {
        item.addEventListener("click", function (e) {
            e.preventDefault();

            const targetId = this.getAttribute("data-select-target");
            const textId = this.getAttribute("data-select-text");
            const label = this.getAttribute("data-select-label");
            const value = this.getAttribute("data-select-value");

            if (targetId) {
                const targetInput = document.getElementById(targetId);
                if (targetInput && value !== null) {
                    targetInput.value = value;
                }
            }

            if (textId) {
                const textElement = document.getElementById(textId);
                if (textElement && label !== null) {
                    textElement.textContent = label;
                }
            }
        });
    });
}


/**timeline */
function initTimelinePage() {
    if (!document.body.classList.contains("timeline-page")) return;

    if (localStorage.getItem("seniorMode") === "true") {
        document.body.classList.add("senior-mode");
    }
}

/**upload prescription */
function initUploadPrescriptionPage() {
    if (!document.body.classList.contains("upload-prescription-page")) return;

    if (localStorage.getItem("seniorMode") === "true") {
        document.body.classList.add("senior-mode");
    }

    const fileInput = document.getElementById("prescription-file");
    const previewBox = document.getElementById("image-preview-box");
    const previewImg = document.getElementById("prescription-preview");
    const form = document.getElementById("prescription-form");

    if (fileInput && previewBox && previewImg) {
        fileInput.addEventListener("change", function () {
            const file = this.files[0];
            if (file && file.type.startsWith("image/")) {
                const reader = new FileReader();
                reader.onload = function (e) {
                    previewImg.src = e.target.result;
                    previewBox.classList.remove("d-none");
                };
                reader.readAsDataURL(file);
            } else {
                previewBox.classList.add("d-none");
            }
        });
    }

    if (form) {
        form.addEventListener("submit", function (event) {
            event.preventDefault();
            const fileName = fileInput?.files[0]?.name || "الوصفة الطبية";
            const resultText = document.getElementById("ocr-result-text");
            const resultAlert = document.getElementById("ocr-result-alert");

            if (resultText) {
                resultText.innerText =
                    `تم رفع الملف (${fileName}) وتحليله بنجاح عبر نظام OCR! يمكنك مراجعة جدول الأدوية في لوحة التحكم.`;
            }
            if (resultAlert) {
                resultAlert.classList.remove("d-none");
            }
            window.scrollTo({ top: 0, behavior: "smooth" });
        });
    }
}

/**welcome */
function initWelcomePage() {
    if (!document.body.classList.contains("welcome-page")) return;

    const anchorLinks = document.querySelectorAll('a[href^="#"]');
    anchorLinks.forEach((link) => {
        link.addEventListener("click", function (e) {
            const targetId = this.getAttribute("href");
            if (!targetId || targetId === "#") return;
            const targetEl = document.querySelector(targetId);
            if (targetEl) {
                e.preventDefault();
                targetEl.scrollIntoView({ behavior: "smooth" });
            }
        });
    });
}

/********************************************************************************** */

function initSignUpPage() {
    const selectItems = document.querySelectorAll("[data-select-target]");
    if (!selectItems.length) return;

    selectItems.forEach((item) => {
        item.addEventListener("click", function (e) {
            e.preventDefault();

            const targetId = this.getAttribute("data-select-target");
            const textId = this.getAttribute("data-select-text");
            const label = this.getAttribute("data-select-label");
            const value = this.getAttribute("data-select-value");

            if (targetId) {
                const targetInput = document.getElementById(targetId);
                if (targetInput && value !== null) {
                    targetInput.value = value;
                }
            }

            if (textId) {
                const textElement = document.getElementById(textId);
                if (textElement && label !== null) {
                    textElement.textContent = label;
                }
            }
        });
    });
}

document.addEventListener("DOMContentLoaded", function () {
    const loginForm = document.querySelector(
        "body.login-page form[action*='action=login']"
    );

    if (!loginForm) {
        return;
    }

    loginForm.addEventListener("submit", function (event) {
        const emailInput = document.getElementById("email");
        const passwordInput = document.getElementById("password");

        if (!emailInput || !passwordInput) {
            event.preventDefault();
            alert("Login form fields are missing.");
            return;
        }

        if (
            emailInput.value.trim() === "" ||
            passwordInput.value === ""
        ) {
            event.preventDefault();
            alert("Please enter your email and password.");
            return;
        }

        /*
         * Do not prevent the default submit.
         * The form submits to:
         * /SOMO/public/index.php?action=login
         *
         * AuthController handles the login and redirects
         * to the backend dashboard route.
         */
    });
});