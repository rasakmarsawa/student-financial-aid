document.addEventListener('DOMContentLoaded', function() {
    initFormValidation();
    initFileUpload();
    initNumberFormatting();
    initTooltips();
});

function initFormValidation() {
    const forms = document.querySelectorAll('form[novalidate]');
    
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            if (!validateForm(this)) {
                e.preventDefault();
            }
        });
        
        const inputs = form.querySelectorAll('input, select, textarea');
        inputs.forEach(input => {
            input.addEventListener('blur', function() {
                validateField(this);
            });
            
            input.addEventListener('input', function() {
                if (this.classList.contains('border-red-500')) {
                    validateField(this);
                }
            });
        });
    });
}

function validateForm(form) {
    let isValid = true;
    const inputs = form.querySelectorAll('input[required], select[required], textarea[required]');
    
    inputs.forEach(input => {
        if (!validateField(input)) {
            isValid = false;
        }
    });
    
    return isValid;
}

function validateField(field) {
    const value = field.value.trim();
    let isValid = true;
    let errorMessage = '';
    
    field.classList.remove('border-red-500');
    removeErrorMessage(field);
    
    if (field.hasAttribute('required') && value === '') {
        isValid = false;
        errorMessage = 'This field is required';
    } else if (field.type === 'number' && value !== '') {
        const num = parseFloat(value);
        const min = field.hasAttribute('min') ? parseFloat(field.getAttribute('min')) : null;
        const max = field.hasAttribute('max') ? parseFloat(field.getAttribute('max')) : null;
        
        if (isNaN(num)) {
            isValid = false;
            errorMessage = 'Must be a valid number';
        } else if (min !== null && num < min) {
            isValid = false;
            errorMessage = `Must be at least ${min}`;
        } else if (max !== null && num > max) {
            isValid = false;
            errorMessage = `Must be at most ${max}`;
        }
    } else if (field.type === 'text' && field.pattern && value !== '') {
        const pattern = new RegExp(field.pattern);
        if (!pattern.test(value)) {
            isValid = false;
            if (field.id === 'nisn') {
                errorMessage = 'NISN must be exactly 10 digits';
            } else if (field.id === 'phone_number') {
                errorMessage = 'Phone number must be 10-14 digits';
            } else {
                errorMessage = 'Invalid format';
            }
        }
    }
    
    if (!isValid) {
        field.classList.add('border-red-500');
        showErrorMessage(field, errorMessage);
    }
    
    return isValid;
}

function showErrorMessage(field, message) {
    const errorDiv = document.createElement('p');
    errorDiv.className = 'mt-1 text-sm text-red-600 field-error';
    errorDiv.textContent = message;
    errorDiv.id = `${field.id}-error`;
    field.setAttribute('aria-describedby', errorDiv.id);
    field.parentNode.appendChild(errorDiv);
}

function removeErrorMessage(field) {
    const errorDiv = document.getElementById(`${field.id}-error`);
    if (errorDiv) {
        errorDiv.remove();
    }
    field.removeAttribute('aria-describedby');
}

function initFileUpload() {
    const fileInputs = document.querySelectorAll('input[type="file"]');
    
    fileInputs.forEach(input => {
        input.addEventListener('change', function() {
            validateFile(this);
            updateFileLabel(this);
        });
    });
}

function validateFile(input) {
    const file = input.files[0];
    if (!file) return true;
    
    const maxSize = 2 * 1024 * 1024;
    const allowedTypes = ['application/pdf', 'image/jpeg', 'image/png'];
    
    let isValid = true;
    let errorMessage = '';
    
    input.classList.remove('border-red-500');
    removeErrorMessage(input);
    
    if (file.size > maxSize) {
        isValid = false;
        errorMessage = 'File size must not exceed 2 MB';
    }
    
    if (!allowedTypes.includes(file.type)) {
        isValid = false;
        errorMessage = 'Only PDF, JPG, and PNG files are allowed';
    }
    
    if (!isValid) {
        input.classList.add('border-red-500');
        showErrorMessage(input, errorMessage);
        input.value = '';
    }
    
    return isValid;
}

function updateFileLabel(input) {
    const file = input.files[0];
    if (file) {
        const label = input.parentNode.querySelector('label[for="' + input.id + '"]');
        if (label) {
            const originalText = label.dataset.originalText || label.textContent.split(' (')[0];
            label.dataset.originalText = originalText;
            label.textContent = `${originalText} - ${file.name} (${formatFileSize(file.size)})`;
        }
    }
}

function formatFileSize(bytes) {
    if (bytes < 1024) return bytes + ' B';
    if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
    return (bytes / (1024 * 1024)).toFixed(1) + ' MB';
}

function initNumberFormatting() {
    // Number formatting removed - causes issues with HTML5 number input validation
    // Server-side validation handles the numeric values
}

function initTooltips() {
    const tooltips = document.querySelectorAll('[data-tooltip]');
    
    tooltips.forEach(element => {
        element.addEventListener('mouseenter', showTooltip);
        element.addEventListener('mouseleave', hideTooltip);
    });
}

function showTooltip(e) {
    const tooltip = document.createElement('div');
    tooltip.className = 'absolute z-50 px-2 py-1 text-xs text-white bg-gray-900 rounded shadow-lg tooltip-popup';
    tooltip.textContent = e.target.dataset.tooltip;
    tooltip.style.top = `${e.target.offsetTop - 30}px`;
    tooltip.style.left = `${e.target.offsetLeft}px`;
    
    document.body.appendChild(tooltip);
    e.target._tooltip = tooltip;
}

function hideTooltip(e) {
    if (e.target._tooltip) {
        e.target._tooltip.remove();
        e.target._tooltip = null;
    }
}

function formatCurrency(amount) {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0
    }).format(amount);
}

function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

function confirmAction(message, callback) {
    if (confirm(message)) {
        callback();
    }
}

function showNotification(message, type = 'info') {
    const notification = document.createElement('div');
    const colors = {
        success: 'bg-green-500',
        error: 'bg-red-500',
        info: 'bg-blue-500',
        warning: 'bg-yellow-500'
    };
    
    notification.className = `fixed bottom-4 right-4 ${colors[type]} text-white px-4 py-3 rounded-lg shadow-lg z-50 animate-slide-in`;
    notification.textContent = message;
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.classList.add('animate-fade-out');
        setTimeout(() => notification.remove(), 300);
    }, 3000);
}

function formatDate(dateString) {
    const options = { year: 'numeric', month: 'short', day: 'numeric' };
    return new Date(dateString).toLocaleDateString('id-ID', options);
}

function formatDateTime(dateString) {
    const options = { year: 'numeric', month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' };
    return new Date(dateString).toLocaleDateString('id-ID', options);
}

function copyToClipboard(text) {
    navigator.clipboard.writeText(text).then(() => {
        showNotification('Copied to clipboard', 'success');
    }).catch(() => {
        showNotification('Failed to copy', 'error');
    });
}

function printPage() {
    window.print();
}

function goBack() {
    window.history.back();
}