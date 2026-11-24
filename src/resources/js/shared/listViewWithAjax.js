;(function ($) {
    var onready = function () {
        /* Setup for ajax*/
        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('conFtent')
            }
        });

        //ToDo only for ListView?
        /*function clear_icon()
        {
            $('#id_icon').html('');
            $('#author_icon').html('');
        }*/

        var currentFilterKeyWord = '';
        var fetchDataBusy = false;

        function fetch_data(page, type, view, sort_type, sort_by, query, action) {

            if (fetchDataBusy)
                return;

            if (view == 'citationView') {
                var url = 'citationFetch_data';
            } else if (view == 'search') {
                var url = 'citationFetchSearch_data';
            } else if (view == 'showSelected') {
                var url = '../citationFetchSelected_data/' + type;
            } else if (view == 'visualisations') {
                if (action == 'api')
                    var url = '../api/citationFetch_data';
                else
                    var url = '../citationFetch_data';
            } else if (view == 'admin' || view == 'checkDupsNames' || view == 'filesNotFound' || view == 'allRefNames' ||
                view == 'allUncheckedRefNames' || view == 'commentsOnIllustrations' || view == 'commentsOnTranslation' || view == 'commentsOnPrefacePostface' ||
                view == 'originalTitles' || view == 'commentsOnPublication' || view == 'publishers') {
                var url = 'adminFetch_data';
            } else if (view == 'keywords') {
                var url = 'keywordFetch_Data';
            }else if (view == 'listView') {
                var url = 'listFetch_data';
            } else if (view == 'bookshelf') {
                var url = 'bookshelfFetch';
            } else {
                var url = 'citationFetch_data';
            }
            fetchDataBusy = true;
            $.ajax({
                url: url,
                data: {page: page, type: type, view: view, sortby: sort_by, sorttype: sort_type, query: query},
                success: function (data) {

                    if (view == "citationView"
                        || view == "search"
                        || view == "visualisations"
                        || view == "showSelected") {
                        $('.page-content-citation').html('');
                        $('.page-content-citation').html(data);
                    } else if (view == "admin" || view == "checkDupsNames" || view == 'filesNotFound' ||
                        view == 'allRefNames' || view == 'allUncheckedRefNames' || view == 'commentsOnIllustrations' ||
                        view == 'commentsOnTranslation' || view == 'commentsOnPrefacePostface' || view == 'originalTitles' ||
                        view ==  'commentsOnPublication' || view == 'publishers') {
                        $('.adminContent').html('');
                        $('.adminContent').html(data);
                    } else if (view == "keywords") {
                        $('.adminKeywordContent').html('');
                        $('.adminKeywordContent').html(data);
                    } else if (view == "bookshelf") {
                        $('.bookshelfContent').html('');
                        $('.bookshelfContent').html(data);
                    } else {
                        $('tbody').html('');
                        $('tbody').html(data);
                    }
                    fetchDataBusy = false;
                    if (query !== currentFilterKeyWord) {

                        fetch_data(page, type, view, sort_type, sort_by, currentFilterKeyWord);
                    }
                    $('.keyword-search-loader').empty();
                },
                error: function () {
                    fetchDataBusy = false;
                }
            })
        }

        $(document).on('keyup', '#search', function () {
            var query = $('#search').val();
            $('.keyword-search-loader').html(loader2);
            var column_name = $('#hidden_column_name').val();
            var sort_type = $('#hidden_sort_type').val();
            var page = $('#hidden_page').val();
            var type = $('#type').val();
            var view = $('#view').val();

            //always go back to first page! Therefore page = 1
            //fetch_data(page, sort_type, column_name, query);
            currentFilterKeyWord = query;
            return  fetch_data(1, type, view, sort_type, column_name, query);
        });

        $(document).on('click', '.sorting', function () {
            var column_name = $(this).data('column_name');
            var order_type = $(this).data('sorting_type');
            var reverse_order = '';
            if (order_type == 'asc') {
                $(this).data('sorting_type', 'desc');
                reverse_order = 'desc';
                clear_icon();
                $('#' + column_name + '_icon').html('<spann class="fa fa-caret-down"></span>');

            }
            if (order_type == 'desc') {
                $(this).data('sorting_type', 'asc');
                reverse_order = 'asc';
                clear_icon
                $('#' + column_name + '_icon').html('<spann class="fa fa-caret-up"></span>');
            }
            $('#hidden_column_name').val(column_name);
            $('#hidden_sort_type').val(reverse_order);
            var page = $('#hidden_page').val();
            var query = $('#search').val();

            fetch_data(page, reverse_order, column_name, query);

        });

        $(document).on('click', '.pagination a', function (event) {
            // Other screens (including LOD reviews) use ordinary page navigation.
            if (!$('#view').length) return;
            const isNameReview = ['allRefNames', 'allUncheckedRefNames'].includes($('#view').val());
            if (!$('#hidden_page').length && !isNameReview) return;
            if ($('#view').val() === 'review') return;
            //not for admin-scripts!
            $('.pagination').html(loader)
            // if (window.location.href.indexOf('admin') == -1) {
            event.preventDefault();
            var page = new URL($(this).attr('href'), window.location.href).searchParams.get('page') || '1';
            $('#hidden_page').val(page);
            var column_name = $('#hidden_column_name').val();
            var sort_type = $('#hidden_sort_type').val();
            var type = $('#type').val();
            var view = $('#view').val();
            var action = $('#action').val();
            var query = $('#search').val();
            $('li').removeClass('active');
            $(this).parent().addClass('active');
            fetch_data(page, type, view, sort_type, column_name, query,action);
            // }
        });
        var loader = '<div class="spinner-border text-primary  mr-auto ml-auto mt-2 mb-2" role="status">\n' +
            '                <span class="sr-only">Loading...</span>\n' +
            '                </div>';
        var loader2= '<div class="spinner-grow spinner-grow-sm text-primary" role="status">\n' +
            '                <span class="sr-only">Loading...</span>\n' +
            '                </div>';
    };
    $(document).ready(onready);
}(jQuery));
