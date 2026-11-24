;(function ($) {
//Image Modal
// Get the image and insert it inside the modal - use its "alt" text as a caption
$(document).on('click' ,'.citation-img', function(){

    // Get the modal
    $("#imageModal").addClass("d-block");

    document.getElementById("img01").src = $(this)[0].src;
    document.getElementById("captionImg").innerHTML = $(this)[0].alt;
});

// When the user clicks on <span> (x), close the modal
$('.closeImgModal').on('click' , function() {
    $("#imageModal").removeClass("d-block");
});
var modal = document.getElementById('id01');

// When the user clicks anywhere outside of the modal, close it
window.onclick = function(event) {
    if (event.target == document.getElementById('imageModal')) {
        $("#imageModal").removeClass("d-block");
    }
}}(jQuery));
