const projectsGrid = document.getElementById("projectsGrid");
const categoryFilters = document.getElementById("categoryFilters");
const sidebarProjects = document.getElementById("sidebarProjects");
const modal = document.getElementById("projectModal");
const projectForm = document.getElementById("projectForm");
const modalTitle = document.getElementById("modalTitle");
const openCreateModal = document.getElementById("openCreateModal");
const closeModal = document.getElementById("closeModal");
const deleteProjectBtn = document.getElementById("deleteProjectBtn");
const categorySelect = document.getElementById("category");
const newCategoryInput = document.getElementById("newCategory");
const beforeInput = document.getElementById("beforeImages");
const afterInput = document.getElementById("afterImages");
const beforePreview = document.getElementById("beforePreview");
const afterPreview = document.getElementById("afterPreview");
const beforeDropzone = document.getElementById("beforeDropzone");
const afterDropzone = document.getElementById("afterDropzone");
const titleInput = document.getElementById("title");
const descriptionInput = document.getElementById("description");
const editFolderInput = document.getElementById("editFolder");
const uploadProgress = document.getElementById("uploadProgress");
const progressFill = document.getElementById("progressFill");
const progressText = document.getElementById("progressText");
const themeToggleBtn = document.getElementById("themeToggle");

/* =====================================================
   STATE
===================================================== */

let projects = [];
let categories = [];
let beforeFiles = [];
let afterFiles = [];
let currentCategory = "Visi";
let editingProject = null;

/* =====================================================
   INIT
===================================================== */

document.addEventListener("DOMContentLoaded", async () => {
    await loadProjects();
    bindEvents();
    initDropzones();
    initSortable();
    insertCSSStyles();
});

/* =====================================================
   LOAD PROJECTS
===================================================== */

async function loadProjects() {
    try {
        const response = await fetch("get-projects.php");
        projects = await response.json();
        categories = [...new Set(projects.map(p => p.category))];
        renderCategories();
        renderProjects();
        renderSidebar();
    } catch (error) {
        console.error(error);
    }
}

/* =====================================================
   RENDER CATEGORIES
===================================================== */

function renderCategories() {
    categoryFilters.innerHTML = "";

    const allBtn = document.createElement("button");
    // Čia pridedame patikrinimą: jei currentCategory nėra "Visi", klasės "active" nededame
    allBtn.className = "category-filter" + (currentCategory === "Visi" ? " active" : "");
    allBtn.textContent = "Visi";
    allBtn.addEventListener("click", () => {
        currentCategory = "Visi";
        renderProjects();
        renderCategories(); // Ši funkcija dabar pati susitvarkys su klasėmis
    });
    categoryFilters.appendChild(allBtn);

    categorySelect.innerHTML = `<option value="">Pasirinkite kategoriją</option>`;

    categories.forEach(category => {
        const btn = document.createElement("button");
        btn.className = "category-filter";
        if (currentCategory === category) {
            btn.classList.add("active");
        }
        btn.textContent = category;
        btn.addEventListener("click", () => {
            currentCategory = category;
            renderProjects();
            renderCategories();
        });
        categoryFilters.appendChild(btn);

        const option = document.createElement("option");
        option.value = category;
        option.textContent = category;
        categorySelect.appendChild(option);
    });
}

/* =====================================================
   FILTERED
===================================================== */

function getFilteredProjects() {
    if (currentCategory === "Visi") {
        return projects;
    }
    return projects.filter(p => p.category === currentCategory);
}

/* =====================================================
   PROJECT GRID
===================================================== */

