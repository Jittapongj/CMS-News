<?php
include 'config.php';
?>

<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <title>ข่าวทั้งหมด</title>
    <link rel="stylesheet" href="assets/scss/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>

<body>
    <h2>ข่าวประชาสัมพันธ์</h2>

    <div class="wrapper">
        <div class="filter-bar">
            <label>กรองหมวดหมู่:
                <select id="filter-category">
                    <option value="">-- ทุกหมวดหมู่ --</option>
                    <option value="ทั่วไป">ทั่วไป</option>
                    <option value="ประกาศ">ประกาศ</option>
                    <option value="ข่าวกิจกรรม">ข่าวกิจกรรม</option>
                </select>
            </label>

            <!-- สถานะถูก comment ไว้ ไม่แสดง -->
            <!--
            <label>กรองสถานะ:
                <select id="filter-status">
                    <option value="">-- ทุกสถานะ --</option>
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                </select>
            </label>
            -->

            <label>ค้นหาข่าว:
                <input type="text" id="search-input" placeholder="ค้นหาหัวข้อข่าว..." />
                <button type="button" id="search-button"><i class="fa-solid fa-magnifying-glass"></i></button>
                <button type="button" id="clear-button"><i class="fa-solid fa-arrows-rotate"></i></button>
            </label>

            <div class="layout-switcher">
                <button class="layout-btn" data-layout="grid-3"><i class="fas fa-th"></i></button>
                <button class="layout-btn" data-layout="grid-2"><i class="fas fa-th-large"></i></button>
                <button class="layout-btn" data-layout="list"><i class="fas fa-list"></i></button>
            </div>
        </div>

        <div class="add-box">
            <button type="button" onclick="window.location.href='index.php'">จัดการแดชบอร์ด</button>
        </div>
    </div>

    <div class="newspage">
        <div id="news-container" class="news-container grid-4"></div>
        <div id="pagination" class="pagination"></div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        let currentPage = 1;
        let currentLayout = 'grid-4';

        function getNewsPerPage(layout) {
            switch (layout) {
                case 'grid-2':
                case 'list':
                    return 10;
                default:
                    return 12;
            }
        }

        function loadNews(category = "", status = "", keyword = "", page = 1) {
            const layout = currentLayout;
            const limit = getNewsPerPage(layout);

            $.ajax({
                url: "api/fetch.php",
                method: "GET",
                data: {
                    category,
                    status,
                    keyword,
                    page,
                    limit,
                    source: "news" // กรองเฉพาะ status='active'
                },
                dataType: "json",
                success: function(response) {
                    const container = $("#news-container");
                    container.empty();
                    $("#pagination").empty();

                    const data = response.data || [];
                    const total = response.total || 0;

                    if (data.length === 0) {
                        container.html('<p style="text-align:center;">ไม่พบข่าวที่ค้นหา</p>');
                        return;
                    }

                    data.forEach(news => {
                        const pinnedClass = news.pin === 1 ? 'pinned' : '';
                        const card = `
                            <div class="news-card ${pinnedClass}" onclick="location.href='view.php?id=${news.id}'">
                                <img src="${news.image}" class="news-image">
                                <div class="news-info">
                                    <h2>${news.title}</h2>
                                    <div class="meta">ลงวันที่: ${news.created_at_th}</div>
                                </div>
                            </div>
                        `;
                        container.append(card);
                    });

                    // สร้างปุ่ม pagination
                    if (total > limit) {
                        const totalPages = Math.ceil(total / limit);
                        let paginationHTML = '';

                        for (let i = 1; i <= totalPages; i++) {
                            paginationHTML += `<button class="page-btn ${i === page ? 'active' : ''}" data-page="${i}">${i}</button>`;
                        }

                        $("#pagination").html(paginationHTML);
                    }
                },
                error: function(xhr, status, err) {
                    console.error("โหลดข่าวล้มเหลว:", err);
                }
            });
        }

        $(document).ready(function() {
            // โหลดข่าวครั้งแรก
            loadNews();

            // ฟิลเตอร์หมวดหมู่ และสถานะ (status ยัง comment ไว้)
            $("#filter-category, #filter-status").on("change", function() {
                const category = $("#filter-category").val();
                const status = $("#filter-status").val();
                const keyword = $("#search-input").val();
                currentPage = 1;
                loadNews(category, status, keyword, currentPage);
            });

            // ปุ่มค้นหา
            $("#search-button").on("click", function() {
                const keyword = $("#search-input").val();
                const category = $("#filter-category").val();
                const status = $("#filter-status").val();
                currentPage = 1;
                loadNews(category, status, keyword, currentPage);
            });

            // ปุ่มล้างค่า
            $("#clear-button").on("click", function() {
                $("#search-input").val('');
                $("#filter-category").val('');
                $("#filter-status").val('');
                currentPage = 1;
                loadNews();
            });

            // คลิกปุ่มเลขหน้า
            $(document).on("click", ".page-btn", function() {
                currentPage = parseInt($(this).data("page"));
                const category = $("#filter-category").val();
                const status = $("#filter-status").val();
                const keyword = $("#search-input").val();
                loadNews(category, status, keyword, currentPage);
            });

            // สลับ layout
            $('.layout-btn').on('click', function() {
                const selectedLayout = $(this).data('layout');
                const container = $('.news-container');

                if (container.hasClass(selectedLayout)) {
                    container.removeClass('grid-2 grid-3 list').addClass('grid-4');
                    currentLayout = 'grid-4';
                    $('.layout-btn').removeClass('active');
                } else {
                    container.removeClass('grid-2 grid-3 list grid-4').addClass(selectedLayout);
                    currentLayout = selectedLayout;
                    $('.layout-btn').removeClass('active');
                    $(this).addClass('active');
                }

                // โหลดข่าวใหม่ตาม layout
                const category = $("#filter-category").val();
                const status = $("#filter-status").val();
                const keyword = $("#search-input").val();
                currentPage = 1;
                loadNews(category, status, keyword, currentPage);
            });
        });
    </script>

</body>

</html>