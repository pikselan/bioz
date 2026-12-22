/* Drag-and-drop ordering of bio blocks (mouse and touch). Up/down buttons work without JS. */
(function () {
    'use strict';

    var list = document.querySelector('[data-sortable]');
    if (!list || !list.getAttribute('data-token')) {
        return;
    }
    var status = document.querySelector('[data-sort-status]');
    var preview = document.querySelector('[data-preview]');
    var dragging = null;
    var startOrder = '';

    function order() {
        return Array.prototype.map.call(list.querySelectorAll('[data-block-id]'), function (row) {
            return parseInt(row.getAttribute('data-block-id'), 10);
        });
    }

    function save() {
        fetch(list.getAttribute('data-sortable'), {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-Token': list.getAttribute('data-token')
            },
            body: JSON.stringify({ order: order() })
        }).then(function (response) {
            if (!response.ok) {
                throw new Error('save failed');
            }
            if (status) {
                status.textContent = 'Urutan disimpan';
                setTimeout(function () { status.textContent = ''; }, 2000);
            }
            if (preview) {
                preview.src = preview.getAttribute('src');
            }
        }).catch(function () {
            window.location.reload();
        });
    }

    list.addEventListener('pointerdown', function (event) {
        var handle = event.target.closest('[data-drag-handle]');
        if (!handle || event.button > 0) {
            return;
        }
        dragging = handle.closest('[data-block-id]');
        startOrder = order().join();
        // Capture on the list: the dragged row is moved in the DOM while dragging.
        list.setPointerCapture(event.pointerId);
        dragging.classList.add('opacity-60', 'ring-2', 'ring-brand-500');
        event.preventDefault();
    });

    list.addEventListener('pointermove', function (event) {
        if (!dragging) {
            return;
        }
        var element = document.elementFromPoint(event.clientX, event.clientY);
        var row = element && element.closest('[data-block-id]');
        if (row && row !== dragging && list.contains(row)) {
            var box = row.getBoundingClientRect();
            var after = event.clientY > box.top + box.height / 2;
            list.insertBefore(dragging, after ? row.nextSibling : row);
        }
        if (event.clientY < 90) {
            window.scrollBy(0, -10);
        } else if (event.clientY > window.innerHeight - 60) {
            window.scrollBy(0, 10);
        }
    });

    function finish() {
        if (!dragging) {
            return;
        }
        dragging.classList.remove('opacity-60', 'ring-2', 'ring-brand-500');
        dragging = null;
        if (order().join() !== startOrder) {
            save();
        }
    }

    list.addEventListener('pointerup', finish);
    list.addEventListener('pointercancel', finish);
})();
