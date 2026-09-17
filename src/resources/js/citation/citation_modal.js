;(function ($) {
    var onready = function () {
        $(document).on('click', '.viewCitationNames', function (e) {
            var id = $(this).attr('data-id');
            var showLinks = $(this).attr('data-showLinks')
            var iConTxtPresent = $(this).attr('data-iConTxtPresent')
            var primary = $(this).attr('data-type')
            var showNames = $(this).attr('data-names')

            if (primary == 'true') {
                var ict_url0 = YARM.base_url + "/iConTxt?refId=" + id + "&activeSearch=false";
                var ict_url1 = YARM.base_url + "/iConTxt?refId=" + id;
                var ict_url2 = YARM.base_url + "/iConTxt?refId=" + id + "&activeSearch=true";
            } else {
                var ict_url0 = YARM.base_url + "/iConTxtInfo?refId=" + id + "&task=show";
                var ict_url1 = YARM.base_url + "/iConTxtInfo?refId=" + id;
                var ict_url2 = YARM.base_url + "/iConTxtInfo?refId=" + id + "&task=create";
            }

            $.ajax({
                type: 'GET', url: '/' + YARM.sys_name + '/getNamesData?id=' + id, success: function (data) {

                    var template = $(document).find('.template');
                    $(document).find('.template_clone').remove();
                    var usedIds = [];
                    data.forEach((name, i) => {
                        if (!usedIds.includes(name.id)) {
                            usedIds.push(name.id);
                            var clone = template.clone();
                            if (name.information || name.address || name.VIAF_id || name.WIKIDATA_id) {
                                clone.find('.fa-info-circle').attr('hidden', false);
                            }
                            clone.attr('hidden', false);
                            clone.removeClass('template');
                            clone.addClass('template_clone')
                            clone.find('.btn-link').attr('data-target', '#collapse' + i);
                            clone.find('.btn-link').attr('aria-controls', i);
                            clone.find('.collapse').attr('id', 'collapse' + i);
                            clone.find('.collapse').attr('aria-labelledby', i);

                            if (name.first_name == null) {
                                clone.find('.name_title').html(name.name);
                            } else {
                                clone.find('.name_title').html(name.first_name + ' ' + name.name);
                            }

                            for (var attr in name) {
                                if (name[attr]) {
                                    if (attr == 'gender') {
                                        var genderHtml;
                                        switch (name[attr]) {
                                            case 'a':
                                                genderHtml = 'Female';
                                                break;
                                            case 'b':
                                                genderHtml = 'Male';
                                                break;
                                            case 'c':
                                                genderHtml = 'Other';
                                                break;
                                            default:
                                                genderHtml = 'Unknown';
                                                break;
                                        }
                                        clone.find('.' + attr).html(genderHtml);
                                    } else if (attr == 'WIKIDATA_image') {
                                        clone.find('.' + attr).replaceWith('<a href="' + name[attr] + '" target="_blank" class="ml-2 ' + attr + '"><img src="' + name[attr] + '" alt="' + name['first_name'] + ' ' + name['name'] + '" height="100px"></a>');
                                    } else if (attr == 'xLink') {
                                        clone.find('.' + attr).replaceWith('<ul class="xLink"></ul>');
                                        name[attr].split(';').forEach(xLink => {
                                            clone.find('.' + attr).append('<li><a href="' + xLink + '" target="_blank">' + xLink + '</a></li>')
                                        });
                                    } else if (attr == 'VIAF_id') {
                                        clone.find('.' + attr).replaceWith('<a href="https://viaf.org/viaf/' + name[attr] + '" target="_blank">' + name[attr] + '</a>');
                                    } else if (attr == 'WIKIDATA_id') {
                                        clone.find('.' + attr).replaceWith('<a href="https://www.wikidata.org/wiki/' + name[attr] + '" target="_blank">' + name[attr] + '</a>');
                                    } else if (attr == 'ISNI_id') {
                                        clone.find('.' + attr).replaceWith('<a href="https://isni.org/isni/' + name[attr] + '" target="_blank">' + name[attr] + '</a>');
                                    } else if (attr == 'GND_id') {
                                        clone.find('.' + attr).replaceWith('<a href="https://lobid.org/gnd/' + name[attr] + '" target="_blank">' + name[attr] + '</a>');
                                    } else {
                                        clone.find('.' + attr).html(name[attr]);
                                    }
                                } else {
                                    clone.find('.' + attr).parent().remove();
                                }
                            }
                            clone.appendTo($(document).find('#accordion'));
                        }
                    });
                    $('#modal').modal('show');
                    if (showNames == 'true') {
                        $('#header1').attr('hidden', false);
                        $('#header2').attr('hidden', true);
                    } else {
                        $('#header1').attr('hidden', true);
                        $('#header2').attr('hidden', false);
                    }
                    //$('.titleNames').html('People contributing to this ref');

                    if (showLinks == 'true' || primary == 'true')
                        $('#showLinks').attr('hidden', false)
                    else
                        $('#showLinks').attr('hidden', true)

                    if (iConTxtPresent == 'true')
                        $('#iConTxtPresent').attr('hidden', false)
                    else
                        $('#iConTxtPresent').attr('hidden', true)

                    $('#iConTxtInfo0').attr('href', ict_url0);
                    $('#iConTxtInfo1').attr('href', ict_url1);
                    $('#iConTxtInfo2').attr('href', ict_url2);

                }, error: function (error) {
                    console.error('No names found for Ref id: ' + id);
                }
            })
        });
    };
    $(document).ready(onready);
}(jQuery));