function renderProjects() {
    projectsGrid.innerHTML = "";
    const filtered = getFilteredProjects();
    const cacheBuster = "?t=" + new Date().getTime();

    filtered.forEach(project => {
        const card = document.createElement("div");
        card.className = "project-card";
        
        // --- 1. SAUGIAUSIAS PATIKRINIMAS ---
        let hasAfter = false;
        
        // Tikriname ar 'after' yra tikras masyvas (array) ir ar jame yra netuščių elementų
        if (Array.isArray(project.after)) {
            hasAfter = project.after.filter(img => img && typeof img === 'string' && img.trim() !== "").length > 0;
        } else if (typeof project.after === 'string' && project.after.trim() !== "") {
            hasAfter = true;
        }

        const hasNoAfter = !hasAfter;

        // Išvedame informaciją į konsolę (F12), kad matytume tiesą!
        console.log(`Projektas: "${project.title}" | Turi 'Po' nuotraukų?`, hasAfter, project.after);

        if (hasNoAfter) {
            card.classList.add("project-card--active");
        }

        // --- 2. PAGRINDINĖS NUOTRAUKOS GAVIMAS ---
        let thumb = "";
        if (Array.isArray(project.afterThumbs) && project.afterThumbs.length > 0 && project.afterThumbs[0]) {
            thumb = project.afterThumbs[0];
        } else if (Array.isArray(project.after) && project.after.length > 0 && project.after[0]) {
            thumb = project.after[0];
        } else if (Array.isArray(project.beforeThumbs) && project.beforeThumbs.length > 0 && project.beforeThumbs[0]) {
            thumb = project.beforeThumbs[0];
        } else if (Array.isArray(project.before) && project.before.length > 0 && project.before[0]) {
            thumb = project.before[0];
        }

        if (thumb) {
            thumb = thumb + cacheBuster;
        }

        // --- 3. ŽENKLIUKO GENERAVIMAS ---
        let statusBadge = '';
        if (hasNoAfter) {
            statusBadge = `
                <div class="project-status">
                    <div class="project-status-spinner"></div>
                    <span>VYKDOMAS</span>
                </div>
            `;
        }

        card.innerHTML = `
            <div class="project-thumb">
                <img src="${thumb}" loading="lazy" onerror="this.src='images/placeholder.jpg'">
                ${statusBadge}
            </div>
            <div class="project-card-body">
                <h3>${escapeHtml(project.title)}</h3>
                <p>${escapeHtml(project.category)}</p>
            </div>
        `;

        card.addEventListener("click", () => openEditModal(project));
        projectsGrid.appendChild(card);
    });
}

function escapeHtml(text) {
    if (!text) return '';
    return String(text).replace(/[&<>]/g, function(m) {
        if (m === '&') return '&amp;';
        if (m === '<') return '&lt;';
        if (m === '>') return '&gt;';
        return m;
    });
}

/* =====================================================
   SIDEBAR
===================================================== */

function renderSidebar() {
    sidebarProjects.innerHTML = "";
    projects.forEach(project => {
        const item = document.createElement("div");
        item.className = "sidebar-project";
        item.textContent = project.title;
        item.addEventListener("click", () => openEditModal(project));
        sidebarProjects.appendChild(item);
    });
}

/* =====================================================
   CREATE
===================================================== */

function openCreate() {
    editingProject = null;
    modalTitle.textContent = "Naujas projektas";
    projectForm.reset();
    editFolderInput.value = "";
    beforePreview.innerHTML = "";
    afterPreview.innerHTML = "";
    beforeFiles = [];
    afterFiles = [];
    deleteProjectBtn.style.display = "none";
    modal.classList.add("active");
}

/* =====================================================
   CLOSE MODAL
===================================================== */

function closeProjectModal() {
    modal.classList.remove("active");
}

/* =====================================================
   EDIT
===================================================== */

function openEditModal(project) {
    editingProject = project;
    editingProject.categoryPath = project.categoryPath;
    editingProject.folder = project.folder;
    editFolderInput.value = project.folder;

    modalTitle.textContent = "Redaguoti: " + project.title;
    document.getElementById("title").value = project.title;
    document.getElementById("description").value = project.description || "";

    if (categorySelect.querySelector(`option[value="${project.category}"]`)) {
        categorySelect.value = project.category;
    }

    beforePreview.innerHTML = "";
    afterPreview.innerHTML = "";
    beforeFiles = [];
    afterFiles = [];

    renderExistingImages(project.before, beforePreview);
    renderExistingImages(project.after, afterPreview);

    deleteProjectBtn.style.display = "flex";
    modal.classList.add("active");
}

/* =====================================================
   RENDER EXISTING
===================================================== */

