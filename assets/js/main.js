$(document).ready(function () {

    let currentPage = 1;
    const perPage = 10;

    // โหลดข่าวจาก API
    function loadNews(category = "", status = "", keyword = "", page = 1, viewsOrder = "") {
        $.ajax({
            url: "api/fetch.php",
            method: "GET",
            data: {
                category: category,
                status: status,
                keyword: keyword,
                page,
                limit: perPage,
                views_order: viewsOrder
            },
            dataType: "json",
            success: function (response) {

                const tbody = $("#news-table tbody");
                tbody.empty();
                const data = response.data || [];
                const total = response.total || 0;

                if (data.length === 0) {
                    tbody.append(`<tr><td colspan="8" style="text-align:center;">ไม่พบข่าวที่ค้นหา</td></tr>`);
                    return;
                }

                data.forEach(function (news) {
                    const viewsCount = parseInt(news.views) || 0;
                    tbody.append(`
                    <tr>
                        <td>${news.image ? `<img src="${news.image}" width="120">` : 'ไม่มีภาพ'}</td>
                        <td class="content">
                            <div class="title">${news.title}</div>
                            <div class="des">${news.content}</div>
                        </td>
                        <td>${news.category}</td>
                        <td>
                            <label class="switch">
                                <input type="checkbox" class="toggle-status" data-id="${news.id}" ${news.status === 'active' ? 'checked' : ''}>
                                <span class="slider"></span>
                            </label>
                        </td>
                        <td>${news.created_at_th}</td>
                        <td class="views-column">
                            <i class="fa-solid fa-eye"></i> ${viewsCount.toLocaleString()}
                        </td>
                        <td>
                            <label class="switch">
                            <input type="checkbox" class="toggle-pin" data-id="${news.id}" ${news.pin == 1 ? 'checked' : ''}>
                            <span class="slider"></span>
                        </label>
                        </td>
                        <td>
                            <div class="action-icons">
                                <a href="edit.php?id=${news.id}" class="btn-edit" title="แก้ไข">
                                    <i class="fa-solid fa-pen"></i>
                                </a>
                                <a href="#" class="btn-delete" data-id="${news.id}" title="ลบข่าว">
                                    <i class="fa-solid fa-trash-can"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                `);
                });

                // pagination
                const totalPages = Math.ceil(total / perPage);
                let paginationHTML = '';

                for (let i = 1; i <= totalPages; i++) {
                    paginationHTML += `<button class="page-btn ${i === page ? 'active' : ''}" data-page="${i}">${i}</button>`;
                }

                $("#pagination").html(paginationHTML);
            },
            error: function (xhr, status, error) {
                console.error('โหลดข่าวล้มเหลว:', error);
            }
        });
    }

    $(document).on('click', '.page-btn', function () {
        const selectedPage = parseInt($(this).data('page'));
        const category = $("#filter-category").val();
        const status = $("#filter-status").val();
        const keyword = $("#search-input").val();
        const viewsOrder = $("#filter-views").val();

        currentPage = selectedPage;
        loadNews(category, status, keyword, currentPage, viewsOrder);
    });

    $(document).ready(function () {
        loadNews(); // โหลดทั้งหมด

        // กรองหมวดหมู่, สถานะ, และยอดวิว
        $("#filter-category, #filter-status, #filter-views").on("change", function () {
            const category = $("#filter-category").val();
            const status = $("#filter-status").val();
            const keyword = $("#search-input").val();
            const viewsOrder = $("#filter-views").val();
            currentPage = 1;
            loadNews(category, status, keyword, currentPage, viewsOrder);
        });

        // ค้นหาแบบ on click
        $('#search-button').on('click', function () {
            const keyword = $('#search-input').val();
            const category = $('#filter-category').val();
            const status = $('#filter-status').val();
            const viewsOrder = $("#filter-views").val();
            currentPage = 1;
            loadNews(category, status, keyword, currentPage, viewsOrder);
        });

        // ล้างการค้นหา
        $('#clear-button').on('click', function () {
            $('#search-input').val('');
            $('#filter-category').val('');
            $('#filter-status').val('');
            $('#filter-views').val('');
            currentPage = 1;
            loadNews(); // โหลดข่าวใหม่ทั้งหมด
        });
    });

    // อัปเดตปักหมุด
    $("#news-table tbody").off("change", ".toggle-pin").on("change", ".toggle-pin", function () {
        const id = $(this).data("id");
        const pin = $(this).is(":checked") ? 1 : 0;
        const category = $("#filter-category").val();
        const status = $("#filter-status").val();
        const keyword = $("#search-input").val();
        const viewsOrder = $("#filter-views").val();

        $.post("api/update.php", { id, pin }, function (res) {
            if (res.success) {
                loadNews(category, status, keyword, currentPage, viewsOrder); // โหลดใหม่เรียงตาม pin ถูกต้อง
            } else {
                alert("อัปเดตปักหมุดล้มเหลว");
            }
        }, "json");
    });

    // ลบข่าว
    function deleteNews(id) {
        if (confirm("ยืนยันการลบข่าวนี้หรือไม่?")) {
            $.ajax({
                url: "api/delete.php",
                method: "POST",
                data: { id: id },
                dataType: "json",
                success: function (response) {
                    if (response.success) {
                        alert("ลบข่าวสำเร็จ");
                        const category = $("#filter-category").val();
                        const status = $("#filter-status").val();
                        const keyword = $("#search-input").val();
                        const viewsOrder = $("#filter-views").val();
                        loadNews(category, status, keyword, currentPage, viewsOrder); // โหลดข่าวใหม่หลังลบ
                    } else {
                        alert("ลบข่าวล้มเหลว: " + (response.message || ''));
                    }
                },
                error: function (xhr, status, error) {
                    console.error('ลบข่าวล้มเหลว:', error);
                }
            });
        }
    }

    // เปลี่ยนสถานะ
    $(document).on('change', '#statusToggle', function () {
        const isChecked = $(this).is(':checked');
        $('#statusText').text(isChecked ? 'Active' : 'Inactive');
    });

    $(document).on('change', '.toggle-status', function () {
        const id = $(this).data('id');
        const newStatus = $(this).is(':checked') ? 'active' : 'inactive';
        const $label = $(this).closest('td').find('.status-label');

        $.ajax({
            url: 'api/toggle_status.php',
            method: 'POST',
            data: { id: id, status: newStatus },
            dataType: 'json',
            success: function (data) {
                if (data.success) {
                    $label.text(newStatus);
                } else {
                    alert('อัปเดตสถานะไม่สำเร็จ');
                }
            },
            error: function () {
                alert('เกิดข้อผิดพลาดขณะอัปเดตสถานะ');
            }
        });
    });

    // Event delegated สำหรับปุ่มลบ
    $("#news-table").on("click", ".btn-delete", function () {
        const id = $(this).data("id");
        deleteNews(id);
    });

    // Event delegated สำหรับปุ่มดูรายละเอียด (modal popup)
    $("#news-table").on("click", ".btn-view", function (e) {
        e.preventDefault();
        const id = $(this).data("id");
        $('#modal-body').html('กำลังโหลด...');
        $('#news-modal').fadeIn();
        $('#modal-body').load(`view.php?id=${id}`);
    });

    // เปิดแก้ไข popup
    $('#editForm').on('submit', function (e) {
        e.preventDefault();
        const form = new FormData(this);

        // ตรวจสอบขนาดไฟล์ (ถ้ามี)
        const file = this.image.files[0];
        if (file && file.size > 2 * 1024 * 1024) {
            alert("ไฟล์ภาพต้องไม่เกิน 2MB");
            return;
        }

        form.set('status', $('#statusToggle').is(':checked') ? 'active' : 'inactive');
        form.set('pin', $('#pinToggle').is(':checked') ? '1' : '0');

        $.ajax({
            url: 'api/update.php',
            type: 'POST',
            data: form,
            processData: false,
            contentType: false,
            dataType: 'json',
            success: function (data) {
                if (data.success) {
                    alert('อัปเดตข่าวสำเร็จ');
                    window.location.href = 'index.php';
                } else {
                    alert('เกิดข้อผิดพลาด: ' + data.message);
                }
            },
            error: function () {
                alert('เกิดข้อผิดพลาดในการเชื่อมต่อ');
            }
        });
    });

    $(document).ready(function () {
        $('#image').on('change', function () {
            const file = this.files[0];
            if (file) {
                const allowedTypes = ['image/jpeg', 'image/png'];
                if (!allowedTypes.includes(file.type)) {
                    alert('อนุญาตเฉพาะไฟล์ JPG หรือ PNG เท่านั้น');
                    this.value = '';
                    return;
                }
                if (file.size > 2 * 1024 * 1024) {
                    alert('ขนาดไฟล์ต้องไม่เกิน 2MB');
                    this.value = '';
                    return;
                }

                const reader = new FileReader();
                reader.onload = function (e) {
                    $('#preview').attr('src', e.target.result).show();
                };
                reader.readAsDataURL(file);
            }
        });
    });

    // ปิด modal เมื่อคลิกปุ่ม .close
    $(".close").on("click", function () {
        $('#news-modal').fadeOut();
    });

    // ===== Filter Dropdown Functionality =====
    // Filter dropdown toggle
    $('#filterToggle').on('click', function (e) {
        e.stopPropagation();
        const panel = $('#filterPanel');
        const btn = $(this);
        const overlay = $('.filter-overlay');

        if (panel.hasClass('show')) {
            panel.removeClass('show');
            btn.removeClass('active');
            overlay.removeClass('show');
        } else {
            panel.addClass('show');
            btn.addClass('active');

            // Create overlay if doesn't exist
            if (overlay.length === 0) {
                $('body').append('<div class="filter-overlay"></div>');
            }
            $('.filter-overlay').addClass('show');
        }
    });

    // Close filter panel when clicking outside
    $(document).on('click', '.filter-overlay, body', function (e) {
        if (!$(e.target).closest('.filter-dropdown').length) {
            $('#filterPanel').removeClass('show');
            $('#filterToggle').removeClass('active');
            $('.filter-overlay').removeClass('show');
        }
    });

    // Prevent panel from closing when clicking inside
    $('#filterPanel').on('click', function (e) {
        e.stopPropagation();
    });

    // Apply filter button
    $('#apply-filter').on('click', function () {
        const category = $('#filter-category').val();
        const status = $('#filter-status').val() || '';
        const keyword = $('#search-input').val();
        const viewsOrder = $('#filter-views').val();

        currentPage = 1;

        // ปิด filter panel
        $('#filterPanel').removeClass('show');
        $('#filterToggle').removeClass('active');
        $('.filter-overlay').removeClass('show');

        // โหลดข่าวใหม่
        loadNews(category, status, keyword, currentPage, viewsOrder);
    });

    // Clear filter button
    $('#clear-filter').on('click', function () {
        // ล้างค่าทุก field
        $('#filter-category').val('');
        $('#filter-status').val('');
        $('#filter-views').val('');
        $('#search-input').val('');

        currentPage = 1;

        // ปิด filter panel
        $('#filterPanel').removeClass('show');
        $('#filterToggle').removeClass('active');
        $('.filter-overlay').removeClass('show');

        // โหลดข่าวใหม่
        loadNews('', '', '', currentPage, '');
    });

    // Enter key support for search
    $('#search-input').on('keypress', function (e) {
        if (e.which === 13) { // Enter key
            $('#apply-filter').trigger('click');
        }
    });

    // Event listener สำหรับปุ่ม search ใน dropdown
    $('#search-button').on('click', function () {
        $('#apply-filter').trigger('click');
    });

    // Smooth Scroll for Internal Links
    $('a[href^="#"]').on('click', function (e) {
        e.preventDefault();
        const target = $(this.getAttribute('href'));
        if (target.length) {
            $('html, body').animate({
                scrollTop: target.offset().top - 100
            }, 500);
        }
    });

    // ฟังก์ชัน logout
    function logout() {
        if (confirm('คุณต้องการออกจากระบบหรือไม่?')) {
            $.ajax({
                url: 'api/logout.php',
                type: 'POST',
                dataType: 'json',
                success: function (response) {
                    if (response.success) {
                        window.location.href = response.redirect;
                    } else {
                        alert('เกิดข้อผิดพลาด: ' + response.message);
                    }
                },
                error: function () {
                    alert('เกิดข้อผิดพลาดในการออกจากระบบ');
                }
            });
        }
    }

    // โหลดข่าวครั้งแรก
    loadNews();

});