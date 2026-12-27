document.addEventListener('click', function (e) {

    if (e.target.id === 'add-row') {

        const courseBody = document.getElementById('items-body');

        if (!courseBody) return;

        let row = `
            <tr>
                <td>
                    <input type="text"
                        name="serial_number[]"
                        class="form-control"
                        required>
                </td>


                <td>
                    <input type="text"
                        name="product_number[]"
                        class="form-control"
                        required>
                </td>

                <td>
                    <input type="text"
                        name="model[]"
                        class="form-control"
                        readonly
                        required>
                </td>

                <td>
                    <input type="text"
                        name="po_number[]"
                        class="form-control"
                        >
                </td>

                <td>
                    <input type="text"
                        name="price[]"
                        class="form-control currency-input"
                        >
                </td>

                <td>
                    <input type="text"
                        name="note[]"
                        class="form-control"
                        >
                </td>

                <td>
                    <button type="button" class="btn btn-danger remove-row">
                        X
                    </button>
                </td>
            </tr>
        `;

        courseBody.insertAdjacentHTML('beforeend', row);
    }

    // ==========================
    // Remove Row
    // ==========================
    if (e.target.classList.contains('remove-row')) {
        e.target.closest('tr').remove();
    }

    // ==========================
    // Switch Table
    // ==========================
    

});

// document.addEventListener('DOMContentLoaded', function () {

//     const buttons = document.querySelectorAll('.table-btn');
//     const tables = document.querySelectorAll('.ticket-table:not(.always-visible)');

//     buttons.forEach(button => {

//         button.addEventListener('click', function () {

//             // Ẩn tất cả bảng
//             tables.forEach(table => {
//                 table.classList.add('d-none');
//             });

//             // Hiện bảng được chọn
//             const target = document.getElementById(this.dataset.target);

//             if (target) {
//                 target.classList.remove('d-none');
//             }

//         });

//     });

// });

const formatDotNumber = (val) => {
    if (val === undefined || val === null || val === '') return '';

    const str = String(val).trim();
    if (str === '-') return '-';

    const isNegative = str.startsWith('-');

    // Nếu là số thập phân chuẩn từ DB (VD: "-1500000.00"), bỏ phần thập phân dư
    const integerPart = str.split('.')[0];
    const digits = integerPart.replace(/[^\d]/g, '');

    if (!digits) return '';

    const formatted = Number(digits).toLocaleString('vi-VN');
    return isNegative ? '-' + formatted : formatted;
};