function renderExistingImages(images, container) {
    if (!images) return;
    images.forEach(src => {
        const item = document.createElement("div");
        item.className = "preview-card";
        item.dataset.existing = "1";
        item.dataset.path = src;
        
        const filename = src.split('/').pop();
        item.dataset.filename = filename; // Išsisaugome gryną failo vardą

        item.innerHTML = `
            <div class="drag-handle">↕</div>
            <img src="${src}">
            <button type="button" class="remove-image" title="Pašalinti nuotrauką">×</button>
        `;

        item.querySelector("img").addEventListener("click", () => {
            openLightbox(src);
        });

        item.querySelector(".remove-image").addEventListener("click", () => {
            item.remove();
        });

        container.appendChild(item);
    });
}

/* =====================================================
   ADD FILES
===================================================== */

function addFilesToPreview(files, container) {
    [...files].forEach(file => {
        if (container === beforePreview) {
            beforeFiles.push(file);
        } else {
            afterFiles.push(file);
        }

        const reader = new FileReader();
        reader.onload = e => {
            createPreviewCard(e.target.result, file, container);
        };
        reader.readAsDataURL(file);
    });
}

/* =====================================================
   PREVIEW CARD
===================================================== */

function createPreviewCard(src, file, container) {
    const item = document.createElement("div");
    item.className = "preview-card";
    item.dataset.existing = "0"; // Tai yra naujas failas
    item.dataset.filename = file.name; // Naudojame originalų pavadinimą sekos identifikavimui

    item.innerHTML = `
        <div class="drag-handle">↕</div>
        <img src="${src}">
        <button type="button" class="remove-image" title="Pašalinti nuotrauką">×</button>
    `;

    item.querySelector("img").addEventListener("click", () => {
        openLightbox(src);
    });

    item.querySelector(".remove-image").addEventListener("click", () => {
        if (container === beforePreview) {
            const index = beforeFiles.indexOf(file);
            if (index !== -1) beforeFiles.splice(index, 1);
        } else {
            const index = afterFiles.indexOf(file);
            if (index !== -1) afterFiles.splice(index, 1);
        }
        item.remove();
    });

    container.appendChild(item);
}

/* =====================================================
   DROPZONES
===================================================== */

function initDropzones() {
    setupDropzone(beforeDropzone, beforeInput, beforePreview);
    setupDropzone(afterDropzone, afterInput, afterPreview);
}

function setupDropzone(zone, input, preview) {
    zone.addEventListener("dragover", e => {
        e.preventDefault();
        zone.classList.add("dragover");
    });

    zone.addEventListener("dragleave", () => {
        zone.classList.remove("dragover");
    });

    zone.addEventListener("drop", e => {
        e.preventDefault();
        zone.classList.remove("dragover");
        addFilesToPreview(e.dataTransfer.files, preview);
    });
}

/* =====================================================
   SORTABLE
===================================================== */

function initSortable() {
    new Sortable(beforePreview, { animation: 200 });
    new Sortable(afterPreview, { animation: 200 });
}

/* =====================================================
   ANIMACIJOS IR GRAŽIŲ STILIŲ ĮTERPIMAS
===================================================== */
function insertCSSStyles() {
    // PAKEISTA Į -v2, kad priverstinai perrašytų
    if (document.getElementById("custom-progress-styles-v2")) return;
    const style = document.createElement("style");
    style.id = "custom-progress-styles-v2";
    style.innerHTML = `
        @keyframes progressStripes {
            from { background-position: 40px 0; }
            to { background-position: 0 0; }
        }
        .animated-stripes {
            background-image: linear-gradient(45deg, rgba(255,255,255,.2) 25%, transparent 25%, transparent 50%, rgba(255,255,255,.2) 50%, rgba(255,255,255,.2) 75%, transparent 75%, transparent) !important;
            background-size: 40px 40px !important;
            animation: progressStripes 1s linear infinite !important;
        }
        .custom-progress-bar-wrapper {
            width: 100%;
            max-width: 450px;
            height: 24px;
            background: rgba(255, 255, 255, 0.15);
            border-radius: 12px;
            overflow: hidden;
            margin: 20px auto;
            box-shadow: inset 0 2px 5px rgba(0,0,0,0.3);
            display: block !important;
        }

        /* VYKDOMO PROJEKTO STILIAI */
        @keyframes spinAround {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        .project-thumb {
            position: relative !important;
            overflow: hidden !important;
            display: block !important;
        }

        .project-status {
            position: absolute !important;
            top: 10px !important;
            right: 10px !important;
            background: rgba(15, 23, 42, 0.9) !important;
            color: #f59e0b !important;
            padding: 6px 12px !important;
            border-radius: 50px !important;
            display: flex !important;
            align-items: center !important;
            gap: 6px !important;
            font-size: 11px !important;
            font-weight: 800 !important;
            font-family: system-ui, -apple-system, sans-serif !important;
            border: 1px solid rgba(245, 158, 11, 0.4) !important;
            z-index: 999 !important;
            box-shadow: 0 4px 10px rgba(0,0,0,0.4) !important;
            letter-spacing: 0.5px !important;
        }

        .project-status-spinner {
            width: 12px !important;
            height: 12px !important;
            border: 2px solid rgba(245, 158, 11, 0.2) !important;
            border-radius: 50% !important;
            border-top-color: #f59e0b !important;
            animation: spinAround 0.8s linear infinite !important;
            display: inline-block !important;
        }

        .project-card--active {
            outline: 2px solid #f59e0b !important;
        }
    `;
    document.head.appendChild(style);
}

