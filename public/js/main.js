/**
 * Стоматология Вильдан
 * Основной JavaScript файл
 */

// Уведомления
function showNotification(message, type = 'success') {
    const notification = document.createElement('div');
    notification.className = `notification ${type}`;
    notification.textContent = message;
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.remove();
    }, 3000);
}

// Валидация телефона
function validatePhone(phone) {
    const phoneRegex = /^(\+7|7|8)?[\s\-]?\(?[0-9]{3}\)?[\s\-]?[0-9]{3}[\s\-]?[0-9]{2}[\s\-]?[0-9]{2}$/;
    return phoneRegex.test(phone);
}

// Валидация email
function validateEmail(email) {
    const emailRegex = /^[^\s@]+@([^\s@.,]+\.)+[^\s@.,]{2,}$/;
    return emailRegex.test(email);
}

// Валидация имени (минимум 2 буквы)
function validateName(name) {
    return name && name.trim().length >= 2;
}

// Форматирование телефона при вводе
function formatPhone(input) {
    let value = input.value.replace(/\D/g, '');
    if (value.length > 11) value = value.slice(0, 11);
    
    if (value.length >= 1) {
        value = '+' + value;
    }
    input.value = value;
}

// Подтверждение действия
function confirmAction(message) {
    return confirm(message);
}

// Загрузка содержимого через fetch
async function fetchData(url, method = 'GET', data = null) {
    const options = {
        method: method,
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        }
    };
    
    if (data && method === 'POST') {
        options.body = new URLSearchParams(data);
    }
    
    try {
        const response = await fetch(url, options);
        return await response.json();
    } catch (error) {
        console.error('Ошибка:', error);
        showNotification('Ошибка соединения', 'error');
        return null;
    }
}

// Инициализация при загрузке страницы
document.addEventListener('DOMContentLoaded', function() {
    // Маска для телефона
    const phoneInputs = document.querySelectorAll('input[type="tel"], input[name="phone"]');
    phoneInputs.forEach(input => {
        input.addEventListener('input', () => formatPhone(input));
    });
    
    // Подтверждение удаления
    const deleteButtons = document.querySelectorAll('.delete-btn, [action*="/delete"] button');
    deleteButtons.forEach(btn => {
        btn.addEventListener('click', (e) => {
            if (!confirmAction('Вы уверены, что хотите удалить?')) {
                e.preventDefault();
            }
        });
    });
    
    // Подтверждение отмены записи
    const cancelButtons = document.querySelectorAll('[action*="/cancel"] button');
    cancelButtons.forEach(btn => {
        btn.addEventListener('click', (e) => {
            if (!confirmAction('Вы уверены, что хотите отменить запись?')) {
                e.preventDefault();
            }
        });
    });
});

// Экспорт для использования в других файлах
window.showNotification = showNotification;
window.validatePhone = validatePhone;
window.validateEmail = validateEmail;
window.validateName = validateName;
window.confirmAction = confirmAction;
window.fetchData = fetchData;