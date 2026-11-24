require('jquery');
require('jquery-ui');
require('popper.js');
require('select2');

require('./bootstrap/bootstrap');
require('./bootstrap/bootstrap-3-typeahead');

require('jquery-validation');

WBK = require('wikibase-sdk');
noUiSlider = require('nouislider');

// https://laravel-mix.com/docs/4.0/jquery-ui

    window.$ = window.jQuery = jQuery;

;(function ($) {
    $(document).on('submit', 'form', function () {
       $('.messages').remove();
    });
}(jQuery));

$('[data-toggle="tooltip"]').tooltip({
    trigger : 'hover'
})

// https://laravel-mix.com/docs/4.0/jquery-ui

/*;(function ($) {
    var onready = function () {
      //space for testing!
     };
     $(document).ready(onready);
}(jQuery));*/
