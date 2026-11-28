document.addEventListener('DOMContentLoaded', function () {
    var sidebar = document.getElementById('appSidebar');
    var backdrop = document.querySelector('[data-sidebar-close]');

    function closeSidebar() {
        if (sidebar) sidebar.classList.remove('open');
        if (backdrop) backdrop.classList.remove('show');
    }

    document.querySelectorAll('[data-sidebar-toggle]').forEach(function (button) {
        button.addEventListener('click', function () {
            if (sidebar) sidebar.classList.toggle('open');
            if (backdrop) backdrop.classList.toggle('show');
        });
    });

    if (backdrop) backdrop.addEventListener('click', closeSidebar);

    document.querySelectorAll('[data-toggle-password]').forEach(function (button) {
        button.addEventListener('click', function () {
            var input = document.getElementById(button.getAttribute('data-toggle-password'));
            if (!input) return;
            input.type = input.type === 'password' ? 'text' : 'password';
            button.setAttribute('aria-label', input.type === 'password' ? 'Tampilkan kata sandi' : 'Sembunyikan kata sandi');
        });
    });

    document.querySelectorAll('[data-category-select]').forEach(function (select) {
        var field = select.closest('[data-category-field]');
        var newCategoryField = field && field.querySelector('[data-new-category-field]');
        var newCategoryInput = field && field.querySelector('[data-new-category-input]');
        if (!newCategoryField || !newCategoryInput) return;

        function updateNewCategoryField() {
            var addingCategory = select.value === 'new';
            newCategoryField.hidden = !addingCategory;
            newCategoryInput.disabled = !addingCategory;
            newCategoryInput.required = addingCategory;
            if (!addingCategory) newCategoryInput.value = '';
        }

        select.addEventListener('change', updateNewCategoryField);
        updateNewCategoryField();
    });

    document.querySelectorAll('[data-confirm]').forEach(function (form) {
        if (form.tagName === 'FORM') {
            form.addEventListener('submit', function (event) {
                if (!window.confirm(form.getAttribute('data-confirm'))) event.preventDefault();
            });
        } else {
            form.addEventListener('click', function (event) {
                if (!window.confirm(form.getAttribute('data-confirm'))) event.preventDefault();
            });
        }
    });

    document.querySelectorAll('[data-image-input]').forEach(function (input) {
        var photoField = input.closest('[data-photo-field]') || input.closest('form');
        var preview = photoField && photoField.querySelector('[data-image-preview]');
        var zone = input.closest('[data-upload-zone]');
        var filename = photoField && photoField.querySelector('[data-file-name]');
        var maxFiles = input.hasAttribute('data-max-files')
            ? parseInt(input.getAttribute('data-max-files'), 10)
            : 1;
        if (isNaN(maxFiles)) maxFiles = 1;
        var maxTotalSize = parseInt(input.getAttribute('data-max-total-size'), 10) || 2 * 1024 * 1024;
        var photoActions = input.hasAttribute('data-photo-actions');
        var previewUrls = [];

        function clearPreview() {
            previewUrls.forEach(function (url) {
                URL.revokeObjectURL(url);
            });
            previewUrls = [];
            if (preview) {
                preview.innerHTML = '';
                preview.classList.remove('visible', 'multiple-preview');
            }
            if (zone) zone.classList.remove('has-preview');
        }

        function validateFiles(files) {
            var totalSize = 0;
            var invalidMessage = '';
            if (files.length && maxFiles < 1) {
                invalidMessage = 'Produk sudah mencapai batas maksimal 5 foto.';
            } else if (files.length > maxFiles) {
                invalidMessage = 'Pilih maksimal ' + maxFiles + ' foto.';
            }
            files.forEach(function (file) {
                totalSize += file.size;
                if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type) || file.size > 2 * 1024 * 1024) {
                    invalidMessage = 'Pilih foto JPG, PNG, atau WEBP dengan ukuran maksimal 2 MB per foto.';
                }
            });
            if (totalSize > maxTotalSize) {
                invalidMessage = 'Total ukuran foto maksimal ' + Math.floor(maxTotalSize / (1024 * 1024)) + ' MB.';
            }
            return invalidMessage;
        }

        function setSelectedFiles(files) {
            var transfer = new DataTransfer();
            files.forEach(function (file) {
                transfer.items.add(file);
            });
            input.files = transfer.files;
        }

        function showValidationError(message) {
            input.setCustomValidity(message);
            input.reportValidity();
            input.setCustomValidity('');
        }

        function openFilePicker(multiple, onSelect) {
            var picker = document.createElement('input');
            picker.type = 'file';
            picker.accept = input.accept;
            picker.multiple = multiple;
            picker.className = 'visually-hidden';
            document.body.appendChild(picker);
            picker.addEventListener('change', function () {
                onSelect(Array.prototype.slice.call(picker.files || []));
                picker.remove();
            });
            picker.click();
        }

        function showImages(selectedFiles) {
            var files = Array.prototype.slice.call(selectedFiles || []);
            if (!input.multiple) files = files.slice(0, 1);
            input.setCustomValidity('');
            if (!files.length) {
                clearPreview();
                if (filename && photoActions) filename.textContent = 'Tambah foto produk (bisa pilih beberapa)';
                return;
            }

            var invalidMessage = validateFiles(files);
            if (invalidMessage) {
                showValidationError(invalidMessage);
                input.value = '';
                clearPreview();
                return;
            }

            clearPreview();
            if (preview) {
                files.forEach(function (file, index) {
                    var item = document.createElement(photoActions ? 'div' : 'span');
                    if (photoActions) item.className = 'photo-preview-item';
                    var image = document.createElement('img');
                    image.alt = 'Pratinjau ' + file.name;
                    image.src = URL.createObjectURL(file);
                    previewUrls.push(image.src);
                    item.appendChild(image);
                    if (photoActions) {
                        var actions = document.createElement('div');
                        actions.className = 'photo-preview-actions';
                        var replaceButton = document.createElement('button');
                        replaceButton.className = 'btn btn-light btn-sm';
                        replaceButton.type = 'button';
                        replaceButton.textContent = 'Ganti';
                        replaceButton.setAttribute('aria-label', 'Ganti foto ' + (index + 1));
                        replaceButton.addEventListener('click', function (event) {
                            event.preventDefault();
                            event.stopPropagation();
                            openFilePicker(false, function (replacementFiles) {
                                if (!replacementFiles.length) return;
                                var updatedFiles = Array.prototype.slice.call(input.files);
                                updatedFiles[index] = replacementFiles[0];
                                var validationError = validateFiles(updatedFiles);
                                if (validationError) {
                                    showValidationError(validationError);
                                    return;
                                }
                                setSelectedFiles(updatedFiles);
                                showImages(input.files);
                            });
                        });
                        var removeButton = document.createElement('button');
                        removeButton.className = 'btn btn-outline-danger btn-sm';
                        removeButton.type = 'button';
                        removeButton.textContent = 'Hapus';
                        removeButton.setAttribute('aria-label', 'Hapus foto ' + (index + 1));
                        removeButton.addEventListener('click', function (event) {
                            event.preventDefault();
                            event.stopPropagation();
                            var updatedFiles = Array.prototype.slice.call(input.files);
                            updatedFiles.splice(index, 1);
                            setSelectedFiles(updatedFiles);
                            showImages(input.files);
                        });
                        actions.appendChild(replaceButton);
                        actions.appendChild(removeButton);
                        item.appendChild(actions);
                    }
                    preview.appendChild(item);
                });
                if (photoActions) {
                    var toolbar = document.createElement('div');
                    toolbar.className = 'photo-preview-toolbar';
                    var addButton = document.createElement('button');
                    addButton.className = 'btn btn-primary btn-sm';
                    addButton.type = 'button';
                    addButton.innerHTML = '<i class="fa-solid fa-plus me-1"></i>Tambah foto';
                    addButton.disabled = files.length >= maxFiles;
                    addButton.addEventListener('click', function (event) {
                        event.preventDefault();
                        event.stopPropagation();
                        openFilePicker(true, function (addedFiles) {
                            if (!addedFiles.length) return;
                            var updatedFiles = Array.prototype.slice.call(input.files).concat(addedFiles);
                            var validationError = validateFiles(updatedFiles);
                            if (validationError) {
                                showValidationError(validationError);
                                return;
                            }
                            setSelectedFiles(updatedFiles);
                            showImages(input.files);
                        });
                    });
                    var removeAllButton = document.createElement('button');
                    removeAllButton.className = 'btn btn-outline-danger btn-sm';
                    removeAllButton.type = 'button';
                    removeAllButton.textContent = 'Hapus semua';
                    removeAllButton.addEventListener('click', function (event) {
                        event.preventDefault();
                        event.stopPropagation();
                        setSelectedFiles([]);
                        showImages(input.files);
                    });
                    toolbar.appendChild(addButton);
                    toolbar.appendChild(removeAllButton);
                    preview.appendChild(toolbar);
                    preview.classList.add('multiple-preview');
                }
                preview.classList.add('visible');
            }
            if (zone) zone.classList.add('has-preview');
            if (filename) {
                filename.textContent = input.multiple
                    ? files.length + ' foto dipilih'
                    : files[0].name;
            }
        }

        input.addEventListener('change', function () {
            showImages(input.files);
        });

        if (zone) {
            ['dragenter', 'dragover'].forEach(function (eventName) {
                zone.addEventListener(eventName, function (event) {
                    event.preventDefault();
                    zone.classList.add('dragging');
                });
            });
            ['dragleave', 'drop'].forEach(function (eventName) {
                zone.addEventListener(eventName, function (event) {
                    event.preventDefault();
                    zone.classList.remove('dragging');
                });
            });
            zone.addEventListener('drop', function (event) {
                var files = Array.prototype.slice.call(event.dataTransfer.files || []);
                if (!files.length) return;
                if (!input.multiple) files = files.slice(0, 1);
                setSelectedFiles(files);
                showImages(input.files);
            });
        }
    });

    document.querySelectorAll('[data-quantity-step]').forEach(function (button) {
        button.addEventListener('click', function () {
            var step = parseInt(button.getAttribute('data-quantity-step'), 10);
            var input = button.parentElement.querySelector('input[type="number"]');
            if (!input) return;
            var current = parseInt(input.value, 10) || 1;
            input.value = Math.max(1, Math.min(99, current + step));
            var form = input.closest('form');
            var submitButton = form && form.querySelector('[name="update_cart"]');
            if (!form || !submitButton) return;
            if (form.requestSubmit) form.requestSubmit(submitButton);
            else submitButton.click();
        });
    });

    document.querySelectorAll('[data-product-gallery]').forEach(function (gallery) {
        var mainImage = gallery.querySelector('[data-gallery-main]');
        var counter = gallery.querySelector('[data-gallery-counter]');
        var thumbnails = Array.prototype.slice.call(gallery.querySelectorAll('[data-gallery-image]'));
        thumbnails.forEach(function (thumbnail) {
            thumbnail.addEventListener('click', function () {
                if (!mainImage) return;
                mainImage.src = thumbnail.getAttribute('data-gallery-image');
                mainImage.alt = thumbnail.getAttribute('data-gallery-alt') || mainImage.alt;
                thumbnails.forEach(function (item) {
                    var active = item === thumbnail;
                    item.classList.toggle('active', active);
                    item.setAttribute('aria-pressed', active ? 'true' : 'false');
                });
                if (counter) {
                    counter.textContent = thumbnail.getAttribute('data-gallery-index') + '/' + thumbnails.length;
                }
            });
        });
    });

    var cartSelections = Array.prototype.slice.call(document.querySelectorAll('[data-cart-selection]'));
    var selectAllCart = document.querySelector('[data-cart-select-all]');
    var selectedCartCount = document.querySelector('[data-cart-selected-count]');
    var selectedCartTotal = document.querySelector('[data-cart-selected-total]');
    var cartCheckout = document.querySelector('[data-cart-checkout]');

    function updateCartSelection() {
        var selectedCount = 0;
        var selectedTotal = 0;
        cartSelections.forEach(function (checkbox) {
            if (!checkbox.checked) return;
            selectedCount += 1;
            selectedTotal += Number(checkbox.getAttribute('data-cart-subtotal')) || 0;
        });

        if (selectAllCart) {
            selectAllCart.checked = selectedCount === cartSelections.length;
            selectAllCart.indeterminate = selectedCount > 0 && selectedCount < cartSelections.length;
        }
        if (selectedCartCount) selectedCartCount.textContent = String(selectedCount);
        if (selectedCartTotal) {
            selectedCartTotal.textContent = new Intl.NumberFormat('id-ID', {
                style: 'currency',
                currency: 'IDR',
                maximumFractionDigits: 0
            }).format(selectedTotal);
        }
        if (cartCheckout) cartCheckout.disabled = selectedCount === 0;
    }

    cartSelections.forEach(function (checkbox) {
        checkbox.addEventListener('change', updateCartSelection);
    });
    if (selectAllCart) {
        selectAllCart.addEventListener('change', function () {
            cartSelections.forEach(function (checkbox) {
                checkbox.checked = selectAllCart.checked;
            });
            updateCartSelection();
        });
    }
    if (cartSelections.length) updateCartSelection();

    document.querySelectorAll('[data-payment-option]').forEach(function (option) {
        var radio = option.querySelector('input[type="radio"]');
        if (!radio) return;
        function updateSelected() {
            var selectedMethod = '';
            document.querySelectorAll('[data-payment-option]').forEach(function (item) {
                var itemRadio = item.querySelector('input[type="radio"]');
                if (itemRadio) {
                    item.classList.toggle('selected', itemRadio.checked);
                    if (itemRadio.checked) selectedMethod = itemRadio.value;
                }
            });
            var qrPayment = document.querySelector('[data-qr-payment]');
            if (qrPayment) qrPayment.hidden = selectedMethod !== 'QRIS' && selectedMethod !== 'DANA';
        }
        radio.addEventListener('change', updateSelected);
        updateSelected();
    });
});
