$.fn.makeSelect2 = function () {
    return this.each(function () {
        var select = $(this);
        if (select.is(":hidden")) return;
        if (select.hasClass('select2-hidden-accessible')) return;
        if (select.hasClass('ajax-place-select') || select.hasClass('ajax-keyword-select')) {
            select.select2({
                placeholder: YARM.select2_placeholder_choose,
                allowClear: select.hasClass('allow-clear'),
                theme: 'bootstrap',
                width: '100%',
                closeOnSelect: (select.prop('multiple') != true),
                minimumInputLength: 2,
                ajax: {
                    url: select.data('autocomplete-url'),
                    dataType: 'json',
                    delay: 250,
                    data: function (params) {
                        return {q: params.term};
                    },
                    processResults: function (data) {
                        return data.results ? data : {results: data};
                    },
                    cache: true
                }
            });
            return;
        }
        select.select2({
            placeholder: YARM.select2_placeholder_choose,
            allowClear: select.hasClass('allow-clear'),
            theme: 'bootstrap',
            width: '100%',
            closeOnSelect: (select.prop('multiple') != true)
        });
    });
}

$.fn.destroySelect2 = function () {
    return this.each(function () {
        var select = $(this);
        if (!select.hasClass('select2-hidden-accessible'))
            return;
        select.select2('destroy');
    });
}

$.fn.makeTypeahead = function (displayText, afterSelect) {
    return this.each(function () {
        var input = $(this);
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
            displayText,
            afterSelect,
            sorter: function (items) {
                return items;
            },
            source: function (query, process) {
                return $.get(input.data('autocomplete-url'), {query: query}, function (data) {
                    return process(data);
                });
            }
        })
    });
}

$.fn.destroyTypeahead = function () {
    return this.each(function () {
        var input = $(this);
        //if (!input.hasClass('select2-hidden-accessible'))
        //    return;
        input.typehead('destroy');
    });
}

;(function ($) {
    var onready = function () {
        /* Setup for ajax*/
        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('conFtent')
            }
        });

        // documentation for select2 package: https://select2.org/
        $('select.custom-select').makeSelect2();

        $('.add-parentTr-ajax').each(function() {
            const select = $(this);
            select.select2({
                //allowCLear: true,

                // placeholder:  'Search for parent translations',
                placeholder:   YARM.select2_placeholder_parent_translations[select.attr("id")],
                minimumInputLength: 1,
                multiple:true,
                ajax: {
                    url: YARM.base_url + "/refSearch",
                    dataType: 'json',
                    delay: 250,
                    data: function (params)
                    {
                        return {q: params.term};
                    },

                    processResults: function (data) {

                        return {
                            results: data
                        };
                    },
                    cache: true
                },
                templateResult: function (data) {

                    var $container = $(
                        "<div class='select2-parentTranslations clearfix'>" +
                        "<div class='select2-parentTranslations__id'></div>" +
                        "<div class='select2-parentTranslations__title'></div>" +
                        "</div>" +
                        "</div>" +
                        "</div>"
                    );
                    if (data.loading) {
                        //$container.find(".select2-parentTranslations__id").text(data.id);
                        $container.find(".select2-parentTranslations__title").text('Searching ...' );

                    } else {
                        $container.find(".select2-parentTranslations__id").text(data.id);
                        var name = (data.name1==null?'':data.name1)+(data.fname1==null?'':', '+data.fname1)
                        var title =(data.primarytxt=='true'?'Primary: ':'Secondary: ')+ (name==''?' - ':name) + ' (' + data.year + ') : ' + data.title + ' - ' + data.publisher;

                        if (data.orig_title !== '')
                            title += ' [' + data.orig_title + ']';
                        $container.find(".select2-parentTranslations__title").text(title );

                    }

                    //$container.find(".select2-parentTranslations__title").text(data.title);
                    //$container.find(".select2-parentTranslations__original").text(data.orig_title);

                    return $container;
                },
                templateSelection: function (data, container) {
                    if (data.hasOwnProperty('publisher')) {
                        var name = (data.name1==null?'':data.name1)+(data.fname1==null?'':', '+data.fname1)
                        //  return data.id + data.name + ' (' + data.year + ') : ' + data.title + ' - ' + data.publisher;
                        return (data.primarytxt=='true'?'Prim.: ':'Sec.: ')+"[ID = " + data.id + "] "+ (name==''?' - ':name)  + ": " + data.title +" - " + (data.publisher!=null?data.publisher:'') + " (" + data.year + (data.edition!=null?(' '+data.edition):'') + ")";
                    } else {
                        return data.text;
                    }

                    // Add custom attributes to the <option> tag for the selected option
                    //$(data.element).attr('data-custom-attribute', data.customValue);

                }
            })
        });

        $('.input-group .all-or-none').on('click', function (event) {
            event.preventDefault();
            var button = $(this);
            var select = button.parents('.input-group').find('select.custom-select');

            if (button.hasClass('all')) {
                select.val([]);
                button.removeClass('all').addClass('none').text('Select all');
            } else {
                select.val(select.find('option').map(function () {
                    return $(this).val();
                }).get());
                select.find('option').attr('selected', true);
                button.removeClass('none').addClass('all').text('Unselect all');
            }
            select.trigger('change');
        });
    };
    $(document).ready(onready);
}(jQuery));
