/**
 * Modal Manager - Soluciona problemas comunes de modales
 * - No cierra al hacer click en inputs, selects, botones, etc.
 * - No cierra al presionar Enter en inputs numéricos
 * - Cierra solo al click en overlay (fondo oscuro)
 * - Soporte para ESC para cerrar
 * 
 * Uso: import './modal-manager.js'  o  <script src="modal-manager.js"></script>
 */
(function() {
    'use strict';

    // Elementos que NO deben cerrar el modal al hacer click
    const FORM_ELEMENTS = ['INPUT', 'SELECT', 'TEXTAREA', 'BUTTON', 'LABEL', 'OPTION', 'FIELDSET', 'LEGEND'];
    
    // Selector para el contenido del modal (la caja blanca)
    const MODAL_CONTENT_SELECTOR = '.modal, .modal-content, .modal-body, [class*="modal-"]';

    // Inicializar delegación de eventos
    function initModalManager() {
        // 1. Click en overlay para cerrar (pero no en elementos del modal)
        document.addEventListener('click', handleOverlayClick, true);
        
        // 2. Prevenir submit en Enter en inputs numéricos
        document.addEventListener('keydown', handleKeydown, true);
        
        // 3. Cerrar con tecla ESC
        document.addEventListener('keydown', handleEscapeKey, true);
        
        // 4. Auto-inicializar modales existentes
        observeModals();
    }

    // Manejar click en overlay
    function handleOverlayClick(e) {
        // Solo actuar sobre overlays
        if (!e.target.classList.contains('modal-overlay')) return;
        
        // No cerrar si el click es en un elemento de formulario
        if (isFormElement(e.target)) return;
        
        // No cerrar si el click está dentro de .modal
        if (e.target.closest(MODAL_CONTENT_SELECTOR)) return;
        
        // Cerrar modal
        e.target.classList.remove('open');
    }

    // Verificar si es elemento de formulario
    function isFormElement(el) {
        if (!el || !el.tagName) return false;
        
        // Verificar tagName
        if (FORM_ELEMENTS.includes(el.tagName)) return true;
        
        // Verificar si está dentro de un formulario
        if (el.closest('form')) return true;
        
        // Verificar atributos comunes de formulario
        const formAttrs = ['contenteditable', 'data-modal-ignore-close'];
        if (formAttrs.some(attr => el.hasAttribute && el.hasAttribute(attr))) return true;
        
        return false;
    }

    // Prevenir submit en Enter en inputs numéricos
    function handleKeydown(e) {
        if (e.key !== 'Enter') return;
        
        const target = e.target;
        if (target.tagName === 'INPUT' && target.type === 'number') {
            e.preventDefault();
            target.blur(); // Quita foco para evitar submit
        }
    }

    // Cerrar con ESC
    function handleEscapeKey(e) {
        if (e.key !== 'Escape') return;
        
        const openModal = document.querySelector('.modal-overlay.open');
        if (openModal) {
            openModal.classList.remove('open');
        }
    }

    // Observer para modales dinámicos
    function observeModals() {
        const observer = new MutationObserver((mutations) => {
            mutations.forEach(mutation => {
                mutation.addedNodes.forEach(node => {
                    if (node.nodeType === 1 && node.classList?.contains('modal-overlay')) {
                        // Asegurar que el modal tenga z-index correcto
                        node.style.zIndex = '1000';
                    }
                });
            });
        });
        
        observer.observe(document.body, { childList: true, subtree: true });
    }

    // API pública para abrir/cerrar modales programáticamente
    window.ModalManager = {
        open: function(modalId) {
            const modal = document.getElementById(modalId);
            if (modal) modal.classList.add('open');
        },
        close: function(modalId) {
            const modal = document.getElementById(modalId);
            if (modal) modal.classList.remove('open');
        },
        closeAll: function() {
            document.querySelectorAll('.modal-overlay.open').forEach(m => m.classList.remove('open'));
        }
    };

    // Auto-inicializar cuando el DOM esté listo
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initModalManager);
    } else {
        initModalManager();
    }

})();