/* =====================================================
   ŠVARI PRIVERSTINĖ PROGRESO PERKROVA
===================================================== */

function showLoadingOverlay(backgroundColor = "rgba(15, 23, 42, 0.98)") {
    if (!uploadProgress) return;
    
    uploadProgress.style.borderRadius = "0px"; 
    uploadProgress.style.display = "flex";
    uploadProgress.style.position = "fixed";
    uploadProgress.style.top = "0";
    uploadProgress.style.left = "0";
    uploadProgress.style.width = "100vw";
    uploadProgress.style.height = "100vh";
    uploadProgress.style.backgroundColor = backgroundColor;
    uploadProgress.style.zIndex = "9999999";
    uploadProgress.style.justifyContent = "center";
    uploadProgress.style.alignItems = "center";
    uploadProgress.style.flexDirection = "column";
    uploadProgress.style.padding = "40px";
    uploadProgress.style.boxSizing = "border-box";

    let innerBarContainer = uploadProgress.querySelector('.custom-progress-bar-wrapper');
    if (!innerBarContainer) {
        innerBarContainer = document.createElement('div');
        innerBarContainer.className = 'custom-progress-bar-wrapper';
        if (progressFill) {
            innerBarContainer.appendChild(progressFill);
        }
        uploadProgress.insertBefore(innerBarContainer, progressText);
    }

    if (progressFill) {
        progressFill.style.height = "100%";
        progressFill.style.width = "0%";
        progressFill.style.transition = "width 0.2s ease, background-color 0.3s ease";
        progressFill.style.display = "block";
        progressFill.classList.add("animated-stripes");
    }

    if (progressText) {
        progressText.style.color = "#ffffff";
        progressText.style.fontSize = "18px";
        progressText.style.textAlign = "center";
        progressText.style.marginTop = "5px";
        progressText.style.lineHeight = "1.6";
        progressText.style.fontFamily = "system-ui, -apple-system, sans-serif";
    }
}

function hideLoadingOverlay() {
    if (uploadProgress) {
        uploadProgress.style.display = "none";
    }
}

/* =====================================================
   SAVE / UPDATE PROJEKTĄ (SU FIXUOTA ROŠIAVIMO SEKA)
===================================================== */

