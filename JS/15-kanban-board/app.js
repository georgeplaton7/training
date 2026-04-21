
const createTodoBtn = document.querySelector("#todo-create-btn");
const saveBtn = document.querySelector("#saveBtn");
const cancelBtn = document.querySelector("#cancelBtn");
const modalOverlay = document.querySelector(".modal-overlay");
const createForm = document.querySelector("#create-task-form");
const columns = document.querySelectorAll(".column");

const STATUSES = { TODO: 'todo', IN_PROGRESS: 'in-progress', DONE: 'done' };
const columnMap = {
    [STATUSES.TODO]: document.querySelector("#todo-column"),
    [STATUSES.IN_PROGRESS]: document.querySelector("#in-progress-column"),
    [STATUSES.DONE]: document.querySelector("#done-column"),
};

const STORAGE_KEY = 'kanban-tasks';
const tasks = JSON.parse(localStorage.getItem(STORAGE_KEY)) || [];
let draggedId = null;

prepareBoard();
renderTasks();

function prepareBoard() {
    createTodoBtn.addEventListener("click", openCreateModal);
    saveBtn.addEventListener("click", createTodo);
    cancelBtn.addEventListener("click", closeModal);
    modalOverlay.addEventListener("click", (e) => {
        if (e.target === modalOverlay) closeModal();
    });

    // Columns are drop targets
    columns.forEach(col => {
        col.addEventListener("dragover", (e) => {
            e.preventDefault();
            col.classList.add("drag-over");
        });
        col.addEventListener("dragleave", () => {
            col.classList.remove("drag-over");
        });
        col.addEventListener("drop", (e) => {
            e.preventDefault();
            col.classList.remove("drag-over");
            const task = tasks.find(t => t.id === draggedId);
            if (task) {
                task.status = col.id.replace("-column", "");
                renderTasks();
            }
        });
    });
}

function openCreateModal() {
    createForm.reset();
    modalOverlay.classList.remove("hidden");
}

function closeModal() {
    modalOverlay.classList.add("hidden");
}

function createTodo(event) {
    event.preventDefault();
    const data = Object.fromEntries(new FormData(createForm));
    if (!data.title) return;
    tasks.push({ id: Date.now(), title: data.title, description: data.description, status: STATUSES.TODO });
    closeModal();
    renderTasks();
}

function renderTasks() {
    // Clear all task cards from all columns
    document.querySelectorAll('.task-card').forEach(el => el.remove());

    tasks.forEach(task => {
        const column = columnMap[task.status];
        if (!column) return;

        const card = document.createElement('div');
        card.className = 'task-card';
        card.draggable = true;
        card.dataset.id = task.id;
        const title = document.createElement('strong');
        title.textContent = task.title;
        const desc = document.createElement('p');
        desc.textContent = task.description || '';
        card.append(title, desc);

        card.addEventListener('dragstart', (e) => {
            draggedId = task.id;
            e.currentTarget.classList.add('dragging');
        });
        card.addEventListener('dragend', (e) => {
            e.currentTarget.classList.remove('dragging');
        });

        column.appendChild(card);
    });

    localStorage.setItem(STORAGE_KEY, JSON.stringify(tasks));
}
