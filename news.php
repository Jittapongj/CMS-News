<?php
include 'config.php';
include 'auth.php';

$currentUser = getCurrentUser();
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
    <!-- News Header -->
    <div class="news-header">
        <h1>ข่าวประชาสัมพันธ์</h1>

        <!-- Authentication Section -->
        <div class="auth-section">
            <?php if ($currentUser): ?>
                <!-- Logged in user -->
                <div class="user-info">
                    <div class="user-avatar">
                        <?= strtoupper(substr($currentUser['username'], 0, 2)) ?>
                    </div>
                    <span>สวัสดี, <?= htmlspecialchars($currentUser['username']) ?></span>
                    <span class="badge" style="background: <?= $currentUser['role'] === 'admin' ? '#dc3545' : '#28a745' ?>; color: white; padding: 2px 8px; border-radius: 10px; font-size: 11px;">
                        <?= $currentUser['role'] === 'admin' ? 'ผู้ดูแล' : 'สมาชิก' ?>
                    </span>
                </div>
                <button class="auth-btn logout-btn" onclick="logout()">
                    <i class="fas fa-sign-out-alt"></i> ออกจากระบบ
                </button>
            <?php else: ?>
                <!-- Not logged in -->
                <button class="auth-btn" onclick="window.location.href='login.php'">
                    <i class="fas fa-sign-in-alt"></i> เข้าสู่ระบบ
                </button>
            <?php endif; ?>
        </div>
    </div>

    <!-- Filter Section -->
    <div class="wrapper">
        <div class="filter-section">
            <!-- ซ้ายสุด: ส่วนค้นหา -->
            <div class="filter-group search-group">
                <div class="search-input-group">
                    <input type="text" id="search-input" placeholder="ค้นหาข่าวที่สนใจ..." />
                    <button type="button" id="search-button"><i class="fa-solid fa-magnifying-glass"></i></button>
                </div>
            </div>

            <!-- ขวาสุด: ปุ่ม Filter, Layout Switcher และปุ่มจัดการ -->
            <div class="filter-controls">
                <div class="layout-switcher">
                    <button class="layout-btn" data-layout="featured-layout" title="แบบเด่น">
                        <i class="fas fa-newspaper"></i>
                    </button>
                    <button class="layout-btn active" data-layout="grid-3" title="ตาราง 3 คอลัมน์">
                        <i class="fas fa-th"></i>
                    </button>
                    <button class="layout-btn" data-layout="grid-2" title="ตาราง 2 คอลัมน์">
                        <i class="fas fa-th-large"></i>
                    </button>
                    <button class="layout-btn" data-layout="list" title="รายการ">
                        <i class="fas fa-list"></i>
                    </button>
                </div>

                <div class="filter-dropdown">
                    <button type="button" class="filter-toggle-btn" id="filterToggle">
                        <i class="fa-solid fa-filter"></i>
                        ตัวกรอง
                        <i class="fa-solid fa-chevron-down"></i>
                    </button>

                    <div class="filter-panel" id="filterPanel">
                        <div class="filter-group">
                            <select id="filter-category">
                                <option value="">-- ทุกหมวดหมู่ --</option>
                                <option value="ทั่วไป">ทั่วไป</option>
                                <option value="ประกาศ">ประกาศ</option>
                                <option value="ข่าวกิจกรรม">ข่าวกิจกรรม</option>
                            </select>
                        </div>

                        <div class="filter-group">
                            <select id="filter-views">
                                <option value="">-- เรียงตามวันที่ --</option>
                                <option value="most">ยอดวิวมากที่สุด</option>
                                <option value="least">ยอดวิวน้อยที่สุด</option>
                            </select>
                        </div>

                        <div class="filter-actions">
                            <button type="button" id="apply-filter" class="btn-apply">
                                <i class="fa-solid fa-check"></i> ใช้ฟิลเตอร์
                            </button>
                            <button type="button" id="clear-filter" class="btn-clear">
                                <i class="fa-solid fa-arrows-rotate"></i> ล้างฟิลเตอร์
                            </button>
                        </div>
                    </div>
                </div>

                <div class="add-box">
                    <button type="button" class="btn-add" onclick="window.location.href='index.php'">
                        <i class="fa-solid fa-cog"></i> จัดการ
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- News Container -->
    <div class="newspage">
        <div id="news-container" class="news-container grid-3"></div>
        <div id="pagination" class="pagination"></div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        // ===== News Page Filter JavaScript =====
        // เพิ่มในส่วน <script> ของ news.php

        // ===== Authentication Functions =====
        function logout() {
            if (confirm('คุณต้องการออกจากระบบหรือไม่?')) {
                $.ajax({
                    url: 'api/logout.php',
                    type: 'POST',
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            alert('ออกจากระบบเรียบร้อยแล้ว');
                            location.reload(); // รีโหลดหน้าเพื่อแสดงสถานะใหม่
                        } else {
                            alert('เกิดข้อผิดพลาด: ' + response.message);
                        }
                    },
                    error: function() {
                        alert('เกิดข้อผิดพลาดในการออกจากระบบ');
                    }
                });
            }
        }

        $(document).ready(function() {
            let currentPage = 1;
            let currentLayout = 'featured-layout';

            // ===== Filter Dropdown Functionality =====
            $('#filterToggle').on('click', function(e) {
                e.stopPropagation();
                const panel = $('#filterPanel');
                const btn = $(this);

                if (panel.hasClass('show')) {
                    panel.removeClass('show');
                    btn.removeClass('active');
                    $('.filter-overlay').removeClass('show');
                } else {
                    panel.addClass('show');
                    btn.addClass('active');
                    if ($('.filter-overlay').length === 0) {
                        $('body').append('<div class="filter-overlay"></div>');
                    }
                    $('.filter-overlay').addClass('show');
                }
            });

            // Close filter panel
            $(document).on('click', '.filter-overlay, body', function(e) {
                if (!$(e.target).closest('.filter-dropdown').length) {
                    $('#filterPanel').removeClass('show');
                    $('#filterToggle').removeClass('active');
                    $('.filter-overlay').removeClass('show');
                }
            });

            $('#filterPanel').on('click', function(e) {
                e.stopPropagation();
            });

            // Apply filter
            $('#apply-filter').on('click', function() {
                const category = $('#filter-category').val();
                const keyword = $('#search-input').val().trim();
                const viewsOrder = $('#filter-views').val();

                currentPage = 1;
                $('#filterPanel').removeClass('show');
                $('#filterToggle').removeClass('active');
                $('.filter-overlay').removeClass('show');

                loadNews(category, "", keyword, currentPage, viewsOrder);
            });

            // Clear filter
            $('#clear-filter').on('click', function() {
                $('#filter-category').val('');
                $('#filter-views').val('');
                $('#search-input').val('');
                currentPage = 1;

                $('#filterPanel').removeClass('show');
                $('#filterToggle').removeClass('active');
                $('.filter-overlay').removeClass('show');

                loadNews('', '', '', currentPage, '');
            });

            // Search functionality
            $('#search-input').on('keypress', function(e) {
                if (e.which === 13) {
                    $('#apply-filter').trigger('click');
                }
            });

            $('#search-button').on('click', function() {
                $('#apply-filter').trigger('click');
            });

            // ===== News Loading Function =====
            function getNewsPerPage(layout, page) {
                // สำหรับ featured-layout หน้าแรกแสดง 13 ข่าว (1 ใหญ่ + 12 grid)
                // หน้า 2+ แสดงแบบ grid-4 จำนวน 16 ข่าว
                if (layout === 'featured-layout') {
                    return page === 1 ? 13 : 16;
                }

                switch (layout) {
                    case 'grid-2':
                    case 'list':
                        return 10;
                    case 'grid-3':
                        return 12;
                    case 'grid-4':
                        return 16;
                    default:
                        return 12;
                }
            }

            function loadNews(category = "", status = "", keyword = "", page = 1, viewsOrder = "") {
                const limit = getNewsPerPage(currentLayout, page);

                $("#news-container").html(`
                    <div class="news-loading">
                        <div class="spinner"></div>
                        <p style="margin-top: 20px; color: #666;">กำลังโหลดข่าว...</p>
                    </div>
                `);

                $.ajax({
                    url: "api/fetch.php",
                    method: "GET",
                    data: {
                        category,
                        status,
                        keyword,
                        page,
                        limit,
                        views_order: viewsOrder,
                        source: "news"
                    },
                    dataType: "json",
                    success: function(response) {
                        const container = $("#news-container");
                        container.empty();
                        $("#pagination").empty();

                        const data = response.data || [];
                        const total = response.total || 0;

                        if (data.length === 0) {
                            container.html(`
                                <div class="news-empty">
                                    <div class="empty-icon"><i class="far fa-newspaper"></i></div>
                                    <h3>ไม่พบข่าวที่ค้นหา</h3>
                                    <p>ลองเปลี่ยนคำค้นหาหรือปรับเปลี่ยนตัวกรอง</p>
                                </div>
                            `);
                            return;
                        }

                        // กำหนด layout ที่จะใช้แสดงผล
                        let displayLayout = currentLayout;

                        // ถ้าเป็น featured-layout แต่ไม่ใช่หน้าแรก ให้แสดงแบบ grid-4
                        if (currentLayout === 'featured-layout' && page > 1) {
                            displayLayout = 'grid-4';
                        }

                        // Set container class
                        container.removeClass('grid-2 grid-3 grid-4 list featured-layout').addClass(displayLayout);

                        // Featured Layout - เฉพาะหน้าแรกเท่านั้น
                        if (currentLayout === 'featured-layout' && page === 1) {
                            // ข่าวแรก - ใหญ่
                            if (data.length > 0) {
                                const firstCard = generateFeaturedCard(data[0]);
                                container.append(firstCard);
                            }

                            // ข่าวที่เหลือ - grid
                            if (data.length > 1) {
                                const gridContainer = $('<div class="featured-grid"></div>');
                                data.slice(1).forEach((news) => {
                                    const card = generateRegularCard(news);
                                    gridContainer.append(card);
                                });
                                container.append(gridContainer);
                            }
                        } else {
                            // Layout อื่นๆ หรือ featured-layout หน้า 2+ - ใช้การ์ดปกติ
                            data.forEach((news) => {
                                const card = generateRegularCard(news);
                                container.append(card);
                            });
                        }

                        // Pagination
                        if (total > limit) {
                            generatePagination(total, limit, page);
                        }
                    },
                    error: function() {
                        $("#news-container").html(`
                            <div class="news-empty">
                                <div class="empty-icon"><i class="fas fa-exclamation-triangle"></i></div>
                                <h3>เกิดข้อผิดพลาด</h3>
                                <p>ไม่สามารถโหลดข่าวได้ในขณะนี้</p>
                            </div>
                        `);
                    }
                });
            }

            // ฟังก์ชันสร้างการ์ดข่าวใหญ่ (Featured)
            function generateFeaturedCard(news) {
                const viewsCount = parseInt(news.views) || 0;
                const categoryColor = getCategoryColor(news.category);
                const imageUrl = news.image || 'assets/images/placeholder.png';
                const description = news.content_preview || (news.content_plain ? news.content_plain.substring(0, 500) : '');

                return `
                    <article class="news-card featured-main" onclick="viewNews(${news.id})">
                        <div class="news-image-con">
                            <img src="${imageUrl}" class="news-image" alt="${news.title}" onerror="this.src='assets/images/placeholder.png'">
                            ${news.pin == 1 ? '<div class="pin-indicator"><i class="fas fa-thumbtack"></i></div>' : ''}
                        </div>
                        <div class="news-info">
                            <h2>${news.title}</h2>
                            
                            <div class="meta">
                                <div class="date">
                                    <i class="far fa-calendar-alt"></i> 
                                    ${news.created_at_th}
                                    <span class="category-badge" style="background: ${categoryColor}">${news.category}</span>
                                </div>
                                <div class="views-info"><i class="far fa-eye"></i> ${viewsCount.toLocaleString()}</div>
                            </div>
                        </div>
                    </article>
                `;
            }

            // ฟังก์ชันสร้างการ์ดข่าวปกติ
            function generateRegularCard(news) {
                const pinnedClass = news.pin === 1 ? 'pinned' : '';
                const viewsCount = parseInt(news.views) || 0;
                const highViewsClass = viewsCount > 1000 ? 'high-views' : '';
                const categoryColor = getCategoryColor(news.category);
                const imageUrl = news.image || 'assets/images/placeholder.png';

                // แสดง description สำหรับ list layout เท่านั้น
                let description = '';
                if (currentLayout === 'list' && news.content_preview) {
                    description = `<div class="description">${news.content_preview}</div>`;
                }

                return `
            <article class="news-card ${pinnedClass}" onclick="viewNews(${news.id})">
                <div class="news-image-container">
                    <img src="${imageUrl}" class="news-image" alt="${news.title}" onerror="this.src='assets/images/placeholder.png'">
                    ${news.pin == 1 ? '<div class="pin-indicator"><i class="fas fa-thumbtack"></i></div>' : ''}
                </div>
                <div class="news-info">
                    <h2>${news.title}</h2>
                    
                    <div class="meta">
                        <div class="date"><i class="far fa-calendar-alt"></i> ${news.created_at_th}
                        <span class="category-badge" style="background: ${categoryColor}">${news.category}</span>
                        </div>
                        <div class="views-info ${highViewsClass}"><i class="far fa-eye"></i> ${viewsCount.toLocaleString()}</div>
                    </div>
                </div>
            </article>
        `;
            }

            // ฟังก์ชันกำหนดสีหมวดหมู่
            function getCategoryColor(category) {
                switch (category) {
                    case 'ประกาศ':
                        return '#dc3545';
                    case 'ข่าวกิจกรรม':
                        return '#28a745';
                    default:
                        return '#007bff';
                }
            }

            // ฟังก์ชันสร้าง Pagination
            function generatePagination(total, limit, currentPageNum) {
                const totalPages = Math.ceil(total / limit);
                let paginationHTML = '';

                if (currentPageNum > 1) {
                    paginationHTML += `<button class="page-btn" data-page="${currentPageNum - 1}">‹</button>`;
                }

                for (let i = 1; i <= totalPages; i++) {
                    if (i === 1 || i === totalPages || (i >= currentPageNum - 2 && i <= currentPageNum + 2)) {
                        paginationHTML += `<button class="page-btn ${i === currentPageNum ? 'active' : ''}" data-page="${i}">${i}</button>`;
                    } else if (i === currentPageNum - 3 || i === currentPageNum + 3) {
                        paginationHTML += `<span class="page-dots">...</span>`;
                    }
                }

                if (currentPageNum < totalPages) {
                    paginationHTML += `<button class="page-btn" data-page="${currentPageNum + 1}">›</button>`;
                }

                $("#pagination").html(paginationHTML);
            }

            // ===== Event Handlers =====

            // Pagination
            $(document).on("click", ".page-btn", function() {
                const selectedPage = parseInt($(this).data('page'));
                if (selectedPage && selectedPage !== currentPage) {
                    currentPage = selectedPage;
                    const category = $("#filter-category").val();
                    const keyword = $("#search-input").val().trim();
                    const viewsOrder = $("#filter-views").val();
                    loadNews(category, "", keyword, currentPage, viewsOrder);
                }
            });

            // Layout Switcher
            $('.layout-btn').on('click', function() {
                const selectedLayout = $(this).data('layout');
                if (selectedLayout === currentLayout) return;

                $('.layout-btn').removeClass('active');
                $(this).addClass('active');
                currentLayout = selectedLayout;
                currentPage = 1;

                const category = $("#filter-category").val();
                const keyword = $("#search-input").val().trim();
                const viewsOrder = $("#filter-views").val();
                loadNews(category, "", keyword, currentPage, viewsOrder);
            });

            // ===== Utility Functions =====
            window.viewNews = function(id) {
                window.location.href = `view.php?id=${id}`;
            };
            $('.layout-btn').removeClass('active');
            $('.layout-btn[data-layout="featured-layout"]').addClass('active');

            // ===== Initialize =====
            loadNews();
        });
    </script>

</body>

</html>