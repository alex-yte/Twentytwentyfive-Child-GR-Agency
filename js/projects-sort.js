/**
 * Projects AJAX Sorting & Pagination
 */

(function($) {
    'use strict';

    $(document).ready(function() {
        const sortSelect = $('#project-sort');
        let currentSort = 'default';
        let currentPage = 1;

        // Handle sort select change
        sortSelect.on('change', function() {
            currentSort = $(this).val();
            currentPage = 1; // Reset to page 1 on sort change
            loadProjectsBySort(currentSort, currentPage);
        });

        // Handle pagination links
        $(document).on('click', '.projects-pagination a', function(e) {
            e.preventDefault();
            const href = $(this).attr('href');
            const page = new URL(href, window.location.origin).searchParams.get('paged') || 1;
            currentPage = page;
            loadProjectsBySort(currentSort, currentPage);
            $('html, body').animate({ scrollTop: $('.projects-container').offset().top - 100 }, 'smooth');
        });

        /**
         * Load projects via AJAX based on sort value and page
         */
        function loadProjectsBySort(sortValue, page) {
            $.ajax({
                url: projectsAjax.ajaxurl,
                type: 'POST',
                dataType: 'json',
                data: {
                    action: 'filter_projects',
                    sort: sortValue,
                    paged: page,
                    nonce: projectsAjax.nonce
                },
                beforeSend: function() {
                    $('#projects-grid').css('opacity', '0.5');
                },
                success: function(response) {
                    if (response.success) {
                        $('#projects-grid').html(response.data.html);
                        $('.projects-pagination').html(response.data.pagination);
                    } else {
                        $('#projects-grid').html('<div class="projects-empty">Ошибка при загрузке проектов</div>');
                        $('.projects-pagination').html('');
                    }
                },
                error: function() {
                    $('#projects-grid').html('<div class="projects-empty">Ошибка при загрузке проектов</div>');
                    $('.projects-pagination').html('');
                },
                complete: function() {
                    $('#projects-grid').css('opacity', '1');
                }
            });
        }
    });

})(jQuery);