async function saveProject(e) {
    e.preventDefault();

    const formData = new FormData();
    const isEditing = !!editFolderInput.value;

    formData.append("title", titleInput.value.trim());
    formData.append("description", descriptionInput.value.trim());
    formData.append("category", categorySelect.value);
    formData.append("newCategory", newCategoryInput.value.trim());
    formData.append("editFolder", editFolderInput.value);

    if (editingProject) {
        formData.append("oldCategoryPath", editingProject.categoryPath || "");
        formData.append("oldProjectFolder", editingProject.folder || "");
        formData.append("oldCategory", editingProject.category || "");
        formData.append("folder", editingProject.folder || "");
    }

    // NAUJA LOGIKA: Išsaugome tikslią eiliškumo seką, kurią matome ekrane ("Prieš" nuotraukoms)
    const beforeOrder = [];
    const existingBeforeFilenames = [];
    beforePreview.querySelectorAll(".preview-card").forEach((item) => {
        const fname = item.dataset.filename;
        beforeOrder.push(fname);
        if (item.dataset.existing === "1") {
            existingBeforeFilenames.push(fname);
        }
    });
    formData.append("beforeOrder", JSON.stringify(beforeOrder));
    formData.append("existingBeforeFilenames", JSON.stringify(existingBeforeFilenames));

    // NAUJA LOGIKA: Išsaugome tikslią eiliškumo seką, kurią matome ekrane ("Po" nuotraukoms)
    const afterOrder = [];
    const existingAfterFilenames = [];
    afterPreview.querySelectorAll(".preview-card").forEach((item) => {
        const fname = item.dataset.filename;
        afterOrder.push(fname);
        if (item.dataset.existing === "1") {
            existingAfterFilenames.push(fname);
        }
    });
    formData.append("afterOrder", JSON.stringify(afterOrder));
    formData.append("existingAfterFilenames", JSON.stringify(existingAfterFilenames));

    // Pridedame pačius failus
    beforeFiles.forEach(file => {
        formData.append("before[]", file);
    });

    afterFiles.forEach(file => {
        formData.append("after[]", file);
    });

    showLoadingOverlay("rgba(15, 23, 42, 0.98)");
    
    if (progressFill) {
        progressFill.style.width = "0%";
        progressFill.style.backgroundColor = "#3b82f6";
    }
    if (progressText) {
        progressText.innerHTML = "<strong style='font-size:24px; color:#3b82f6;'>0%</strong><br><span style='opacity:0.8;'>Ruošiami failai siuntimui...</span>";
    }

    const xhr = new XMLHttpRequest();
    const targetUrl = isEditing ? "update-project.php" : "upload-project.php";
    xhr.open("POST", targetUrl);

    xhr.upload.addEventListener("progress", (e) => {
        if (!e.lengthComputable) return;
        const percent = Math.round((e.loaded / e.total) * 100);
        const displayPercent = Math.round(percent * 0.90);
        
        if (progressFill) progressFill.style.width = displayPercent + "%";
        
        if (percent < 100) {
            if (progressText) {
                progressText.innerHTML = `
                    <strong style="font-size: 32px; color: #3b82f6;">${displayPercent}%</strong><br>
                    <span style="font-size: 16px; opacity: 0.9;">Failai siunčiami į serverį...</span>
                `;
            }
        } else {
            if (progressFill) progressFill.style.width = "95%";
            if (progressText) {
                progressText.innerHTML = `
                    <strong style="font-size: 32px; color: #eab308;">95%</strong><br>
                    <strong style="color: #eab308; font-size: 18px;">Failai sėkmingai pasiekė serverį!</strong><br>
                    <span style="font-size: 15px; display: inline-block; margin-top: 5px; opacity:0.85;">
                        Prašome neišeiti ir nespausti jokių mygtukų. Serveris atlieka nuotraukų optimizavimą ir pritaikymą svetainei...
                    </span>
                `;
            }
        }
    });

    xhr.onload = async () => {
        try {
            const response = JSON.parse(xhr.responseText);
            if (response.success) {
                if (progressFill) {
                    progressFill.style.width = "100%";
                    progressFill.style.backgroundColor = "#22c55e";
                    progressFill.classList.remove("animated-stripes");
                }
                
                if (progressText) {
                    const statusText = isEditing ? "ATNAUJINTAS IR IŠSAUGOTAS!" : "SUKURTAS IR ĮKELTAS!";
                    progressText.innerHTML = `
                        <strong style="font-size: 36px; color: #22c55e;">100%</strong><br>
                        <span style='color: #22c55e; font-size: 20px; font-weight: 700; display: inline-block; margin-top: 5px;'>
                            ✨ PROJEKTAS SĖKMINGAI ${statusText}
                        </span>
                    `;
                }
                
                // Po 2 sekundžių paslepiame krovimosi langą ir atnaujiname vaizdą ekrane
                setTimeout(async () => {
                    hideLoadingOverlay();
                    closeProjectModal();
                    projectForm.reset(); // Išvalome formą
                    
                    // Iš naujo kreipiamės į serverį gauti naują sąrašą
                    await loadProjects(); 
                }, 2000);
            } else {
                hideLoadingOverlay();
                alert("Klaida: " + response.message);
            }
        } catch (err) {
            console.error("Error parsing response:", xhr.responseText);
            hideLoadingOverlay();
            alert("Sistemos klaida apdorojant serverio atsakymą.");
        }
    };

    xhr.onerror = () => {
        hideLoadingOverlay();
        alert("Tinklo ryšio klaida.");
    };

    xhr.send(formData);
}

