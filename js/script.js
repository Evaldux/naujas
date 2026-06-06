let allProjects = [];
let currentIndex = 0;

async function loadProjects() {
    try {
        const response = await fetch('get_projects.php');
        allProjects = await response.json();
        
        const container = document.getElementById('projects-container');
        container.innerHTML = '';

        allProjects.forEach((project, index) => {
            const beforeImg = project.images.find(img => img.type === 'before');

            const cardHTML = `
                <div class="project-card" data-index="${index}">
                    <div class="image-stack">
                        ${beforeImg ? `<img src="images/works/${project.folder}/${beforeImg.file}" class="stack-img before" alt="Prieš">` : ''}
                        ${project.images.find(i => i.type === 'after') ? 
                          `<img src="images/works/${project.folder}/${project.images.find(i => i.type === 'after').file}" class="stack-img after" alt="Po">` : ''}
                    </div>
                    <div class="project-title">${project.title}</div>
                </div>
            `;
            container.innerHTML += cardHTML;
        });

        document.querySelectorAll('.project-card').forEach(card => {
            card.addEventListener('click', function() {
                currentIndex = parseInt(this.getAttribute('data-index'));
                openModal(currentIndex);
            });
        });

    } catch (error) {
        console.error("Klaida kraunant projektus:", error);
    }
}

function openModal(index) {
    if (index < 0 || index >= allProjects.length) return;
    
    currentIndex = index;
    const project = allProjects[index];
    
    document.getElementById('modalTitle').textContent = project.title;

    let bodyHTML = `
        <div class="before-column">
            <h3>PRIEŠ</h3>`;

    const beforeImgs = project.images.filter(img => img.type === 'before');
    beforeImgs.forEach(img => {
        bodyHTML += `<img src="images/works/${project.folder}/${img.file}" alt="Prieš">`;
    });

    bodyHTML += `</div>
        <div class="after-column">
            <h3>PO</h3>`;

    const afterImgs = project.images.filter(img => img.type === 'after');
    afterImgs.forEach(img => {
        bodyHTML += `<img src="images/works/${project.folder}/${img.file}" alt="Po">`;
    });

    bodyHTML += `</div>`;

    const modalBody = document.getElementById('modalBody');
    if (modalBody) {
        modalBody.innerHTML = bodyHTML;
    }

    document.getElementById('projectModal').style.display = 'flex';
}

// Navigacija
function setupNavigation() {
    const prevBtn = document.getElementById('prevProject');
    const nextBtn = document.getElementById('nextProject');
    const closeBtn = document.getElementById('closeModal');

    if (prevBtn) prevBtn.addEventListener('click', () => openModal(currentIndex - 1));
    if (nextBtn) nextBtn.addEventListener('click', () => openModal(currentIndex + 1));
    if (closeBtn) closeBtn.addEventListener('click', () => {
        document.getElementById('projectModal').style.display = 'none';
    });
}

document.addEventListener('DOMContentLoaded', () => {
    loadProjects();
    setupNavigation();
});