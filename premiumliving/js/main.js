// Confirmation Dialog
function showConfirm(message, onConfirm, onCancel) {
    const modal = document.getElementById('confirmModal');
    const messageEl = document.getElementById('confirmMessage');
    const confirmBtn = document.getElementById('confirmBtn');
    const cancelBtn = document.getElementById('cancelBtn');
    
    messageEl.textContent = message;
    modal.style.display = 'flex';
    
    const handleConfirm = () => {
        modal.style.display = 'none';
        if (onConfirm) onConfirm();
        cleanup();
    };
    
    const handleCancel = () => {
        modal.style.display = 'none';
        if (onCancel) onCancel();
        cleanup();
    };
    
    const cleanup = () => {
        confirmBtn.removeEventListener('click', handleConfirm);
        cancelBtn.removeEventListener('click', handleCancel);
    };
    
    confirmBtn.addEventListener('click', handleConfirm);
    cancelBtn.addEventListener('click', handleCancel);
}

// Sort Table Function
function sortTable(tableId, columnIndex, ascending = true) {
    const table = document.getElementById(tableId);
    const tbody = table.tBodies[0];
    const rows = Array.from(tbody.rows);
    
    rows.sort((a, b) => {
        let aVal = a.cells[columnIndex].textContent;
        let bVal = b.cells[columnIndex].textContent;
        
        // Check if numeric
        if (!isNaN(aVal) && !isNaN(bVal)) {
            aVal = parseFloat(aVal);
            bVal = parseFloat(bVal);
        }
        
        if (ascending) {
            return aVal > bVal ? 1 : -1;
        } else {
            return aVal < bVal ? 1 : -1;
        }
    });
    
    // Reorder rows
    rows.forEach(row => tbody.appendChild(row));
}

// Form Validation
function validateForm(formId, rules) {
    const form = document.getElementById(formId);
    const inputs = form.querySelectorAll('input, select, textarea');
    let isValid = true;
    
    inputs.forEach(input => {
        if (input.hasAttribute('required') && !input.value.trim()) {
            showError(input, 'This field is required');
            isValid = false;
        } else if (input.type === 'email' && input.value && !isValidEmail(input.value)) {
            showError(input, 'Please enter a valid email');
            isValid = false;
        } else if (input.type === 'tel' && input.value && !isValidPhone(input.value)) {
            showError(input, 'Please enter a valid phone number');
            isValid = false;
        } else {
            clearError(input);
        }
    });
    
    return isValid;
}

function isValidEmail(email) {
    return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
}

function isValidPhone(phone) {
    return /^[\d\s-+()]{8,20}$/.test(phone);
}

function showError(input, message) {
    const formGroup = input.closest('.form-group');
    let errorEl = formGroup.querySelector('.error-message');
    
    if (!errorEl) {
        errorEl = document.createElement('span');
        errorEl.className = 'error-message';
        formGroup.appendChild(errorEl);
    }
    
    errorEl.textContent = message;
    errorEl.style.color = '#e74c3c';
    errorEl.style.fontSize = '0.8rem';
    errorEl.style.marginTop = '5px';
    input.style.borderColor = '#e74c3c';
}

function clearError(input) {
    const formGroup = input.closest('.form-group');
    const errorEl = formGroup.querySelector('.error-message');
    if (errorEl) {
        errorEl.remove();
    }
    input.style.borderColor = '#ddd';
}

// Load furniture data (demo)
async function loadFurnitureList(containerId) {
    const container = document.getElementById(containerId);
    if (!container) return;
    
    // Sample furniture data
    const furnitureItems = [
        { id: 1, name: 'Oak Dining Chair', price: 450, stock: 50, image: 'chair-oak.jpg', desc: 'Classic style dining chair made of solid oak.' },
        { id: 2, name: 'Large Dining Table', price: 2500, stock: 15, image: 'table-dining.jpg', desc: '6-seater dining table, perfect for families.' },
        { id: 3, name: '3-Seater Fabric Sofa', price: 3800, stock: 8, image: 'sofa-fabric.jpg', desc: 'Comfortable grey fabric sofa with foam filling.' },
        { id: 4, name: 'Wooden Wardrobe', price: 1800, stock: 12, image: 'wardrobe-wooden.jpg', desc: 'Double door wardrobe with hanging space.' },
        { id: 5, name: 'Industrial Bookshelf', price: 1200, stock: 0, image: 'bookshelf-industrial.jpg', desc: 'Modern style bookshelf with steel frame.' },
        { id: 6, name: 'Queen Size Bed Frame', price: 2200, stock: 5, image: 'bed-queen.jpg', desc: 'Sturdy bed frame for queen size mattress.' }
    ];
    
    container.innerHTML = furnitureItems.map(item => `
        <div class="furniture-card">
            <div class="furniture-image">
                <img src="../images/furniture/${item.image}" alt="${item.name}" onerror="this.src='../images/placeholder.jpg'">
            </div>
            <div class="furniture-info">
                <h3>${item.name}</h3>
                <p class="furniture-desc">${item.desc}</p>
                <div class="furniture-price">$${item.price.toFixed(2)}</div>
                <span class="furniture-stock ${item.stock > 0 ? 'stock-available' : 'stock-out'}">
                    ${item.stock > 0 ? `In Stock: ${item.stock}` : 'Sold Out'}
                </span>
                <button class="btn btn-primary" onclick="addToCart(${item.id})" ${item.stock === 0 ? 'disabled' : ''}>
                    Add to Order
                </button>
            </div>
        </div>
    `).join('');
}

// Cart functionality
let cart = [];

function addToCart(furnitureId) {
    // Demo cart functionality
    alert('Item added to cart! (Demo)');
}

function updateCartDisplay() {
    // Implement cart display update
    console.log('Cart updated:', cart);
}

// Date validation
function validateDeliveryDate(inputId) {
    const input = document.getElementById(inputId);
    if (!input) return;
    
    const selectedDate = new Date(input.value);
    const today = new Date();
    const minDate = new Date();
    minDate.setDate(today.getDate() + 3); // Minimum 3 days ahead
    
    if (selectedDate < minDate) {
        alert('Delivery date must be at least 3 days from today');
        input.value = '';
    }
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    // Load furniture list if on make-orders page
    if (document.getElementById('furnitureList')) {
        loadFurnitureList('furnitureList');
    }
    
    // Add date validation
    const deliveryDate = document.getElementById('deliveryDate');
    if (deliveryDate) {
        deliveryDate.addEventListener('change', () => validateDeliveryDate('deliveryDate'));
    }
    
    // Add sort functionality to tables
    document.querySelectorAll('th[data-sort]').forEach(th => {
        th.addEventListener('click', () => {
            const tableId = th.closest('table').id;
            const columnIndex = th.cellIndex;
            const ascending = th.getAttribute('data-sort') !== 'desc';
            sortTable(tableId, columnIndex, ascending);
            th.setAttribute('data-sort', ascending ? 'desc' : 'asc');
        });
    });
});