/* =====================================================
   DELETE PROJEKTĄ
===================================================== */

async function deleteProject() {
    if (!editingProject) return;

    const confirmDelete = confirm("⚠️ Ar tikrai norite visiškai pašalinti šį projektą ir visas jo nuotraukas?");
    if (!confirmDelete) return;

    showLoadingOverlay("rgba(30, 10, 10, 0.98)");
    
    if (progressFill) {
        progressFill.style.width = "50%" ;
        progressFill.style.backgroundColor = "#ef4444";
    }
    if (progressText) {
        progressText.innerHTML = "<strong style='font-size:32px; color:#ef4444;'>50%</strong><br><span style='opacity: 0.9;'>Projekto failai trinami iš sistemos...</span>";
    }

    try {
        const response = await fetch("delete-project.php", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({
                category: editingProject.category,
                folder: editingProject.folder
            })
        });

        if (progressFill) {
            progressFill.style.width = "100%";
            progressFill.style.backgroundColor = "#ef4444";
            progressFill.classList.remove("animated-stripes");
        }
        
        if (progressText) {
            progressText.innerHTML = `
                <strong style="font-size: 36px; color: #ef4444;">100%</strong><br>
                <span style='color: #ef4444; font-size: 20px; font-weight: 700; display: inline-block; margin-top: 5px;'>
                    🗑️ PROJEKTAS SĖKMINGAI IŠTRINTAS!
                </span>
            `;
        }

        setTimeout(async () => {
            hideLoadingOverlay();
            closeProjectModal();
            await loadProjects();
        }, 2000);

    } catch (error) {
        console.error(error);
        hideLoadingOverlay();
        alert("Įvyko klaida bandant ištrinti projektą.");
    }
}

/* =====================================================
   LIGHTBOX
==================================================== */

function openLightbox(src) {
    const lightbox = document.getElementById("lightbox");
    const image = document.getElementById("lightboxImage");
    image.src = src;
    lightbox.classList.add("active");
}

document.getElementById("lightboxClose").addEventListener("click", () => {
    document.getElementById("lightbox").classList.remove("active");
});

/* =====================================================
   EVENTS
===================================================== */

function bindEvents() {
    openCreateModal.addEventListener("click", openCreate);
    closeModal.addEventListener("click", closeProjectModal);
    projectForm.addEventListener("submit", saveProject);
    deleteProjectBtn.addEventListener("click", deleteProject);
    beforeInput.addEventListener("change", e => addFilesToPreview(e.target.files, beforePreview));
    afterInput.addEventListener("change", e => addFilesToPreview(e.target.files, afterPreview));
}
/* =====================================================
   TAMSOS/ŠVIESOS TEMOS LOGIKA (iOS STYLE)
===================================================== */
function initAdminTheme() {
    const savedTheme = localStorage.getItem("theme") || "light";
    const checkbox = document.getElementById('themeToggleCheckbox');
    const label = document.getElementById('themeLabel');

    // Nustatome pradinę būseną
    if (savedTheme === "dark") {
        document.body.classList.add("dark-theme");
        if (checkbox) checkbox.checked = true;
        if (label) label.textContent = "Tamsi";
    } else {
        if (checkbox) checkbox.checked = false;
        if (label) label.textContent = "Šviesi";
    }

    // Jungtuko paspaudimo įvykis
    if (checkbox) {
        checkbox.addEventListener('change', (e) => {
            if (e.target.checked) {
                document.body.classList.add('dark-theme');
                localStorage.setItem("theme", "dark");
                if (label) label.textContent = "Tamsi";
            } else {
                document.body.classList.remove('dark-theme');
                localStorage.setItem("theme", "light");
                if (label) label.textContent = "Šviesi";
            }
        });
    }
}

// Paleidžiame funkciją
initAdminTheme();