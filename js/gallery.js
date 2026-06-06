/* js/gallery.js */
let allProjects = [];
let currentPickerCategory = "Visi";

document.addEventListener('DOMContentLoaded', () => {
    initTheme(); 
    
    fetch('api.php')
        .then(response => response.json())
        .then(data => {
            allProjects = data; 
            renderGallery(data);
            renderFilters(data);
            initProjectPicker(); // Aktyvuoja iššokantį langą atsiliepimuose
        })
        .catch(err => console.error("Klaida užkraunant projektus:", err));
});

// Temos aktyvavimas ir keitimas
// Temos aktyvavimas ir keitimas su iOS jungtuku
function initTheme() {
    const savedTheme = localStorage.getItem("theme") || "light";
    const checkbox = document.getElementById('themeToggleCheckbox');
    const label = document.getElementById('themeLabel');

    // Pradinės būsenos nustatymas užkraunant puslapį
    if (savedTheme === "dark") {
        document.body.classList.add("dark-theme");
        if (checkbox) checkbox.checked = true;
        if (label) label.textContent = "Tamsi";
    } else {
        if (checkbox) checkbox.checked = false;
        if (label) label.textContent = "Šviesi";
    }

    // Klausomės paspaudimų ant jungtuko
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

// Kategorijų filtrai pagrindiniame puslapyje
function renderFilters(projects) {
    const filters = document.getElementById('categoryFilters');
    if (!filters) return;
    
    const categories = ["Visi", ...new Set(projects.map(p => p.category || "Kita"))];
    filters.innerHTML = categories.map(cat => `
        <button class="category-filter" onclick="filterGallery('${cat}', this)">${cat}</button>
    `).join('');
    
    // Pradžioje pažymime pirmą mygtuką kaip aktyvų
    if (filters.firstElementChild) filters.firstElementChild.classList.add('active');
}

window.filterGallery = (category, btn) => {
    document.querySelectorAll('.category-filter').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    
    const filtered = category === "Visi" ? allProjects : allProjects.filter(p => p.category === category);
    renderGallery(filtered);
};

// Pagrindinės galerijos atvaizdavimas
function renderGallery(projects) {
    const grid = document.getElementById('galleryGrid');
    if (!grid) return;

    if (projects.length === 0) {
        grid.innerHTML = '<p class="no-data">Šiuo metu projektų nėra.</p>';
        return;
    }

    grid.innerHTML = projects.map(p => {
        const isRunning = (!p.afterImages || p.afterImages.length === 0);
        const thumb = isRunning && p.beforeImages && p.beforeImages.length > 0 
                      ? p.beforeImages[0] 
                      : (p.afterImages && p.afterImages.length > 0 ? p.afterImages[0] : 'images/placeholder.jpg');

        return `
        <div class="project-card ${isRunning ? 'is-running' : ''}">
            <div class="image-wrapper">
                <img src="projects/${p.id}/${thumb}" alt="${p.title}">
                ${isRunning ? '<div class="ongoing-badge">⏳ Vykdomas</div>' : ''}
            </div>
            <div class="project-card-details">
                <h3>${p.title}</h3>
                <span class="badge">${p.category}</span>
            </div>
        </div>
        `;
    }).join('');
}

// --- ATSILIEPIMŲ PROJEKTO PASIRINKIMO MODALO LOGIKA (ADMIN STILIUS) ---
function initProjectPicker() {
    const selectBtn = document.getElementById('selectProjectBtn');
    if (!selectBtn) return;
    
    selectBtn.addEventListener('click', () => {
        document.getElementById('projectPickerModal').classList.add('active');
        renderPickerFilters();
        renderPickerGrid();
    });
}

window.closeProjectPicker = () => {
    document.getElementById('projectPickerModal').classList.remove('active');
};

function renderPickerFilters() {
    const filtersContainer = document.getElementById('pickerFilters');
    if (!filtersContainer) return;
    
    const categories = ["Visi", ...new Set(allProjects.map(p => p.category || "Kita"))];
    filtersContainer.innerHTML = categories.map(cat => `
        <button type="button" class="picker-filter-btn ${cat === currentPickerCategory ? 'active' : ''}" onclick="filterPickerGallery('${cat}')">${cat}</button>
    `).join('');
}

window.filterPickerGallery = (category) => {
    currentPickerCategory = category;
    renderPickerFilters();
    renderPickerGrid();
};

function renderPickerGrid() {
    const gridContainer = document.getElementById('pickerGrid');
    if (!gridContainer) return;
    
    const filtered = currentPickerCategory === "Visi" ? allProjects : allProjects.filter(p => p.category === currentPickerCategory);
    
    if (filtered.length === 0) {
        gridContainer.innerHTML = '<p style="text-align:center; color:var(--muted); padding:20px; grid-column: 1/-1;">Projektų nerasta.</p>';
        return;
    }
    
    gridContainer.innerHTML = filtered.map(p => {
        const isRunning = (!p.afterImages || p.afterImages.length === 0);
        const thumb = isRunning && p.beforeImages && p.beforeImages.length > 0 
                      ? p.beforeImages[0] 
                      : (p.afterImages && p.afterImages.length > 0 ? p.afterImages[0] : 'images/placeholder.jpg');
        
        return `
            <div class="picker-card" onclick="selectProjectForReview('${p.id}', '${p.title.replace(/'/g, "\\'")}')">
                <img src="projects/${p.id}/${thumb}" alt="${p.title}">
                <div class="picker-card-info">
                    <h4>${p.title}</h4>
                    <span>${p.category}</span>
                </div>
            </div>
        `;
    }).join('');
}

window.selectProjectForReview = (id, title) => {
    document.getElementById('selectedProjectId').value = id;
    
    const previewContainer = document.getElementById('selectedProjectPreview');
    previewContainer.innerHTML = `
        <div class="selected-project-badge">
            <span>Pasirinktas darbas: <strong>${title}</strong></span>
            <button type="button" class="clear-selected-btn" onclick="clearSelectedProject()">&times;</button>
        </div>
    `;
    previewContainer.style.display = 'block';
    
    document.getElementById('selectProjectBtn').textContent = "🔄 Pakeisti pasirinktą projektą";
    closeProjectPicker();
};

window.clearSelectedProject = () => {
    document.getElementById('selectedProjectId').value = "";
    const previewContainer = document.getElementById('selectedProjectPreview');
    previewContainer.style.display = 'none';
    previewContainer.innerHTML = "";
    document.getElementById('selectProjectBtn').textContent = "📂 Pasirinkti atliktą projektą...";
};