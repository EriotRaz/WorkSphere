/**
 * Form Handler - Client-side form UX improvements
 * Double-submit prevention, loading states, validation, offline queue
 */

(function() {
    'use strict';

    // ===== STATE =====
    const submittingForms = new WeakSet();
    const offlineQueue = [];
    let isOnline = navigator.onLine;

    // ===== ONLINE/OFFLINE DETECTION =====
    function updateOnlineStatus() {
        isOnline = navigator.onLine;
        document.documentElement.classList.toggle('offline', !isOnline);
        
        if (isOnline && offlineQueue.length > 0) {
            processOfflineQueue();
        }
    }

    window.addEventListener('online', updateOnlineStatus);
    window.addEventListener('offline', updateOnlineStatus);
    updateOnlineStatus();

    // ===== OFFLINE QUEUE =====
    function queueForOffline(form, formData) {
        const action = form.action || window.location.href;
        const method = form.method || 'POST';
        
        offlineQueue.push({
            action,
            method,
            formData,
            timestamp: Date.now(),
            formId: form.dataset.formId || generateFormId(form)
        });
        
        saveOfflineQueue();
        showToast('Hors ligne — l\'action sera envoyée dès le retour de la connexion', 'warning');
    }

    function saveOfflineQueue() {
        try {
            localStorage.setItem('worksphere_offline_queue', JSON.stringify(offlineQueue));
        } catch (e) {
            console.warn('Impossible de sauvegarder la file hors ligne:', e);
        }
    }

    function loadOfflineQueue() {
        try {
            const stored = localStorage.getItem('worksphere_offline_queue');
            if (stored) {
                const parsed = JSON.parse(stored);
                offlineQueue.push(...parsed);
            }
        } catch (e) {
            console.warn('Impossible de charger la file hors ligne:', e);
        }
    }

    function processOfflineQueue() {
        const queue = [...offlineQueue];
        offlineQueue.length = 0;
        
        queue.forEach(item => {
            fetch(item.action, {
                method: item.method,
                body: item.formData,
                credentials: 'same-origin',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-Offline-Queue': 'true'
                }
            }).then(response => {
                if (!response.ok) throw new Error('Échec envoi différé');
                showToast('Action envoyée avec succès', 'success');
            }).catch(err => {
                console.warn('Échec envoi différé:', err);
                offlineQueue.push(item);
            });
        });
        
        saveOfflineQueue();
    }

    // ===== HELPERS =====
    function generateFormId(form) {
        const id = 'form_' + Math.random().toString(36).substr(2, 9);
        form.dataset.formId = id;
        return id;
    }

    function showToast(message, type = 'info') {
        // Remove existing toasts
        const existing = document.querySelector('.toast');
        if (existing) existing.remove();

        const toast = document.createElement('div');
        toast.className = `toast toast-${type}`;
        toast.setAttribute('role', 'alert');
        toast.setAttribute('aria-live', 'polite');
        toast.textContent = message;
        
        document.body.appendChild(toast);
        
        // Animate in
        requestAnimationFrame(() => toast.classList.add('show'));
        
        // Auto remove
        setTimeout(() => {
            toast.classList.remove('show');
            setTimeout(() => toast.remove(), 300);
        }, 4000);
    }

    function setButtonLoading(button, loading) {
        if (loading) {
            button.dataset.originalText = button.innerHTML;
            button.disabled = true;
            button.innerHTML = '<span class="spinner" style="width:16px;height:16px;border-width:2px;margin-right:8px"></span> Envoi…';
            button.classList.add('loading');
        } else {
            button.disabled = false;
            button.innerHTML = button.dataset.originalText || button.innerHTML;
            button.classList.remove('loading');
        }
    }

    function showFieldError(input, message) {
        clearFieldError(input);
        
        input.classList.add('error');
        input.setAttribute('aria-invalid', 'true');
        
        const errorEl = document.createElement('div');
        errorEl.className = 'field-error';
        errorEl.setAttribute('role', 'alert');
        errorEl.textContent = message;
        
        input.parentNode.appendChild(errorEl);
    }

    function clearFieldError(input) {
        input.classList.remove('error');
        input.removeAttribute('aria-invalid');
        
        const existing = input.parentNode.querySelector('.field-error');
        if (existing) existing.remove();
    }

    function validateField(input) {
        clearFieldError(input);
        
        // Required
        if (input.required && !input.value.trim()) {
            showFieldError(input, 'Ce champ est requis');
            return false;
        }
        
        // Type-specific validation
        if (input.type === 'email' && input.value && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(input.value)) {
            showFieldError(input, 'Format d\'email invalide');
            return false;
        }
        
        if (input.type === 'password' && input.hasAttribute('minlength') && input.value.length < parseInt(input.getAttribute('minlength'))) {
            showFieldError(input, `Au moins ${input.getAttribute('minlength')} caractères`);
            return false;
        }
        
        // Pattern validation
        if (input.pattern && input.value && !new RegExp(input.pattern).test(input.value)) {
            showFieldError(input, input.title || 'Format invalide');
            return false;
        }
        
        return true;
    }

    function validateForm(form) {
        const inputs = form.querySelectorAll('input[required], textarea[required], select[required], input[pattern], input[minlength]');
        let isValid = true;
        let firstInvalid = null;
        
        inputs.forEach(input => {
            if (!validateField(input)) {
                isValid = false;
                if (!firstInvalid) firstInvalid = input;
            }
        });
        
        // Password confirmation check
        const password = form.querySelector('input[name="password"]');
        const confirm = form.querySelector('input[name="password_confirm"]');
        if (password && confirm && password.value !== confirm.value) {
            showFieldError(confirm, 'Les mots de passe ne correspondent pas');
            isValid = false;
            if (!firstInvalid) firstInvalid = confirm;
        }
        
        if (firstInvalid) {
            firstInvalid.focus();
            firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
        
        return isValid;
    }

    // ===== MAIN FORM HANDLER =====
    function handleSubmit(event) {
        const form = event.target;
        
        // Skip if already submitting
        if (submittingForms.has(form)) {
            event.preventDefault();
            return false;
        }
        
        // Validate
        if (!validateForm(form)) {
            event.preventDefault();
            return false;
        }
        
        // Offline handling
        if (!isOnline) {
            const formData = new FormData(form);
            queueForOffline(form, formData);
            event.preventDefault();
            return false;
        }
        
        // Double-submit prevention
        submittingForms.add(form);
        
        const submitBtn = form.querySelector('button[type="submit"], input[type="submit"]');
        if (submitBtn) {
            setButtonLoading(submitBtn, true);
        }
        
        // Add deduplication key for idempotency
        const dedupKey = 'dedup_' + Date.now() + '_' + Math.random().toString(36).substr(2, 9);
        const dedupInput = document.createElement('input');
        dedupInput.type = 'hidden';
        dedupInput.name = '_dedup';
        dedupInput.value = dedupKey;
        form.appendChild(dedupInput);
        
        // Allow normal form submission (page reload handles response)
        // For AJAX forms, you'd handle differently
        
        // Safety timeout - re-enable button after 10s if something goes wrong
        setTimeout(() => {
            submittingForms.delete(form);
            if (submitBtn) setButtonLoading(submitBtn, false);
        }, 10000);
    }

    function handleInput(event) {
        const input = event.target;
        if (input.classList.contains('error')) {
            validateField(input);
        }
    }

    function handleBlur(event) {
        const input = event.target;
        if (input.required || input.pattern || input.hasAttribute('minlength')) {
            validateField(input);
        }
    }

    // ===== INITIALIZATION =====
    function init() {
        loadOfflineQueue();
        
        // Attach to all forms
        document.querySelectorAll('form').forEach(form => {
            // Skip forms that handle their own submission (e.g., search)
            if (form.dataset.noAutoSubmit) return;
            
            form.addEventListener('submit', handleSubmit);
            
            // Real-time validation
            form.querySelectorAll('input, textarea, select').forEach(input => {
                input.addEventListener('input', handleInput);
                input.addEventListener('blur', handleBlur);
            });
        });
        
        // Process queue if online
        if (isOnline && offlineQueue.length > 0) {
            processOfflineQueue();
        }
    }

    // Auto-init on DOM ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }

    // Expose for manual use
    window.WorkSphereForms = {
        validateForm,
        showToast,
        setButtonLoading,
        queueForOffline,
        processOfflineQueue
    };
})();