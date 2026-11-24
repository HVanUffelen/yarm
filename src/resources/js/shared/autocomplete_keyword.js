;(function($) {
    var onready = function() {
        $('.keyword-input').bind('input', function() {
            if ($(this).val().length>1) $('.keyword-search-loader').html(loader2);
        });


        /*var activateAutocompleteKeyword = function (input) {
            if (typeof input.data('autocomplete-url') === "undefined")
                return;
            // documentation
            // https://www.npmjs.com/package/bootstrap-3-typeahead
            input.typeahead({
                changeInputOnSelect: false,
                minLenght: 2,
                items: 'all',
                delay: 500,
                autoSelect: false,
                matcher: function (item) {
                    $('.keyword-search-loader').empty();

                    return true;
                },
                displayText: function (item) {
                    $('.keyword-search-loader').empty();
                    return item.name + (item.name_id!=null?' (Ps.)':'');
                },
                sorter: function (items) {
                    return items;
                },
                afterSelect: function (item) {
                    $('.keyword-search-loader').empty();
                    input.val(item.name);
                },
                source: function (query, process) {
                    return $.get(input.data('autocomplete-url'), {query: query}, function (data) {
                        return process(data);
                    });
                }
            });
        };*/

        var activateAutocompleteAuthor = function (input) {
            if (typeof input.data('autocomplete-url') === "undefined")
                return;
            // documentation
            // https://www.npmjs.com/package/bootstrap-3-typeahead
            input.typeahead({
                changeInputOnSelect: false,
                minLenght: 2,
                items: 'all',
                delay: 500,
                autoSelect: false,
                matcher: function (item) {
                    $('.keyword-search-loader').empty();
                    return true;
                },
                displayText: function (item) {
                    $('.keyword-search-loader').empty();
                    return item.name+', '+ item.first_name;
                },
                afterSelect: function (item) {
                    $('.keyword-search-loader').empty();
                    if (item.first_name !== "found :|") input.val(item.name+', '+ item.first_name);
                },
                sorter: function (items) {
                    return items;
                },
                source: function (query, process) {
                    return $.get(input.data('autocomplete-url'), {query: query}, function (data) {
                        return process(data);
                    });
                }
            });
        };

        $('input.typeahead.auto-keyword-launch').makeTypeahead(
            function (item) {
                $('.keyword-search-loader').empty();
                return item.name + (item.name_id!=null?' (Ps.)':'');
            },
            function (item) {
                $('.keyword-search-loader').empty();
                $('input.typeahead.auto-keyword-launch').val(item.name)
            }
        );

        //$('.keyword-search-loader').empty();

        /*
                $('input.typeahead.auto-keyword-launch').each(function () {
                    activateAutocompleteKeyword($(this))
                });
        */

        $('input.typeahead.auto-keyword-name').each(function () {
            activateAutocompleteAuthor($(this))
            $('.keyword-search-loader').empty();
        });

        var loader2= '<div class="spinner-grow text-primary" role="status">\n' +
            '                <span class="sr-only">Loading...</span>\n' +
            '                </div>';
    }
    $(document).ready(onready);
}(jQuery));
