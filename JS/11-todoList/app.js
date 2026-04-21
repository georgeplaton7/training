
const TODOS_DB_IDENTIFIER = 'todos';
const FILTER_BY = {
    ALL: 'ALL',
    COMPLETED: 'COMPLETED',
    OPEN: 'OPEN',
}

const todoContainer = document.querySelector('.todo-list-container');
const allTodosFilter = document.querySelector('#allTodos');
const openTodosFilter = document.querySelector('#openTodos');
const completedTodosFilter = document.querySelector('#completedTodos');

const inputText = document.querySelector('#input');
const submitBtn = document.querySelector('#addBtn');

const todos = [];
let draggedId = null;

prepareBoard();

function prepareBoard() {

    // Read from localstorage
    const savedTodos = getFromLocalStorage();
    if(savedTodos) {
        todos.push(...savedTodos);
    }

    // Listeners
    inputText.addEventListener('input', (e) => {
        submitBtn.disabled = e.target.value === '';
    })
    submitBtn.addEventListener('click', addTodo)

    allTodosFilter.addEventListener('click', () => {
        renderTodos(FILTER_BY.ALL);
    })
    completedTodosFilter.addEventListener('click', () => {
        renderTodos(FILTER_BY.COMPLETED);
    })
    openTodosFilter.addEventListener('click', () => {
        renderTodos(FILTER_BY.OPEN);
    })

    renderTodos();
}

function addTodo(event) {
    event.preventDefault();
    const text = inputText.value;
    if(text.length > 0) {
        todos.push({id: Date.now(), createdDate: new Date(), text, completed: false});
        saveToLocalStorage();
        renderTodos(); // todo push only last one, dont fully re-render?
    }
}

function renderTodos(filterBy = FILTER_BY.ALL) {
    // Mark active filter
    document.querySelectorAll('.todo-filter').forEach(f => f.classList.remove('active'));
    const filterMap = { [FILTER_BY.ALL]: allTodosFilter, [FILTER_BY.COMPLETED]: completedTodosFilter, [FILTER_BY.OPEN]: openTodosFilter };
    filterMap[filterBy].classList.add('active');

    let todoHtml = '';
    let filteredTodos = doFilterBy(filterBy);
    for(let i = 0; i < filteredTodos.length; i++) {
        todoHtml += renderTodo(filteredTodos[i]);
    }
    todoContainer.innerHTML = todoHtml;

    document.querySelectorAll('#completeTodoBtn').forEach(btn => {
        btn.addEventListener('click', completeTodo);
    })

    document.querySelectorAll('#reopenTodoBtn').forEach(btn => {
        btn.addEventListener('click', reopenTodo);
    })

    document.querySelectorAll('#deleteTodoBtn').forEach(btn => {
        btn.addEventListener('click', deleteTodo);
    })

    document.querySelectorAll('#editTodoBtn').forEach(btn => {
        btn.addEventListener('click', editTodo);
    })

    document.querySelectorAll('#editSaveTodoBtn').forEach(btn => {
        btn.addEventListener('click', saveTodo);
    })

    // Drag to reorder
    document.querySelectorAll('.todo').forEach(el => {
        el.addEventListener('dragstart', (e) => {
            draggedId = Number(e.currentTarget.dataset.id);
            e.currentTarget.classList.add('dragging');
        });
        el.addEventListener('dragover', (e) => {
            e.preventDefault();
        });
        el.addEventListener('drop', (e) => {
            e.preventDefault();
            const targetId = Number(e.currentTarget.dataset.id);
            const fromIndex = todos.findIndex(t => t.id === draggedId);
            const toIndex = todos.findIndex(t => t.id === targetId);
            const [moved] = todos.splice(fromIndex, 1);
            todos.splice(toIndex, 0, moved);
            draggedId = null;
            saveToLocalStorage();
            renderTodos();
        });
    });
}

function doFilterBy(filterBy) {
    return todos.filter(t => {
        if(filterBy === FILTER_BY.ALL) {
            return true;
        }
        if(filterBy === FILTER_BY.COMPLETED) {
            return t.completed;
        }
        if(filterBy === FILTER_BY.OPEN) {
            return !t.completed;
        }
    });
}

function completeTodo(e) {
    const id = Number(e.currentTarget.dataset.id);
    const todo = todos.find(t => t.id === id);
    todo.completed = true;
    saveToLocalStorage();
    renderTodos();
}

function reopenTodo(e) {
    const id = Number(e.currentTarget.dataset.id);
    const todo = todos.find(t => t.id === id);
    todo.completed = false;
    saveToLocalStorage();
    renderTodos();
}

function deleteTodo(e) {
    const id = Number(e.currentTarget.dataset.id);
    const todo = todos.find(t => t.id === id);
    const index = todos.indexOf(todo);
    todos.splice(index, 1);
    saveToLocalStorage();
    renderTodos();
}

function editTodo(e) {
    const id = Number(e.currentTarget.dataset.id);
    const todo = todos.find(t => t.id === id);
    todo.editing = true;
    renderTodos();
}

function saveTodo(e) {
    const id = Number(e.currentTarget.dataset.id);
    const todo = todos.find(t => t.id === id);
    // we need to find the correct input field, because there are multiple ones and we cant just do querySelector for id, because it will return the first one, so we need to use the id of the todo to find the correct input field
    const editInput = document.querySelector('#editInput-' + id);
    todo.text = editInput.value;
    todo.editing = false;
    saveToLocalStorage();
    renderTodos();
}


function renderTodo(todo) {
    return `<div class="todo ${todo.completed ? 'completed' : ''}" draggable="true" data-id="${todo?.id}">
        <div class="todo-info">
            ${todo.editing ?
                '<input type="text" id="editInput-' + todo.id + '" value="' + todo.text + '" />' :
                '<div class="todo-title">' + todo.text + '</div>'
            }
            <div class="todo-created-date">${formatDate(todo?.createdDate)}</div>
        </div>
        <div class="todo-controls">
            ${!todo.editing ?
                '<button id="editTodoBtn" class="todo-button" data-id="' + todo.id + '">Edit</button>'
                :
                '<button id="editSaveTodoBtn" class="todo-button" data-id="' + todo.id + '">Save</button>'
            }
            ${todo.completed
        ? '<button id="reopenTodoBtn" class="todo-button" data-id="' + todo.id + '">Re-open</button>'
        : '<button id="completeTodoBtn" class="todo-button" data-id="' + todo.id + '">Complete</button>'
    }
            <button id="deleteTodoBtn" class="todo-button" data-id="${todo.id}">Delete</button>
        </div>
    </div>`
}

function formatDate(date) {
    return new Date(date).toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' });
}


// Local storage
function saveToLocalStorage() {
    localStorage.setItem(TODOS_DB_IDENTIFIER, JSON.stringify(todos));
}

function getFromLocalStorage() {
    const data = localStorage.getItem(TODOS_DB_IDENTIFIER);
    if(data && data.length > 0) {
        return JSON.parse(data);
    }
    return null;
}