document.querySelectorAll('.btn-edit-po').forEach(button => {

    button.addEventListener('click', function () {
        const form = document.getElementById('edit-hps-po-details');
        document.getElementById('edit-t1').value =
            this.dataset.t1;

        document.getElementById('edit-po-number').value =
            this.dataset.po_number;

        document.getElementById('edit-total-money').value =
            formatDotNumber(this.dataset.total_money);

        document.getElementById('edit-remained-money').value =
            formatDotNumber(this.dataset.remained_money);
        
        document.getElementById('edit-start-date').value =
            this.dataset.start_date;

        document.getElementById('edit-end-date').value =
            this.dataset.end_date;

        document.getElementById('edit-status').value =
            this.dataset.status;

        // Reset file input cũ để tránh giữ file của lần edit trước
        const fileInput = document.getElementById('edit-attachments');
        fileInput.value = '';

        // Cập nhật action form (đảm bảo route có {id} nếu controller nhận $id)
        if (form) {
            form.action = '/edit-hps-purchase-order/' + this.dataset.id;
        }

        // Render lại danh sách file hiện tại của PO này
        const tbody = document.getElementById('edit-attachments-tbody');
        tbody.innerHTML = '';

        let attachments = [];
        try {
            attachments = JSON.parse(this.dataset.attachments || '[]');
        } catch (e) {
            attachments = [];
        }

        if (!attachments.length) {
            tbody.innerHTML = `<tr><td colspan="2" class="text-muted">Chưa có file đính kèm</td></tr>`;
            return;
        }

        attachments.forEach(att => {
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td>${att.name ?? 'File đính kèm'}</td>
                <td>
                    <a href="${att.url}" target="_blank" class="btn btn-info btn-sm">
                        <i class="ti-eye"></i>
                    </a>
                    <input type="checkbox" name="delete_files[]" value="${att.id}" id="del_${att.id}">
                    <label for="del_${att.id}">Xóa</label>
                </td>
            `;
            tbody.appendChild(tr);
        });

        document.getElementById('edit-hps-purchase-order').action =
            '/edit-hps-purchase-order/' + this.dataset.id;

        
        // console.log(document.getElementById('edit-thermal-event-part-details').action);

    });

});

document.addEventListener('change', async function (e) {
    
    // ==============================================================
    // TRƯỜNG HỢP 1: Xử lý cho bảng (Code cũ của bạn)
    // ==============================================================
    if (e.target.matches('input[name="product_number[]"]')) {
        const productInput = e.target;
        const productNumber = productInput.value.trim();
        
        const currentRow = productInput.closest('tr');
        const modelInput = currentRow.querySelector('input[name="model[]"]');

        await fetchModelName(productNumber, modelInput);
    }

    // ==============================================================
    // TRƯỜNG HỢP 2: Xử lý cho Form Nhập lại máy (Code mới thêm)
    // ==============================================================
    if (e.target.matches('input[name="re_import_product_number"]')) {
        const productInput = e.target;
        const productNumber = productInput.value.trim();
        
        // Tìm form chứa input này, sau đó tìm ô re_import_model bên trong form
        const form = productInput.closest('form');
        const modelInput = form.querySelector('input[name="re_import_model"]');

        await fetchModelName(productNumber, modelInput);
    }
});

/**
 * Hàm dùng chung để gọi API và điền kết quả vào ô Model
 * Giúp code không bị lặp lại (DRY)
 */
async function fetchModelName(productNumber, modelInput) {
    if (!modelInput) return;

    if (!productNumber) {
        modelInput.value = '';
        modelInput.placeholder = 'Tự động điền...';
        return;
    }

    modelInput.value = '';
    modelInput.placeholder = 'Đang tìm...';

    try {
        const response = await fetch(`/hps-warehouse-menu/get-model-name?product_number=${encodeURIComponent(productNumber)}`);
        const data = await response.json();

        if (response.ok && data.success) {
            modelInput.value = data.model;
        } else {
            modelInput.value = '';
            modelInput.placeholder = 'Không tìm thấy Model';
        }
    } catch (error) {
        console.error('Lỗi khi tra cứu Model:', error);
        modelInput.value = '';
        modelInput.placeholder = 'Lỗi kết nối';
    }
}


document.addEventListener('DOMContentLoaded', function () {

    window.initAjaxTable({
        key: 'all',
        wrapper: 'all-hps-items-container',
        container: '#all-hps-items-table-container',
        url: '/hps-warehouse-menu/filter-all-hps-items'
    });

    window.initAjaxTable({
        key: 'pending',
        wrapper: 'pending-hps-items-container',
        container: '#pending-hps-items-table-container',
        url: '/hps-warehouse-menu/filter-pending-hps-items'
    });

    window.initAjaxTable({
        key: 'overall',
        wrapper: 'overall-all-hps-items-container',
        container: '#overall-all-hps-items-table-container',
        url: '/hps-warehouse-menu/filter-overall-hps-items'
    });

});




document.addEventListener('submit', function (e) {
    // Kiểm tra xem form nào đang được submit dựa vào ID
    
    const formData = new FormData(e.target);
    const url = e.target.getAttribute('action');

    if (e.target && e.target.id === 'import-hps-warehouse-item-form') {
        e.preventDefault();
        const form = e.target;

        Swal.fire({
            title: 'Bạn có chắc muốn nhập kho ?',
            icon: 'warning',
            showCancelButton: true,
            heightAuto: false
        })
        .then((result) => {
            if (!result.isConfirmed) {
                return;
            }

            // Confirm mới loading
            startButtonLoading(form);
            fetch('/import-hps-asset', {
                method: 'POST',
                body: formData,
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('input[name="_token"]').value
                }
            })
            .then(response => response.json())
            .then(new_ticket => {

                if (new_ticket.success === true) {
                    Swal.fire({
                        title: 'Success!',
                        text: new_ticket.message,
                        icon: 'success',
                        confirmButtonText: 'OK',
                        heightAuto: false
                    }).then((result) => {
                        location.reload();
                    });

                } else {
                    Swal.fire({
                        title:'Error',
                        text:new_ticket.message,
                        icon:'error',
                        heightAuto: false
                    });
                    stopButtonLoading(form);
                }
                
            })
            .catch(error => console.error(error));
        });
    }


    if (e.target && e.target.id === 'edit-asset-details') {
        e.preventDefault();
        const form = e.target;

        Swal.fire({
            title: 'Bạn có chắc muốn edit item này ?',
            icon: 'warning',
            showCancelButton: true,
            heightAuto: false
        })
        .then((result) => {
            if (!result.isConfirmed) {
                return;
            }

            // Confirm mới loading
            startButtonLoading(form);
            fetch(url, {
                method: 'POST',
                body: formData,
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('input[name="_token"]').value
                }
            })
            .then(response => response.json())
            .then(new_ticket => {

                if (new_ticket.success === true) {
                    Swal.fire({
                        title: 'Success!',
                        text: new_ticket.message,
                        icon: 'success',
                        confirmButtonText: 'OK',
                        heightAuto: false
                    }).then((result) => {
                        location.reload();
                    });

                } else {
                    Swal.fire({
                        title:'Error',
                        text:new_ticket.message,
                        icon:'error',
                        heightAuto: false
                    });
                    stopButtonLoading(form);
                }
                
            })
            .catch(error => console.error(error));
        });
    }

    if (e.target && e.target.id === 'asset-export') {
        e.preventDefault();
        const form = e.target;

        Swal.fire({
            title: 'Bạn có chắc muốn thực hiện xuất kho ?',
            icon: 'warning',
            showCancelButton: true,
            heightAuto: false
        })
        .then((result) => {
            if (!result.isConfirmed) {
                return;
            }

            // Confirm mới loading
            startButtonLoading(form);
            fetch(url, {
                method: 'POST',
                body: formData,
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('input[name="_token"]').value
                }
            })
            .then(response => response.json())
            .then(new_ticket => {

                if (new_ticket.success === true) {
                    Swal.fire({
                        title: 'Success!',
                        text: new_ticket.message,
                        icon: 'success',
                        confirmButtonText: 'OK',
                        heightAuto: false
                    }).then((result) => {
                        location.reload();
                    });

                } else {
                    Swal.fire({
                        title:'Error',
                        text:new_ticket.message,
                        icon:'error',
                        heightAuto: false
                    });
                    stopButtonLoading(form);
                }
                
            })
            .catch(error => console.error(error));
        });
    }


    if (e.target && e.target.id === 're-import-hps-asset') {
        e.preventDefault();
        const form = e.target;

        Swal.fire({
            title: 'Bạn có chắc muốn thực hiện nhập lại kho ?',
            icon: 'warning',
            showCancelButton: true,
            heightAuto: false
        })
        .then((result) => {
            if (!result.isConfirmed) {
                return;
            }

            // Confirm mới loading
            startButtonLoading(form);
            fetch(url, {
                method: 'POST',
                body: formData,
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('input[name="_token"]').value
                }
            })
            .then(response => response.json())
            .then(new_ticket => {

                if (new_ticket.success === true) {
                    Swal.fire({
                        title: 'Success!',
                        text: new_ticket.message,
                        icon: 'success',
                        confirmButtonText: 'OK',
                        heightAuto: false
                    }).then((result) => {
                        location.reload();
                    });

                } else {
                    Swal.fire({
                        title:'Error',
                        text:new_ticket.message,
                        icon:'error',
                        heightAuto: false
                    });
                    stopButtonLoading(form);
                }
                
            })
            .catch(error => console.error(error));
        });
    }

    if (e.target && e.target.id === 'add-hps-purchase-order') {
        e.preventDefault();
        const form = e.target;

        Swal.fire({
            title: 'Bạn có chắc muốn thêm PO này ?',
            icon: 'warning',
            showCancelButton: true,
            heightAuto: false
        })
        .then((result) => {
            if (!result.isConfirmed) {
                return;
            }

            // Confirm mới loading
            startButtonLoading(form);
            fetch('/add-hps-purchase-order', {
                method: 'POST',
                body: formData,
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('input[name="_token"]').value
                }
            })
            .then(response => response.json())
            .then(new_ticket => {

                if (new_ticket.success === true) {
                    Swal.fire({
                        title: 'Success!',
                        text: new_ticket.message,
                        icon: 'success',
                        confirmButtonText: 'OK',
                        heightAuto: false
                    }).then((result) => {
                        location.reload();
                    });

                } else {
                    Swal.fire({
                        title:'Error',
                        text:new_ticket.message,
                        icon:'error',
                        heightAuto: false
                    });
                    stopButtonLoading(form);
                }
                
            })
            .catch(error => console.error(error));
        });
    }

    if (e.target && e.target.id === 'edit-hps-purchase-order') {
        e.preventDefault();
        const form = e.target;

        Swal.fire({
            title: 'Bạn có chắc muốn edit PO này ?',
            icon: 'warning',
            showCancelButton: true,
            heightAuto: false
        })
        .then((result) => {
            if (!result.isConfirmed) {
                return;
            }

            // Confirm mới loading
            startButtonLoading(form);
            fetch(url, {
                method: 'POST',
                body: formData,
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('input[name="_token"]').value
                }
            })
            .then(response => response.json())
            .then(new_ticket => {

                if (new_ticket.success === true) {
                    Swal.fire({
                        title: 'Success!',
                        text: new_ticket.message,
                        icon: 'success',
                        confirmButtonText: 'OK',
                        heightAuto: false
                    }).then((result) => {
                        location.reload();
                    });

                } else {
                    Swal.fire({
                        title:'Error',
                        text:new_ticket.message,
                        icon:'error',
                        heightAuto: false
                    });
                    stopButtonLoading(form);
                }
                
            })
            .catch(error => console.error(error));
        });
    }

});