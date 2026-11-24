;(function ($) {
    var onready = function () {

        show_click('details','/' + YARM.sys_name + '/citationView/detail/')
        show_click('primary','/' + YARM.sys_name + '/citationView/primary/')
        show_click('secondary','/' + YARM.sys_name + '/citationView/secondary_literature/')
        show_click('translations','/' + YARM.sys_name + '/citationView/translations/')
        show_click('adaptations','/' + YARM.sys_name + '/citationView/adaptations/')
        show_click('anthologies','/' + YARM.sys_name + '/citationView/anthologies/')

    };
    function show_click($label,$url) {
        var loader = '<div class="spinner-grow text-primary mr-auto ml-auto mt-2 mb-2" role="status">\n' +
            '                <span class="sr-only">Loading...</span>\n' +
            '                </div>';

        $(document).on('click', '.additional-data .for-'+$label, function (event) {
            let labels= other_labels($label);
            var link = $(this);
            var parent = $('.parent' + link.data('id'));
            var content = parent.find('#content-for-'+$label+'-' + link.data('id') + link.data('helper'));
            labels.forEach(add_hide);
            function add_hide(item, index) {
                parent.find('#content-for-'+item+'-' + link.data('id')).collapse('hide');
            }
            content.find('.content').html(loader);
            content.find('.content').load(YARM.base_url + $url + link.data('id'), function () {
            });
            return false;
        });
    }
    function other_labels($label){
        let all_labels = ['details','primary','secondary','translations','adaptations','anthologies'];
        var index = all_labels.indexOf($label);
        if (index !== -1) {
            all_labels.splice(index, 1);
        }
        return all_labels;

    }

    $(document).ready(onready);

}(jQuery));
