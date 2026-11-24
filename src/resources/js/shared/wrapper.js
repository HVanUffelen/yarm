;(function($) {
    var onready = function(){

        $('.AddOrEdit .record-type').on('change', function(){
            var select = $(this);
            var wrapper = select.parents('.wrapper');
            wrapper.removeClass();
            wrapper.addClass('wrapper ' + select.val().replace(' ','_').toLowerCase());
        }).trigger('change');


    };

    $(document).ready(onready);

}(jQuery));
